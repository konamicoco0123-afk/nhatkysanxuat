<?php

namespace App\Services;

use App\Models\HarvestLot;
use App\Models\Season;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HarvestService
{
    /**
     * @return array{last_sprayed_at: Carbon, required_date: Carbon, phi_days: int, material_name: string}|null
     */
    public function withholdingPeriod(Season $season): ?array
    {
        $sprayEvents = $season->diaryEvents()
            ->with('materialBatch.material')
            ->where('type', 'spraying')
            ->whereNotNull('material_batch_id')
            ->orderByDesc('event_at')
            ->orderByDesc('id')
            ->get();

        if ($sprayEvents->isEmpty()) {
            return null;
        }

        $limitingPeriod = null;

        foreach ($sprayEvents as $sprayEvent) {
            $lastSprayedAt = $sprayEvent->event_at->copy()->startOfDay();
            $phiDays = (int) ($sprayEvent->materialBatch?->material?->phi_days ?? 0);
            $requiredDate = $lastSprayedAt->copy()->addDays($phiDays);

            if ($limitingPeriod === null || $requiredDate->gt($limitingPeriod['required_date'])) {
                $limitingPeriod = [
                    'last_sprayed_at' => $lastSprayedAt,
                    'required_date' => $requiredDate,
                    'phi_days' => $phiDays,
                    'material_name' => $sprayEvent->materialBatch?->material?->name ?? 'không xác định',
                ];
            }
        }

        return $limitingPeriod;
    }

    /**
     * @param  array{harvested_at: string, quantity_kg: numeric-string|int|float}  $attributes
     */
    public function create(Season $season, User $user, array $attributes): HarvestLot
    {
        return DB::transaction(function () use ($season, $user, $attributes): HarvestLot {
            $season = Season::query()->whereKey($season->id)->lockForUpdate()->findOrFail($season->id);
            $this->ensureSeasonBelongsToUser($season, $user);
            $this->ensureSeasonIsActive($season);
            $this->ensureWithholdingPeriodHasPassed($season, $attributes['harvested_at']);

            $harvestedAt = Carbon::parse($attributes['harvested_at']);
            $lotCode = $this->generateLotCode($harvestedAt);

            return $season->harvestLots()->create([
                'lot_code' => $lotCode,
                'harvested_at' => $harvestedAt,
                'quantity_kg' => $attributes['quantity_kg'],
            ]);
        }, 3);
    }

    private function ensureSeasonBelongsToUser(Season $season, User $user): void
    {
        if (! $user->hasRole('farmer') || ! $season->plot()->where('farm_id', $user->farm_id)->exists()) {
            throw new AuthorizationException('Bạn không có quyền tạo lô thu hoạch cho mùa vụ này.');
        }
    }

    private function ensureSeasonIsActive(Season $season): void
    {
        if ($season->status !== 'active') {
            throw ValidationException::withMessages([
                'harvested_at' => 'Mùa vụ đã đóng; không thể tạo lô thu hoạch.',
            ]);
        }
    }

    private function ensureWithholdingPeriodHasPassed(Season $season, string $harvestedAt): void
    {
        $period = $this->withholdingPeriod($season);

        if ($period === null) {
            return;
        }

        $harvestDate = Carbon::parse($harvestedAt)->startOfDay();
        $requiredDate = $period['required_date']->copy()->startOfDay();

        if ($harvestDate->lt($requiredDate)) {
            $remainingDays = (int) $harvestDate->diffInDays($requiredDate);

            throw ValidationException::withMessages([
                'harvested_at' => sprintf(
                    'Còn %d ngày mới hết thời gian cách ly của thuốc %s.',
                    $remainingDays,
                    $period['material_name'],
                ),
            ]);
        }
    }

    private function generateLotCode(Carbon $harvestedAt): string
    {
        $prefix = 'LOT-'.$harvestedAt->format('Ymd').'-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $lotCode = $prefix.Str::upper(Str::random(4));

            if (! HarvestLot::query()->where('lot_code', $lotCode)->exists()) {
                return $lotCode;
            }
        }

        throw ValidationException::withMessages([
            'harvested_at' => 'Không thể tạo mã lô duy nhất. Vui lòng thử lại.',
        ]);
    }
}
