<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\Grant;
use App\Models\Person;
use App\Models\User;
use App\Notifications\RequestNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The life of a change: asked (pending) → approved by the admin → made by IT (done), and only then
 * does the register change. The admin's own requests are approved automatically.
 */
class Requests
{
    public function __construct(private Register $register, private Notifier $notify, private HubLink $hub) {}

    /**
     * The difference between what a person holds and what they should hold.
     *
     * @param  string[]  $wanted  "type:id" ticked on the form
     * @return array<int, array<string, mixed>> request lines
     */
    public function changes(Person $person, array $wanted, ?string $card): array
    {
        $held = $this->register->held($person);
        $valid = [];
        foreach ($this->register->sections() as $section) {
            foreach ($section['options'] as $o) {
                // What is switched off can be kept or removed, but not newly given.
                if ($o['active'] || in_array($section['type'].':'.$o['id'], $held, true)) {
                    $valid[$section['type'].':'.$o['id']] = [$section['type'], $o['id'], $section['type'] === 'item' ? $section['key'] : null, $o['name']];
                }
            }
        }
        $wanted = array_values(array_intersect(array_unique($wanted), array_keys($valid)));
        $lines = [];
        foreach (['grant' => array_diff($wanted, $held), 'revoke' => array_diff($held, $wanted)] as $action => $keys) {
            foreach ($keys as $key) {
                [$type, $id, $category, $name] = $valid[$key] ?? [...explode(':', $key), null, $key];
                $lines[] = ['action' => $action, 'type' => $type, 'target_id' => (int) $id, 'category' => $category, 'label' => $name];
            }
        }
        $card = $card === null ? null : trim($card);
        if ($card !== null && $card !== (string) $person->card_number) {
            $lines[] = $card === ''
                ? ['action' => 'revoke', 'type' => 'card', 'value' => $person->card_number, 'label' => $person->card_number]
                : ['action' => 'grant', 'type' => 'card', 'value' => $card, 'label' => $card];
        }

        return $lines;
    }

    public function file(Person $person, User $by, array $lines, ?string $reason, string $kind = 'access'): AccessRequest
    {
        if (! $lines) {
            throw ValidationException::withMessages(['access' => __('ui.request.nothing_changed')]);
        }
        $request = DB::transaction(function () use ($person, $by, $lines, $reason, $kind) {
            $request = AccessRequest::create(['person_id' => $person->id, 'requester_id' => $by->id, 'kind' => $kind, 'reason' => $reason, 'status' => 'pending']);
            $request->lines()->createMany($lines);
            Audit::log('request.filed', $request, ['person' => $person->id, 'kind' => $kind, 'changes' => $this->summary($lines)]);

            return $request;
        });

        if ($by->isAdmin()) {
            $this->decide($request, $by, true, null, automatic: true);
        } else {
            $this->notify->admins(new RequestNotice($request, 'waiting', $by));
            $this->hub->refreshLater();
        }

        return $request->refresh();
    }

    /** A correction: written into the register at once, with the reason. Admin only. */
    public function record(Person $person, User $by, array $lines, string $reason): AccessRequest
    {
        abort_unless($by->isAdmin(), 403);
        if (! $lines) {
            throw ValidationException::withMessages(['access' => __('ui.request.nothing_changed')]);
        }

        return DB::transaction(function () use ($person, $by, $lines, $reason) {
            $request = AccessRequest::create(['person_id' => $person->id, 'requester_id' => $by->id, 'kind' => 'record', 'reason' => $reason,
                'status' => 'approved', 'decided_by_id' => $by->id, 'decided_at' => now()]);
            $request->lines()->createMany($lines);
            $this->apply($request, $by, null);
            $this->hub->refreshLater();

            return $request;
        });
    }

    /** Ask IT what they think before deciding. */
    public function askIt(AccessRequest $request, User $by): void
    {
        $this->require($request, 'pending');
        $request->update(['it_asked_at' => now()]);
        Audit::log('request.it_asked', $request);
        $this->notify->it(new RequestNotice($request, 'opinion_asked', $by));
        $this->hub->refreshLater();
    }

