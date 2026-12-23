<?php

namespace App\Notifications;

use App\Models\AccessRequest;
use App\Models\User;

/** $what: waiting, opinion_asked, opinion_given, approved, denied, todo, done. */
class RequestNotice extends AppNotification
{
    public function __construct(public AccessRequest $request, public string $what, public User $actor, public ?string $comment = null)
    {
        parent::__construct();
    }

    protected function kind(): string
    {
        return $this->what;
    }

    protected function params(): array
    {
        return ['code' => $this->request->code(), 'actor' => $this->actor->name, 'person' => $this->request->person->name];
    }

    protected function url(): string
    {
        return route('requests.show', $this->request);
    }

    protected function details(): ?string
    {
        return $this->comment;
    }

    protected function mail(object $notifiable): array
    {
        $r = $this->request;

        return [
            'label' => __('ui.mail.labels.'.$this->what),
            'title' => __('ui.notifications.'.$this->what, $this->params()),
            'code' => $r->code(),
            'facts' => [
                $this->fact(__('ui.request.number'), $r->code(), true),
                $this->fact(__('ui.request.person'), $r->person->name, true),
                $this->fact(__('ui.request.requester'), $r->requester?->name),
                $this->fact(__('ui.request.status_label'), __('ui.status.'.$r->status)),
            ],
            'button' => __('ui.mail.open_request'),
        ];
    }
}
