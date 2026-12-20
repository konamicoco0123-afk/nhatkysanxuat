<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\DiaryEvent;
use Illuminate\Support\Facades\Auth;

class DiaryEventObserver
{
    public function created(DiaryEvent $diaryEvent): void
    {
        $this->record($diaryEvent, 'created', null, $diaryEvent->getAttributes());
    }

    public function updating(DiaryEvent $diaryEvent): void
    {
        $changes = $diaryEvent->getDirty();

        if ($changes !== []) {
            $this->record($diaryEvent, 'updated', $diaryEvent->getOriginal(), $changes);
        }
    }

    public function deleting(DiaryEvent $diaryEvent): void
    {
        $this->record($diaryEvent, 'deleted', $diaryEvent->getOriginal(), null);
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function record(DiaryEvent $diaryEvent, string $action, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'table_name' => $diaryEvent->getTable(),
            'record_id' => $diaryEvent->getKey(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
