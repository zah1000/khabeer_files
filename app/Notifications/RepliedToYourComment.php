<?php

// app/Notifications/RepliedToYourComment.php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RepliedToYourComment extends Notification {
  use Queueable;
  public function __construct(public $reply, public $byUser) {}
  public function via($notifiable) { return ['database']; }
  public function toDatabase($notifiable) {
    return [
      'type' => 'reply',
      'by_user_id' => $this->byUser->id,
      'by_user_name' => $this->byUser->name,
      'comment_id' => $this->reply->id,
      'parent_id' => $this->reply->parent_id,
      'quiz_id' => $this->reply->quiz_id,
      'excerpt' => mb_substr(strip_tags($this->reply->body), 0, 140),
    ];
  }
}
