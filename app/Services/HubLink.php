<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Tells the company's Hub (the intranet front page, mon-o-lith) that something waits for a person here: a request to
 * approve, a change to make, an answer to their own request, the access review. Only the address, a title and a link
 * leave this app. The Hub drops a notice as soon as this app stops listing it. Off until set up in Admin → Settings.
 * Calls are signed with the secret the Hub showed when the connection was made there.
 */
class HubLink
{
    /** How long an answer to a request stays on show. */
    private const ANSWER_DAYS = 5;

    private bool $deferred = false;

    public function __construct(private Settings $settings) {}

    /** @return array{enabled: bool, url: string, app: string, has_secret: bool, last: ?array} */
    public function config(): array
    {
        $hub = (array) $this->settings->get('hub', []);

        return [
            'enabled' => (bool) ($hub['enabled'] ?? false), 'url' => (string) ($hub['url'] ?? ''), 'app' => (string) ($hub['app'] ?? 'access'),
            'has_secret' => ! empty($hub['secret']), 'last' => $hub['last'] ?? null,
        ];
    }

    public function configured(): bool
    {
        $c = $this->config();

        return $c['url'] !== '' && $c['has_secret'];
    }

    public function enabled(): bool
    {
        return $this->configured() && $this->config()['enabled'];
    }

    /** @param  ?string  $secret  null keeps the stored one */
    public function save(bool $enabled, string $url, string $app, ?string $secret): void
    {
        $hub = (array) $this->settings->get('hub', []);
        $hub['enabled'] = $enabled;
        $hub['url'] = rtrim(trim($url), '/');
        $hub['app'] = trim($app) !== '' ? trim($app) : 'access';
        if (filled($secret)) {
            $hub['secret'] = Crypt::encryptString(trim($secret));
        }
        $this->settings->set('hub', $hub);
    }

    // ── What is sent ──────────────────────────────────────────────────────────────────

    /** Everything that waits for someone right now. @return array<int, array<string, mixed>> */
    public function pending(): array
    {
        $alerts = [];
        $users = User::where('is_active', true)->whereNotNull('email')->orderBy('id')->get();
        $add = function (User $user, string $reference, string $key, array $params, string $path, ?string $due = null) use (&$alerts) {
            $alerts[] = array_filter([
                'email' => $user->email,
                'reference' => $reference,
                'title' => collect(['el', 'en'])->mapWithKeys(fn ($l) => [$l => __('ui.hub.'.$key, $params, $l)])->all(),
                'url' => rtrim((string) config('app.url'), '/').$path, // the configured address, not whatever host a request used
                'due_on' => $due,
            ]);
        };

        $waiting = AccessRequest::where('status', 'pending')->count();
        $opinions = AccessRequest::where('status', 'pending')->whereNotNull('it_asked_at')->whereNull('it_opinion')->count();
        $todo = AccessRequest::where('status', 'approved')->count();
        $review = app(Reviews::class);
        $open = $review->open();
        $reviewDue = $review->isDue();
        $hasIt = $users->contains('role', 'it');

        foreach ($users as $user) {
            if ($user->role === 'admin') {
                $waiting && $add($user, 'approve', 'approve', ['n' => $waiting], '/requests?status=pending');
                $open && $add($user, 'review', 'review_open', [], '/reviews', $open->due_on->format('Y-m-d'));
                $reviewDue && $add($user, 'review', 'review_due', [], '/reviews');
            }
            if ($user->role === 'it' || (! $hasIt && $user->role === 'admin')) {
                $todo && $add($user, 'todo', 'todo', ['n' => $todo], '/requests?status=approved');
                $opinions && $add($user, 'opinion', 'opinion', ['n' => $opinions], '/requests?status=pending');
            }
        }

        // What became of each person's own requests.
        $mine = AccessRequest::with(['requester', 'person'])->whereIn('kind', ['access'])
            ->where(fn ($q) => $q->whereIn('status', ['pending', 'approved'])
                ->orWhere(fn ($q) => $q->whereIn('status', ['done', 'denied'])->where('updated_at', '>=', now()->subDays(self::ANSWER_DAYS))))
            ->orderBy('id')->get();
        foreach ($mine as $r) {
            $user = $r->requester;
            if ($user && $user->is_active && $user->email && $user->role !== 'admin') {
                $add($user, 'request-'.$r->id, 'mine_'.$r->status, ['code' => $r->code()], '/requests/'.$r->id);
            }
        }

        return $alerts;
    }

    // ── Sending ───────────────────────────────────────────────────────────────────────

    /** Everything that is open right now; whatever is not listed is over in the Hub. */
    public function sync(): array
    {
        return $this->record(fn () => $this->post(['mode' => 'replace', 'alerts' => $this->pending()]));
    }

    /**
     * Send the whole list once this request has been answered (it is short, and replacing it also ends what is over).
     * A Hub that is down must never get in the way.
     */
    public function refreshLater(): void
    {
        if (! $this->enabled() || $this->deferred) {
            return;
        }
        $this->deferred = true;
        \Illuminate\Support\defer(function () {
            $this->deferred = false;
            try {
                $this->sync();
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    /** Is the Hub reachable and does it accept the secret? Changes nothing there. */
    public function test(): array
    {
        return $this->record(fn () => $this->post(['mode' => 'merge', 'alerts' => []]));
    }

    /** @return array the Hub's answer */
    private function post(array $payload): array
    {
        $hub = (array) $this->settings->get('hub', []);
        if (empty($hub['url']) || empty($hub['secret'])) {
            throw new RuntimeException(__('admin.hub.not_set_up'));
        }
        try {
            $secret = Crypt::decryptString($hub['secret']);
        } catch (Throwable) {
            throw new RuntimeException(__('admin.hub.secret_unreadable'));
        }
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $time = now()->timestamp;

        try {
            $response = Http::timeout(10)->acceptJson()->withHeaders([
                'X-Hub-App' => (string) ($hub['app'] ?? 'access'),
                'X-Hub-Timestamp' => (string) $time,
                'X-Hub-Signature' => 'sha256='.hash_hmac('sha256', $time."\n".$body, $secret),
            ])->withBody($body, 'application/json')->post($hub['url'].'/integrations/alerts');
        } catch (Throwable $e) {
            throw new RuntimeException(__('admin.hub.unreachable', ['error' => mb_substr($e->getMessage(), 0, 160)]));
        }
        if ($response->status() === 401) {
            throw new RuntimeException(__('admin.hub.refused'));
        }
        if (! $response->successful()) {
            throw new RuntimeException(__('admin.hub.failed', ['status' => $response->status()]));
        }

        return (array) $response->json();
    }

    /** Remember how the last sync or test went, for the settings page. @return array{ok: bool, message: ?string, counts: array} */
    private function record(callable $send): array
    {
        try {
            $answer = $send();
            $result = ['ok' => true, 'message' => null, 'counts' => array_intersect_key($answer, array_flip(['received', 'matched', 'created', 'removed', 'unknown']))];
        } catch (RuntimeException $e) {
            $result = ['ok' => false, 'message' => $e->getMessage(), 'counts' => []];
        }
        $hub = (array) $this->settings->get('hub', []);
        $hub['last'] = ['at' => now()->toIso8601String()] + $result;
        $this->settings->set('hub', $hub);

        return $result;
    }
}
