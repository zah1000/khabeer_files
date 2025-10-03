<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Bus\Batchable;
use Illuminate\Foundation\Bus\Dispatchable;

class MarkNotificationsReadChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        public string $notifiableType,
        public int|string $notifiableId,
        public array $ids
    ) {}

    public function handle(): void
    {
        DB::table('notifications')
            ->where('notifiable_type', $this->notifiableType)
            ->where('notifiable_id', $this->notifiableId)
            ->whereIn('id', $this->ids)
            ->update(['read_at' => now()]);
    }
}
