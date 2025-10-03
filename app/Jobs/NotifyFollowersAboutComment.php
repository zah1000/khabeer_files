<?php


// app/Jobs/NotifyFollowersAboutComment.php
namespace App\Jobs;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyFollowersAboutComment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 30; // اختياري

    public function __construct(public int $commentId) {}

    public function handle(): void
    {
        $comment = Comment::with('user')->find($this->commentId);
        if (!$comment || !$comment->user) return;

        $author    = $comment->user;
        $followers = $author->followers; // يفترض عندك علاقة followers() في User

        foreach ($followers as $follower) {
            if ($follower->id === $author->id) continue;

            $excerpt = mb_substr(strip_tags((string) $comment->body), 0, 50);
            $follower->notify(new \App\Notifications\FollowedUserReplied(
                $author,
                $comment->id,
                $comment->quiz_id,
                $excerpt
            ));
        }
    }
}
