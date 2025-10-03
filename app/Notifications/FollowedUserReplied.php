<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowedUserReplied extends Notification
{
    use Queueable;

    protected $byUser;
    protected $commentId;
    protected $quizId;
    protected $excerpt;

    public function __construct($byUser, $commentId, $quizId, $excerpt)
    {
        $this->byUser   = $byUser;
        $this->commentId = $commentId;
        $this->quizId    = $quizId;
        $this->excerpt   = $excerpt;
    }

    public function via($notifiable)
    {
        return ['database']; // أو أضف 'mail' أو 'broadcast' إذا تريد
    }

    public function toArray($notifiable)
    {
        return [
            'type'         => 'followed_user_reply',
            'by_user_id'   => $this->byUser->id,
            'by_user_name' => $this->byUser->name,
            'comment_id'   => $this->commentId,
            'quiz_id'      => $this->quizId,
            'excerpt'      => $this->excerpt,
        ];
    }
}
