<?php

namespace App\Notifications;

/** The periodic access review is due. */
class ReviewDue extends AppNotification
{
    protected function kind(): string
    {
        return 'review_due';
    }

    protected function params(): array
    {
        return [];
    }

    protected function url(): string
    {
        return route('reviews.index');
    }
}
