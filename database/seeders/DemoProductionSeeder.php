<?php

namespace Database\Seeders;

use App\Models\Crop;
use App\Models\Farm;
use App\Models\HarvestLot;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Plot;
use App\Models\Season;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoProductionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $farm = Farm::query()->where('name', 'Nông hộ An Bình')->firstOrFail();
            $farmer = User::query()->where('email', 'nongdan1@vietgap.local')->firstOrFail();
            $plot = Plot::query()
                ->where('farm_id', $farm->id)
                ->where('name', 'Thửa 1')
                ->firstOrFail();
            $crop = Crop::query()->where('name', 'Rau cải')->firstOrFail();

            $startedAt = today()->startOfMonth()->subMonths(2);
            $harvestedAt = $startedAt->copy()->addDays(55)->setTime(8, 0);
            $season = Season::query()
                ->where('plot_id', $plot->id)
                ->where('crop_id', $crop->id)
                ->whereDate('started_at', $startedAt->toDateString())
                ->first();

            if ($season === null) {
                $season = $plot->seasons()->create([
                    'ended_at' => $harvestedAt->toDateString(),
                    'status' => 'closed',
                    'crop_id' => $crop->id,
                    'started_at' => $startedAt->toDateString(),
                ]);
            }

            $fertilizerOne = $this->availableBatch('Phân hữu cơ vi sinh mẫu');
            $fertilizerTwo = $this->availableBatch('Phân NPK mẫu');
            $pesticideOne = $this->availableBatch('Chế phẩm sinh học mẫu A');
            $pesticideTwo = $this->availableBatch('Thuốc BVTV mẫu B');

            $this->recordEvent(
                $season,
                $farmer,
                'sowing',
                $startedAt->copy()->addDay()->setTime(6, 30),
                null,
                null,
                'Xuống giống rau cải theo lịch sản xuất mẫu.',
            );
            $this->recordEvent(
                $season,
                $farmer,
                'fertilizing',
                $startedAt->copy()->addDays(10)->setTime(7, 0),
                $fertilizerOne,
                '5.000',
                'Bón phân hữu cơ lần 1.',
            );
            $this->recordEvent(
                $season,
                $farmer,
                'fertilizing',
                $startedAt->copy()->addDays(20)->setTime(7, 0),
                $fertilizerTwo,
                '4.000',
                'Bón phân NPK lần 2.',
            );
            $this->recordEvent(
                $season,
                $farmer,
                'spraying',
                $startedAt->copy()->addDays(30)->setTime(6, 0),
                $pesticideOne,
                '0.500',
                'Phun chế phẩm sinh học lần 1.',
            );
            $this->recordEvent(
                $season,
                $farmer,
                'spraying',
                $startedAt->copy()->addDays(35)->setTime(6, 0),
                $pesticideTwo,
                '0.300',
                'Phun thuốc BVTV lần 2; đã theo dõi thời gian cách ly.',
            );

            $lotCode = 'LOT-'.$harvestedAt->format('Ymd').'-DEMO';
            HarvestLot::query()->firstOrCreate(
                ['lot_code' => $lotCode],
                [
                    'season_id' => $season->id,
                    'harvested_at' => $harvestedAt,
                    'quantity_kg' => '85.500',
                ],
            );
        });
    }

    private function availableBatch(string $materialName): MaterialBatch
    {
        $material = Material::query()->where('name', $materialName)->firstOrFail();

        if (! $material->is_allowed) {
            throw new RuntimeException("Vật tư demo {$materialName} không được phép sử dụng.");
        }

        return $material->batches()
            ->whereDate('expiry_date', '>=', today()->toDateString())
            ->orderBy('expiry_date')
            ->firstOrFail();
    }

    private function recordEvent(
        Season $season,
        User $farmer,
        string $type,
        Carbon $eventAt,
        ?MaterialBatch $batch,
        ?string $quantity,
        string $note,
    ): void {
        $event = $season->diaryEvents()
            ->where('type', $type)
            ->where('event_at', $eventAt->toDateTimeString())
            ->first();

        if ($event === null) {
            $event = $season->diaryEvents()->create([
                'user_id' => $farmer->id,
                'type' => $type,
                'event_at' => $eventAt,
                'material_batch_id' => $batch?->id,
                'quantity' => $quantity,
                'note' => $note,
            ]);
        }

        if ($batch === null || $event->stockMovements()->where('type', 'out')->exists()) {
            return;
        }

        $batch->refresh();
        $quantityValue = (float) $quantity;

        if ($batch->expiry_date->lt($eventAt->toDateString()) || (float) $batch->qty_remaining < $quantityValue) {
            throw new RuntimeException("Lô vật tư {$batch->batch_no} không đủ điều kiện cho dữ liệu demo.");
        }

        $batch->decrement('qty_remaining', $quantityValue);
        $batch->stockMovements()->create([
            'type' => 'out',
            'qty' => $quantity,
            'moved_at' => $eventAt,
            'diary_event_id' => $event->id,
        ]);
    }
}
