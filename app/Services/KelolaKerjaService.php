<?php

namespace App\Services;

use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KelolaKerjaService
{
    public const WEEKLY_LIMIT_HOURS = 10.0;

    public const MONTHLY_LIMIT_HOURS = 40.0;

    public const DEFAULT_HOURLY_RATE = 35000;

    public function courseLabel(Pengumuman $lowongan): string
    {
        return trim(($lowongan->kode ? $lowongan->kode.' · ' : '').$lowongan->mata_kuliah);
    }

    public function effectiveHourlyRate(?Pengumuman $lowongan): int
    {
        return (int) ($lowongan?->honor ?: self::DEFAULT_HOURLY_RATE);
    }

    /**
     * Query timesheet entries belonging to a specific course, including legacy string-matched rows.
     *
     * @return Builder<Timesheet>
     */
    public function courseTimesheetQuery(Pengumuman $lowongan): Builder
    {
        $label = $this->courseLabel($lowongan);

        return Timesheet::query()->where(function (Builder $query) use ($lowongan, $label): void {
            $query->where('lowongan_id', $lowongan->id)
                ->orWhere(function (Builder $legacy) use ($lowongan, $label): void {
                    $legacy->whereNull('lowongan_id')
                        ->where(function (Builder $names) use ($lowongan, $label): void {
                            $names->where('mata_kuliah', $label)
                                ->orWhere('mata_kuliah', $lowongan->mata_kuliah);
                        });
                });
        });
    }

    public function findMatchingCourse(?string $rawCourse): ?Pengumuman
    {
        if (! $rawCourse) {
            return null;
        }

        foreach (Pengumuman::query()->latest()->get() as $lowongan) {
            if ($this->courseLabel($lowongan) === $rawCourse || $lowongan->mata_kuliah === $rawCourse) {
                return $lowongan;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Pendaftaran>
     */
    public function approvedRegistrationsForCurrentUser(): Collection
    {
        $query = Pendaftaran::query()
            ->with('lowongan')
            ->where('user_id', auth()->id())
            ->where('status', 'disetujui');

        return $query->get();
    }

    public function approvedRegistrationForCourse(Pengumuman $lowongan): ?Pendaftaran
    {
        return $this->approvedRegistrationsForCurrentUser()
            ->first(fn (Pendaftaran $p): bool => (int) $p->lowongan_id === (int) $lowongan->id);
    }

    /**
     * @return array<string, float>
     */
    public function quotaSummary(int $asistenId, Carbon $referenceDate, ?int $ignoreTimesheetId = null): array
    {
        $base = Timesheet::query()
            ->where('asisten_id', $asistenId)
            ->whereIn('status_approval', ['pending', 'approved'])
            ->when($ignoreTimesheetId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreTimesheetId));

        $weeklyUsed = (float) (clone $base)
            ->whereBetween('tanggal', [
                $referenceDate->copy()->startOfWeek()->toDateString(),
                $referenceDate->copy()->endOfWeek()->toDateString(),
            ])
            ->sum('jumlah_jam');

        $monthlyUsed = (float) (clone $base)
            ->whereBetween('tanggal', [
                $referenceDate->copy()->startOfMonth()->toDateString(),
                $referenceDate->copy()->endOfMonth()->toDateString(),
            ])
            ->sum('jumlah_jam');

        return [
            'weekly_used' => $weeklyUsed,
            'weekly_limit' => self::WEEKLY_LIMIT_HOURS,
            'weekly_remaining' => max(0.0, self::WEEKLY_LIMIT_HOURS - $weeklyUsed),
            'monthly_used' => $monthlyUsed,
            'monthly_limit' => self::MONTHLY_LIMIT_HOURS,
            'monthly_remaining' => max(0.0, self::MONTHLY_LIMIT_HOURS - $monthlyUsed),
        ];
    }

    public function calculateHoursFromTimeRange(string $jamMulai, string $jamSelesai): float
    {
        $start = $this->timeToMinutes($jamMulai);
        $end = $this->timeToMinutes($jamSelesai);

        return round(($end - $start) / 60, 2);
    }

    public function validateSubmission(
        int $asistenId,
        Carbon $tanggal,
        float $hours,
        ?string $jamMulai = null,
        ?string $jamSelesai = null,
        ?int $ignoreTimesheetId = null,
    ): ?string {
        $quota = $this->quotaSummary($asistenId, $tanggal, $ignoreTimesheetId);

        if (self::WEEKLY_LIMIT_HOURS + 0.001 < $quota['weekly_used'] + $hours) {
            return 'Total jam minggu ini akan menjadi '
                .number_format($quota['weekly_used'] + $hours, 1, ',', '.')
                .' jam, melebihi batas maksimal 10 jam per minggu.';
        }

        if (self::MONTHLY_LIMIT_HOURS + 0.001 < $quota['monthly_used'] + $hours) {
            return 'Total jam bulan ini akan menjadi '
                .number_format($quota['monthly_used'] + $hours, 1, ',', '.')
                .' jam, melebihi batas maksimal 40 jam per bulan.';
        }

        if ($jamMulai && $jamSelesai) {
            $newStart = $this->timeToMinutes($jamMulai);
            $newEnd = $this->timeToMinutes($jamSelesai);

            $sameDayEntries = Timesheet::query()
                ->where('asisten_id', $asistenId)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->where('status_approval', '!=', 'rejected')
                ->whereNotNull('jam_mulai')
                ->whereNotNull('jam_selesai')
                ->when($ignoreTimesheetId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreTimesheetId))
                ->get();

            foreach ($sameDayEntries as $existing) {
                $existingStart = $this->timeToMinutes((string) $existing->jam_mulai);
                $existingEnd = $this->timeToMinutes((string) $existing->jam_selesai);

                if ($newStart < $existingEnd && $newEnd > $existingStart) {
                    return 'Jam pelaksanaan bentrok dengan timesheet lain di tanggal yang sama ('
                        .substr((string) $existing->jam_mulai, 0, 5).' - '
                        .substr((string) $existing->jam_selesai, 0, 5).' WIB).';
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, int|float>
     */
    public function courseStats(Pengumuman $lowongan, ?int $asistenId = null): array
    {
        $entries = $this->courseTimesheetQuery($lowongan)
            ->when($asistenId !== null, fn (Builder $q) => $q->where('asisten_id', $asistenId))
            ->get();

        $tarif = $this->effectiveHourlyRate($lowongan);
        $approved = $entries->where('status_approval', 'approved');
        $unpaid = $approved->where('status_pembayaran', '!=', 'sudah_dibayar');
        $paid = $approved->where('status_pembayaran', 'sudah_dibayar');

        $unpaidHonor = (int) $unpaid->sum(fn (Timesheet $t): int => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $tarif)));
        $paidHonor = (int) $paid->sum(fn (Timesheet $t): int => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $tarif)));

        return [
            'total_entries' => $entries->count(),
            'pending_count' => $entries->where('status_approval', 'pending')->count(),
            'approved_count' => $approved->count(),
            'rejected_count' => $entries->where('status_approval', 'rejected')->count(),
            'approved_hours' => (float) $approved->sum('jumlah_jam'),
            'unpaid_hours' => (float) $unpaid->sum('jumlah_jam'),
            'paid_hours' => (float) $paid->sum('jumlah_jam'),
            'unpaid_honor' => $unpaidHonor,
            'paid_honor' => $paidHonor,
            'tarif' => $tarif,
        ];
    }

    /**
     * Group unpaid approved timesheets into monthly honor bills.
     *
     * @param  Collection<int, Timesheet>  $entries
     * @return array<int, array<string, mixed>>
     */
    public function groupUnpaidMonthlyBills(Collection $entries, int $defaultRate): array
    {
        return $entries
            ->groupBy(fn (Timesheet $t): string => $t->tanggal?->format('Y-m') ?? 'tanpa-periode')
            ->sortKeys()
            ->map(function (Collection $rows, string $monthKey) use ($defaultRate): array {
                $firstDate = $rows->first(fn (Timesheet $t): bool => $t->tanggal !== null)?->tanggal;
                $totalHours = (float) $rows->sum('jumlah_jam');
                $totalHonor = (int) $rows->sum(
                    fn (Timesheet $t): int => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $defaultRate))
                );

                return [
                    'month_key' => $monthKey,
                    'periode_label' => $firstDate ? $firstDate->translatedFormat('F Y') : 'Tanpa Periode',
                    'entries_count' => $rows->count(),
                    'total_hours' => $totalHours,
                    'total_honor' => $totalHonor,
                    'timesheet_ids' => $rows->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Build distinct month filter options (['2026-11' => 'November 2026', ...]) from a timesheet query.
     *
     * @param  Builder<Timesheet>  $query
     * @return array<string, string>
     */
    public function monthFilterOptions(Builder $query): array
    {
        $dates = (clone $query)
            ->whereNotNull('tanggal')
            ->orderBy('tanggal')
            ->pluck('tanggal');

        $options = [];
        foreach ($dates as $date) {
            $carbon = $date instanceof Carbon ? $date : Carbon::parse((string) $date);
            $key = $carbon->format('Y-m');
            if (! isset($options[$key])) {
                $options[$key] = $carbon->translatedFormat('F Y');
            }
        }

        return $options;
    }

    /**
     * Apply month ('YYYY-MM') filter to a timesheet query when valid.
     *
     * @param  Builder<Timesheet>  $query
     */
    public function applyMonthFilter(Builder $query, ?string $bulan): string
    {
        $bulan = trim((string) $bulan);
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            return '';
        }

        $monthStart = Carbon::createFromFormat('!Y-m', $bulan)->startOfMonth();
        $query->whereBetween('tanggal', [
            $monthStart->toDateString(),
            $monthStart->copy()->endOfMonth()->toDateString(),
        ]);

        return $bulan;
    }

    private function timeToMinutes(string $time): int
    {
        [$h, $m] = array_pad(explode(':', substr($time, 0, 5)), 2, '0');

        return ((int) $h * 60) + (int) $m;
    }
}
