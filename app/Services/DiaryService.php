<?php

namespace App\Services;

use App\Models\DiaryEvent;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Season;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiaryService
{
    /**
     * @param  array{type: string, event_at: string, material_batch_id?: int|string|null, quantity?: numeric-string|int|float|null, note?: string|null}  $attributes
     */
    public function create(Season $season, User $user, array $attributes): DiaryEvent
    {
        return DB::transaction(function () use ($season, $user, $attributes): DiaryEvent {
            $season = $this->lockSeasonForUpdate($season);
            $this->ensureSeasonBelongsToUser($season, $user);
            $this->ensureSeasonIsActive($season);
            $this->ensureSeasonHasNoHarvestLots($season);

            $batchId = $this->batchIdFor($attributes);
            $quantityMilli = $this->quantityMilliFor($attributes);
            $batches = $this->lockBatches([$batchId]);
            $batch = $batchId === null ? null : $batches->get($batchId);

            if ($batch !== null) {
                $this->ensureBatchCanBeUsed($batch, $attributes['type'], $quantityMilli);
                $this->changeQuantity($batch, -$quantityMilli);
            }

            $event = $season->diaryEvents()->create([
                'user_id' => $user->id,
                'type' => $attributes['type'],
                'event_at' => $attributes['event_at'],
                'material_batch_id' => $batch?->id,
                'quantity' => $batch === null ? null : $this->formatMilli($quantityMilli),
                'note' => $attributes['note'] ?? null,
            ]);

            if ($batch !== null) {
                $this->recordMovement($batch, 'out', $quantityMilli, $event->id, $attributes['event_at']);
            }

            return $event;
        }, 3);
    }

    /**
     * @param  array{type: string, event_at: string, material_batch_id?: int|string|null, quantity?: numeric-string|int|float|null, note?: string|null}  $attributes
     */
    public function update(Season $season, DiaryEvent $diaryEvent, User $user, array $attributes): DiaryEvent
    {
        return DB::transaction(function () use ($season, $diaryEvent, $user, $attributes): DiaryEvent {
            $season = $this->lockSeasonForUpdate($season);
            $this->ensureSeasonBelongsToUser($season, $user);

            $event = DiaryEvent::query()
                ->where('season_id', $season->id)
                ->lockForUpdate()
                ->findOrFail($diaryEvent->id);

            $this->ensureSeasonIsActive($season);
            $this->ensureSeasonHasNoHarvestLots($season);

            $oldBatchId = $event->material_batch_id;
            $oldQuantityMilli = $oldBatchId === null ? 0 : $this->toMilli($event->quantity);
            $newBatchId = $this->batchIdFor($attributes);
            $newQuantityMilli = $this->quantityMilliFor($attributes);
            $inventoryChanged = $event->type !== $attributes['type']
                || $oldBatchId !== $newBatchId
                || $oldQuantityMilli !== $newQuantityMilli;

            if ($inventoryChanged) {
                $batches = $this->lockBatches([$oldBatchId, $newBatchId]);
                $oldBatch = $oldBatchId === null ? null : $batches->get($oldBatchId);
                $newBatch = $newBatchId === null ? null : $batches->get($newBatchId);

                if ($oldBatch !== null) {
                    $this->restoreQuantity($oldBatch, $oldQuantityMilli, $event->id);
                }

                if ($newBatch !== null) {
                    $this->ensureBatchCanBeUsed($newBatch, $attributes['type'], $newQuantityMilli);
                    $this->changeQuantity($newBatch, -$newQuantityMilli);
                }

                if ($newBatch !== null) {
                    $this->recordMovement($newBatch, 'out', $newQuantityMilli, $event->id, $attributes['event_at']);
                }
            }

            $event->fill([
                'type' => $attributes['type'],
                'event_at' => $attributes['event_at'],
                'material_batch_id' => $newBatchId,
                'quantity' => $newBatchId === null ? null : $this->formatMilli($newQuantityMilli),
                'note' => $attributes['note'] ?? null,
            ]);
            $event->save();

            return $event;
        }, 3);
    }

    public function delete(Season $season, DiaryEvent $diaryEvent, User $user): void
    {
        DB::transaction(function () use ($season, $diaryEvent, $user): void {
            $season = $this->lockSeasonForUpdate($season);
            $this->ensureSeasonBelongsToUser($season, $user);

            $event = DiaryEvent::query()
                ->where('season_id', $season->id)
                ->lockForUpdate()
                ->findOrFail($diaryEvent->id);

            $this->ensureSeasonIsActive($season);
            $this->ensureSeasonHasNoHarvestLots($season);

            if ($event->material_batch_id !== null) {
                $batch = $this->lockBatches([$event->material_batch_id])->get($event->material_batch_id);
                $this->restoreQuantity($batch, $this->toMilli($event->quantity), $event->id);
            }

            $event->delete();
        }, 3);
    }

    private function ensureSeasonBelongsToUser(Season $season, User $user): void
    {
        if (! $user->hasRole('farmer') || ! $season->plot()->where('farm_id', $user->farm_id)->exists()) {
            throw new AuthorizationException('Bạn không có quyền ghi nhật ký cho mùa vụ này.');
        }
    }

    private function lockSeasonForUpdate(Season $season): Season
    {
        return Season::query()->whereKey($season->id)->lockForUpdate()->findOrFail($season->id);
    }

    private function ensureSeasonIsActive(Season $season): void
    {
        if ($season->status !== 'active') {
            throw ValidationException::withMessages([
                'diary_event' => 'Mùa vụ đã đóng; không thể thêm, chỉnh sửa hoặc xóa nhật ký.',
            ]);
        }
    }

    private function ensureSeasonHasNoHarvestLots(Season $season): void
    {
        if ($season->harvestLots()->exists()) {
            throw ValidationException::withMessages([
                'diary_event' => 'Không thể thêm, chỉnh sửa hoặc xóa nhật ký vì mùa vụ đã có lô thu hoạch.',
            ]);
        }
    }

    /**
     * @param  array<int|string|null>  $batchIds
     * @return Collection<int, MaterialBatch>
     */
    private function lockBatches(array $batchIds): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn (int|string|null $id): ?int => $id === null ? null : (int) $id,
            $batchIds,
        ))));
        sort($ids);

        if ($ids === []) {
            return new Collection;
        }

        $batches = MaterialBatch::query()
            ->whereKey($ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($batches->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'material_batch_id' => 'Lô vật tư không còn tồn tại.',
            ]);
        }

        $materials = Material::query()
            ->whereKey($batches->pluck('material_id')->unique()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($batches as $batch) {
            $batch->setRelation('material', $materials->get($batch->material_id));
        }

        return $batches;
    }

    private function ensureBatchCanBeUsed(MaterialBatch $batch, string $eventType, int $quantityMilli): void
    {
        $expectedMaterialType = $eventType === 'fertilizing' ? 'fertilizer' : 'pesticide';

        if ($batch->material->type !== $expectedMaterialType) {
            throw ValidationException::withMessages([
                'material_batch_id' => 'Loại vật tư không phù hợp với hoạt động đã chọn.',
            ]);
        }

        if (! $batch->material->is_allowed) {
            throw ValidationException::withMessages([
                'material_batch_id' => 'Vật tư này không được phép sử dụng.',
            ]);
        }

        if ($batch->expiry_date->lt(today())) {
            throw ValidationException::withMessages([
                'material_batch_id' => 'Lô vật tư đã hết hạn sử dụng.',
            ]);
        }

        if ($this->toMilli($batch->qty_remaining) < $quantityMilli) {
            throw ValidationException::withMessages([
                'quantity' => 'Số lượng sử dụng vượt quá tồn kho của lô vật tư.',
            ]);
        }
    }

    private function changeQuantity(MaterialBatch $batch, int $differenceMilli): void
    {
        $newQuantityMilli = $this->toMilli($batch->qty_remaining) + $differenceMilli;

        if ($newQuantityMilli < 0 || $newQuantityMilli > $this->toMilli($batch->qty_in)) {
            throw ValidationException::withMessages([
                'quantity' => 'Số lượng tồn kho không hợp lệ.',
            ]);
        }

        $batch->update(['qty_remaining' => $this->formatMilli($newQuantityMilli)]);
    }

    private function restoreQuantity(MaterialBatch $batch, int $quantityMilli, int $eventId): void
    {
        $this->changeQuantity($batch, $quantityMilli);

        $this->recordMovement($batch, 'in', $quantityMilli, $eventId, now());
    }

    private function recordMovement(
        MaterialBatch $batch,
        string $type,
        int $quantityMilli,
        int $eventId,
        mixed $movedAt,
    ): StockMovement {
        return $batch->stockMovements()->create([
            'type' => $type,
            'qty' => $this->formatMilli($quantityMilli),
            'moved_at' => $movedAt,
            'diary_event_id' => $eventId,
        ]);
    }

    /**
     * @param  array{type: string, event_at: string, material_batch_id?: int|string|null}  $attributes
     */
    private function batchIdFor(array $attributes): ?int
    {
        if (! in_array($attributes['type'], ['fertilizing', 'spraying'], true)) {
            return null;
        }

        $batchId = (int) ($attributes['material_batch_id'] ?? 0);

        if ($batchId < 1) {
            throw ValidationException::withMessages([
                'material_batch_id' => 'Vui lòng chọn lô vật tư cho hoạt động này.',
            ]);
        }

        return $batchId;
    }

    /**
     * @param  array{type: string, quantity?: numeric-string|int|float|null}  $attributes
     */
    private function quantityMilliFor(array $attributes): int
    {
        if (! in_array($attributes['type'], ['fertilizing', 'spraying'], true)) {
            return 0;
        }

        $quantityMilli = $this->toMilli($attributes['quantity'] ?? null);

        if ($quantityMilli < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Liều lượng phải lớn hơn 0.',
            ]);
        }

        return $quantityMilli;
    }

    private function toMilli(string|int|float|null $quantity): int
    {
        return (int) round((float) $quantity * 1000);
    }

    private function formatMilli(int $quantityMilli): string
    {
        return sprintf('%d.%03d', intdiv($quantityMilli, 1000), $quantityMilli % 1000);
    }
}