    public function opinion(AccessRequest $request, User $by, string $text): void
    {
        $this->require($request, 'pending');
        $request->update(['it_opinion' => $text]);
        Audit::log('request.it_opinion', $request);
        $this->notify->admins(new RequestNotice($request, 'opinion_given', $by, $text));
        $this->hub->refreshLater();
    }

    public function decide(AccessRequest $request, User $by, bool $approve, ?string $note, bool $automatic = false): void
    {
        abort_unless($by->isAdmin(), 403);
        $this->require($request, 'pending');
        $request->update(['status' => $approve ? 'approved' : 'denied', 'decided_by_id' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
        Audit::log($approve ? 'request.approved' : 'request.denied', $request, array_filter(['automatic' => $automatic]));
        if (! $automatic) {
            $this->notify->requester($request, new RequestNotice($request, $approve ? 'approved' : 'denied', $by, $note));
        }
        if ($approve) {
            $this->notify->it(new RequestNotice($request, 'todo', $by, $note), except: $by);
        }
        $this->hub->refreshLater();
    }

    /** IT (or the admin) confirms the change was made; the register follows. */
    public function complete(AccessRequest $request, User $by, ?string $note): void
    {
        abort_unless($by->hasRole('admin', 'it'), 403);
        $this->require($request, 'approved');
        DB::transaction(fn () => $this->apply($request, $by, $note));
        $this->notify->requester($request, new RequestNotice($request, 'done', $by, $note));
        $this->hub->refreshLater();
    }

    public function cancel(AccessRequest $request, User $by): void
    {
        abort_unless($by->isAdmin() || ($request->requester_id === $by->id && $request->status === 'pending'), 403);
        abort_unless(in_array($request->status, ['pending', 'approved'], true), 409);
        $request->update(['status' => 'cancelled']);
        Audit::log('request.cancelled', $request);
        $this->hub->refreshLater();
    }

    /** Everything a leaver holds, plus their card, as a task for IT. */
    public function leaver(Person $person, User $by, string $leftOn, ?string $reason): ?AccessRequest
    {
        abort_unless($by->isAdmin(), 403);
        $person->update(['left_on' => $leftOn]);
        Audit::log('person.left', $person, ['left_on' => $leftOn]);
        // What was still waiting to be given to them no longer should be.
        $person->requests()->whereIn('status', ['pending', 'approved'])->get()->each(fn ($r) => $this->cancel($r, $by));

        $lines = $this->changes($person, [], '');

        return $lines ? $this->file($person, $by, $lines, $reason, 'leaver') : null;
    }

    private function apply(AccessRequest $request, User $by, ?string $note): void
    {
        $person = $request->person;
        $today = today_local()->toDateString();
        foreach ($request->lines as $line) {
            if ($line->type === 'card') {
                $person->update(['card_number' => $line->action === 'grant' ? $line->value : null]);

                continue;
            }
            $active = Grant::where(['person_id' => $person->id, 'type' => $line->type, 'target_id' => $line->target_id])->whereNull('revoked_on');
            if ($line->action === 'revoke') {
                $active->update(['revoked_on' => $today, 'revoked_request_id' => $request->id]);
            } elseif (! $active->exists()) {
                Grant::create(['person_id' => $person->id, 'type' => $line->type, 'target_id' => $line->target_id, 'granted_on' => $today, 'granted_request_id' => $request->id]);
            }
        }
        $request->update(['status' => 'done', 'done_by_id' => $by->id, 'done_at' => now(), 'done_note' => $note]);
        Audit::log('access.changed', $person, ['request' => $request->id, 'kind' => $request->kind, 'changes' => $this->summary($request->lines->toArray())]);
    }

    /** For the audit trail: what changed, without personal data (card numbers are left out). */
    private function summary(array $lines): array
    {
        return array_map(fn ($l) => ($l['action'] === 'grant' ? '+' : '-').($l['type'] === 'card' ? 'card' : $l['type'].':'.$l['target_id'].' '.$l['label']), array_values($lines));
    }

    private function require(AccessRequest $request, string $status): void
    {
        abort_unless($request->status === $status, 409, __('ui.request.moved_on'));
    }
}
