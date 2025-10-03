<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MentionedInComment extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public $comment, public $byUser) {}

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        // قصّ آمن للنص بدون وسوم
        $excerpt = trim(mb_substr(strip_tags((string) $this->comment->body), 0, 140));

        return [
            'type'              => 'mention',
            'by_user_id'        => $this->byUser->id,
            'by_user_name'      => $this->byUser->name,
            'by_user_username'  => $this->byUser->username ?? null,
            'comment_id'        => $this->comment->id,
            'quiz_id'           => $this->comment->quiz_id,
            'excerpt'           => $excerpt,

        ];
    }
}
