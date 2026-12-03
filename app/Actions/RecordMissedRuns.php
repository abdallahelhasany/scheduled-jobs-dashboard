<?php

namespace App\Actions;

use App\Models\MissedRun;
use App\Services\FailureNotifier;
use App\Services\MissedRunDetector;
use App\Support\MissedSlot;
use Illuminate\Support\Collection;

/**
 * Persists newly detected missed slots and notifies once per slot.
 */
class RecordMissedRuns
{
    public function __construct(
        private readonly SyncTaskStates $sync,
        private readonly MissedRunDetector $detector,
        private readonly FailureNotifier $notifier,
    ) {}

    /**
     * @return Collection<int, MissedSlot> slots recorded by this call
     */
    public function handle(): Collection
    {
        $this->sync->handle();

        return $this->detector->detect()->values()->filter(function (MissedSlot $slot) {
            // The unique key (task, due time) makes this safe if two watchers run at once.
            $inserted = MissedRun::query()->insertOrIgnore([
                'task_key' => $slot->taskKey,
                'due_at' => $slot->dueAt,
                'detected_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 1) {
                $this->notifier->missed($slot);
            }

            return $inserted === 1;
        })->values();
    }
}
