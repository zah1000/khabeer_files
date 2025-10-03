<?php


// app/Jobs/NotifyMentionsInComment.php
namespace App\Jobs;

use App\Models\Comment;
use App\Models\User;
use App\Notifications\MentionedInComment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyMentionsInComment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $commentId) {}

    public function handle(): void
    {
        $comment = Comment::with('user')->find($this->commentId);
        if (!$comment) return;

        // نفس الريجكس اللي كنت تستخدمه
        preg_match_all('/@([\p{L}\p{M}\p{N}_\.\-]{1,50})/u', (string) $comment->body, $m);
        $usernames = array_unique($m[1] ?? []);
        if (empty($usernames)) return;

        $targets = User::whereIn('username', $usernames)->get();
        foreach ($targets as $u) {
            if ($u->id === $comment->user_id) continue;
            $u->notify(new MentionedInComment($comment, $comment->user));
        }
    }
}
