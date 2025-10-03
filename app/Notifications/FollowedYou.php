<?php

// app/Notifications/FollowedYou.php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowedYou extends Notification {
  use Queueable;
  public function __construct(public $byUser) {}
  public function via($notifiable) { return ['database']; }
  public function toDatabase($notifiable) {
    return [
      'type' => 'follow',
      'by_user_id' => $this->byUser->id,
      'by_user_name' => $this->byUser->name,
    ];
  }
}
