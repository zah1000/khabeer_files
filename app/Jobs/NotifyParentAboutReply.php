<?php


// app/Jobs/NotifyParentAboutReply.php
namespace App\Jobs;

use App\Models\Comment;
use App\Notifications\RepliedToYourComment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyParentAboutReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $commentId, public int $parentId) {}

    public function handle(): void
    {
        $reply   = Comment::with('user')->find($this->commentId);
        $parent  = Comment::with('user')->find($this->parentId);

        if (!$reply || !$parent || !$parent->user) return;
        if ($parent->user_id === $reply->user_id) return;

        $parent->user->notify(new RepliedToYourComment($reply, $reply->user));
    }
}
