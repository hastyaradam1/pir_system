<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherUploadWindow extends Model
{

    public const MODE_WEEKLY = 'weekly';
    public const MODE_FIXED = 'fixed';

    protected $fillable = [
        'title',
        'type',
        'schedule_mode',
        'education_year',
        'start_weekday',
        'start_time',
        'end_weekday',
        'end_time',
        'starts_at',
        'ends_at',
        'is_active',
        'department_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public static function weekdayLabels(): array
    {
        return [
            0 => 'یەکشەممە',
            1 => 'دووشەممە',
            2 => 'سێشەممە',
            3 => 'چوارشەممە',
            4 => 'پێنجشەممە',
            5 => 'هەینی',
            6 => 'شەممە',
        ];
    }

    /**
     * Current open period for this window, or null if closed now.
     *
     * @return array{starts_at: Carbon, ends_at: Carbon}|null
     */
    public function currentPeriod(?Carbon $now = null): ?array
    {
        $now = $now ? $now->copy() : now();
        $range = $this->periodContaining($now);

        if (! $range) {
            return null;
        }

        if ($now->gte($range['starts_at']) && $now->lte($range['ends_at'])) {
            return $range;
        }

        return null;
    }

    /**
     * Period that should be checked for submissions (current open period,
     * or the most recent closed period for missing-list).
     *
     * @return array{starts_at: Carbon, ends_at: Carbon}|null
     */
    public function relevantPeriod(?Carbon $now = null): ?array
    {
        $now = $now ? $now->copy() : now();
        $open = $this->currentPeriod($now);
        if ($open) {
            return $open;
        }

        return $this->latestPastPeriod($now);
    }

    public function isOpenNow(?Carbon $now = null): bool
    {
        return $this->currentPeriod($now) !== null;
    }

    /**
     * open | waiting | closed | inactive
     */
    public function statusKey(?Carbon $now = null): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        $now = $now ? $now->copy() : now();

        if ($this->currentPeriod($now)) {
            return 'open';
        }

        if ($this->schedule_mode === self::MODE_FIXED) {
            if ($this->starts_at && $now->lt($this->starts_at)) {
                return 'waiting';
            }

            return 'closed';
        }

        $period = $this->periodContaining($now);
        if ($period && $now->lt($period['starts_at'])) {
            return 'waiting';
        }

        return 'closed';
    }

    /**
     * @return array{starts_at: Carbon, ends_at: Carbon}|null
     */
    public function periodContaining(Carbon $now): ?array
    {
        if ($this->schedule_mode === self::MODE_FIXED) {
            if (! $this->starts_at || ! $this->ends_at) {
                return null;
            }

            return [
                'starts_at' => $this->starts_at->copy(),
                'ends_at' => $this->ends_at->copy(),
            ];
        }

        if (
            $this->start_weekday === null
            || $this->end_weekday === null
            || blank($this->start_time)
            || blank($this->end_time)
        ) {
            return null;
        }

        // Find the start datetime of the weekly window that contains (or just ended before) $now
        $start = $this->weeklyAnchor($now, (int) $this->start_weekday, (string) $this->start_time);
        $end = $this->weeklyEndFromStart($start);

        // If now is before this week's start, use previous week
        if ($now->lt($start)) {
            $start->subWeek();
            $end = $this->weeklyEndFromStart($start);
        }

        // If now is after end, still return this period as "containing" for history —
        // caller uses betweenIncluded for open check
        return [
            'starts_at' => $start,
            'ends_at' => $end,
        ];
    }

    /**
     * @return array{starts_at: Carbon, ends_at: Carbon}|null
     */
    public function latestPastPeriod(?Carbon $now = null): ?array
    {
        $now = $now ? $now->copy() : now();

        if ($this->schedule_mode === self::MODE_FIXED) {
            if (! $this->starts_at || ! $this->ends_at) {
                return null;
            }
            if ($now->gt($this->ends_at)) {
                return [
                    'starts_at' => $this->starts_at->copy(),
                    'ends_at' => $this->ends_at->copy(),
                ];
            }

            return null;
        }

        $period = $this->periodContaining($now);
        if (! $period) {
            return null;
        }

        if ($now->gt($period['ends_at'])) {
            return $period;
        }

        // Still inside or before — use previous week
        $start = $period['starts_at']->copy()->subWeek();

        return [
            'starts_at' => $start,
            'ends_at' => $this->weeklyEndFromStart($start),
        ];
    }

    private function weeklyAnchor(Carbon $now, int $weekday, string $time): Carbon
    {
        $date = $now->copy()->startOfDay();
        $currentDow = (int) $date->dayOfWeek; // 0=Sun
        $diff = ($currentDow - $weekday + 7) % 7;
        $date->subDays($diff);

        [$h, $m, $s] = array_pad(explode(':', $time), 3, '0');

        return $date->setTime((int) $h, (int) $m, (int) $s);
    }

    private function weeklyEndFromStart(Carbon $start): Carbon
    {
        $endWeekday = (int) $this->end_weekday;
        $startWeekday = (int) $this->start_weekday;
        $days = ($endWeekday - $startWeekday + 7) % 7;
        if ($days === 0 && (string) $this->end_time <= (string) $this->start_time) {
            $days = 7;
        }

        [$h, $m, $s] = array_pad(explode(':', (string) $this->end_time), 3, '0');

        return $start->copy()->addDays($days)->setTime((int) $h, (int) $m, (int) $s);
    }
}
