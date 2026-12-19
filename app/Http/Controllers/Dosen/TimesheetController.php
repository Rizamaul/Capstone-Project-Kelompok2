<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Services\KelolaKerjaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TimesheetController extends Controller
{
    public function __construct(private readonly KelolaKerjaService $service) {}

    public function index(Request $request): View
    {
        [$query, $filters] = $this->filteredQuery($request);

        $entries = $query->paginate(15)->withQueryString();
        $statistik = $this->statistics();

        $matakuliahOptions = Timesheet::query()
            ->whereHas('lowongan', fn (Builder $query) => $query->where('dosen_id', auth()->id()))
            ->whereNotNull('mata_kuliah')
            ->distinct()
            ->orderBy('mata_kuliah')
            ->pluck('mata_kuliah')
            ->all();

        $courseMetaMap = $this->courseMetaMap();
        $monthOptions = $this->service->monthFilterOptions($this->ownedTimesheets());

        return view('dosen.timesheet.index', compact('entries', 'statistik', 'filters', 'matakuliahOptions', 'courseMetaMap', 'monthOptions'));
    }

    public function exportPdf(Request $request): Response
    {
        [$query, $filters] = $this->filteredQuery($request);

        $entries = $query->get();
        $approvedEntries = $entries->where('status_approval', 'approved');
        $totalJamDisetujui = (float) $approvedEntries->sum('jumlah_jam');
        $estimasiHonor = (int) $approvedEntries->sum(fn (Timesheet $entry): int => $entry->estimasiHonor());

        $statistik = [
            'total' => $entries->count(),
            'disetujui' => $approvedEntries->count(),
            'menunggu' => $entries->where('status_approval', 'pending')->count(),
            'ditolak' => $entries->where('status_approval', 'rejected')->count(),
            'total_jam' => $totalJamDisetujui,
            'estimasi_honor' => $estimasiHonor,
        ];

        $generatedAt = now()->translatedFormat('d M Y, H:i').' WIB';

        $pdf = Pdf::loadView('dosen.timesheet.pdf', compact('entries', 'statistik', 'filters', 'generatedAt'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('rekap-timesheet-asisten-'.now()->format('Ymd-His').'.pdf');
    }

    public function show(Request $request, int $id): View
    {
        $entry = $this->ownedTimesheets()
            ->with(['asisten', 'lowongan'])
            ->findOrFail($id);
        $courseMetaMap = $this->courseMetaMap();
        $meta = $courseMetaMap[$entry->mata_kuliah ?? ''] ?? null;
        $parts = explode(' · ', (string) ($entry->mata_kuliah ?? ''), 2);
        $code = $entry->lowongan?->kode ?? $meta['kode'] ?? (count($parts) === 2 ? $parts[0] : '—');
        $courseName = $entry->lowongan?->mata_kuliah ?? (count($parts) === 2 ? $parts[1] : ($entry->mata_kuliah ?? 'Asistensi Praktikum'));
        $kelas = $entry->lowongan?->kelas ?? $meta['kelas'] ?? null;
        $sks = $entry->lowongan?->sks ?? $meta['sks'] ?? 3;
        $fromKelolaKerja = $request->query('from') === 'kelola-kerja' && $entry->lowongan_id !== null;

        return view('dosen.timesheet.detail', [
            'entry' => $entry,
            'id' => $id,
            'code' => $code,
            'courseName' => $courseName,
            'kelas' => $kelas,
            'sks' => $sks,
            'fromKelolaKerja' => $fromKelolaKerja,
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_revisi' => ['nullable', 'required_if:status,rejected', 'string', 'max:2000'],
        ]);

        $entry = $this->ownedTimesheets()
            ->with('lowongan')
            ->findOrFail($id);
        abort_if($entry->status_approval !== 'pending', 409, 'Timesheet ini sudah ditinjau.');

        $course = $entry->lowongan ?? $this->service->findMatchingCourse($entry->mata_kuliah);

        $entry->update([
            'lowongan_id' => $entry->lowongan_id ?? $course?->id,
            'semester' => $entry->semester ?? $course?->semester,
            'tarif_honor' => $validated['status'] === 'approved'
                ? ($entry->tarif_honor ?? $this->service->effectiveHourlyRate($course))
                : $entry->tarif_honor,
            'status_approval' => $validated['status'],
            'catatan_revisi' => $validated['catatan_revisi'] ?? null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        if ($request->input('redirect_to') === 'kelola-kerja' && $course) {
            return redirect()
                ->route('dosen.kelola-kerja.show', ['lowongan' => $course->id, 'tab' => 'timesheet'])
                ->with('success', 'Keputusan timesheet berhasil disimpan.');
        }

        return redirect()->route('dosen.timesheet.show', $entry)
            ->with('success', 'Keputusan timesheet berhasil disimpan.');
    }

    public function approvePending(): RedirectResponse
    {
        $pending = $this->ownedTimesheets()
            ->with('lowongan')
            ->where('status_approval', 'pending')
            ->get();

        $updated = 0;

        foreach ($pending as $entry) {
            $course = $entry->lowongan ?? $this->service->findMatchingCourse($entry->mata_kuliah);
            $entry->update([
                'lowongan_id' => $entry->lowongan_id ?? $course?->id,
                'semester' => $entry->semester ?? $course?->semester,
                'tarif_honor' => $entry->tarif_honor ?? $this->service->effectiveHourlyRate($course),
                'status_approval' => 'approved',
                'catatan_revisi' => null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $updated++;
        }

        return back()->with('success', "{$updated} timesheet menunggu berhasil disetujui.");
    }

    /**
     * Build the filtered timesheet query shared by listing and PDF export.
     *
     * @return array{0: Builder<Timesheet>, 1: array<string, mixed>}
     */
    private function filteredQuery(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'matakuliah' => ['nullable', 'string', 'max:150'],
            'semester' => ['nullable', 'string', 'max:60'],
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $query = $this->ownedTimesheets()
            ->with(['asisten', 'lowongan'])
            ->latest('tanggal');
        $hasUserNim = Schema::hasColumn('users', 'nim');

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($subQuery) use ($search, $hasUserNim): void {
                $subQuery->where('mata_kuliah', 'like', "%{$search}%")
                    ->orWhere('aktivitas', 'like', "%{$search}%")
                    ->orWhere('uraian_pekerjaan', 'like', "%{$search}%")
                    ->orWhereHas('pendaftaran', fn ($p) => $p->where('nim', 'like', "%{$search}%"))
                    ->orWhereHas('asisten', function ($asistenQuery) use ($search, $hasUserNim): void {
                        $asistenQuery->where('name', 'like', "%{$search}%");
                        if ($hasUserNim) {
                            $asistenQuery->orWhere('nim', 'like', "%{$search}%");
                        }
                    });
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status_approval', $filters['status']);
        }

        if (! empty($filters['matakuliah'])) {
            $query->where('mata_kuliah', 'like', "%{$filters['matakuliah']}%");
        }

        if (! empty($filters['semester'])) {
            $semester = $filters['semester'];
            $query->where(function (Builder $sub) use ($semester): void {
                $sub->where('semester', $semester)
                    ->orWhereHas('lowongan', fn (Builder $l) => $l->where('semester', $semester));
            });
        }

        if (! empty($filters['bulan'])) {
            $this->service->applyMonthFilter($query, $filters['bulan']);
        }

        return [$query, $filters];
    }

    /**
     * @return array<string, float|int>
     */
    private function statistics(): array
    {
        $approvedEntries = $this->ownedTimesheets()
            ->with('lowongan')
            ->where('status_approval', 'approved')
            ->get();

        $totalJamDisetujui = (float) $approvedEntries->sum('jumlah_jam');
        $jamMingguan = (float) $approvedEntries
            ->filter(fn (Timesheet $entry): bool => $entry->tanggal !== null && $entry->tanggal->between(now()->startOfWeek(), now()->endOfWeek()))
            ->sum('jumlah_jam');
        $jamBulanan = (float) $approvedEntries
            ->filter(fn (Timesheet $entry): bool => $entry->tanggal !== null && $entry->tanggal->between(now()->startOfMonth(), now()->endOfMonth()))
            ->sum('jumlah_jam');
        $estimasiHonor = (int) $approvedEntries->sum(fn (Timesheet $entry): int => $entry->estimasiHonor());

        return [
            'disetujui' => $approvedEntries->count(),
            'menunggu' => $this->ownedTimesheets()->where('status_approval', 'pending')->count(),
            'total_jam' => $totalJamDisetujui,
            'jam_mingguan' => $jamMingguan,
            'jam_bulanan' => $jamBulanan,
            'total' => $this->ownedTimesheets()->count(),
            'estimasi_honor' => $estimasiHonor,
        ];
    }

    /**
     * @return array<string, array{kode: string, kelas: ?string, sks: int, jadwal: ?string}>
     */
    private function courseMetaMap(): array
    {
        $map = [];

        foreach (Pengumuman::query()
            ->where('dosen_id', auth()->id())
            ->latest()
            ->get() as $lowongan) {
            $key = trim(($lowongan->kode ? $lowongan->kode.' · ' : '').$lowongan->mata_kuliah);
            $meta = [
                'kode' => $lowongan->kode ?? '—',
                'kelas' => $lowongan->kelas ?: null,
                'sks' => (int) ($lowongan->sks ?? 3),
                'jadwal' => $lowongan->jadwal ?: null,
            ];
            $map[$key] = $meta;
            $map[$lowongan->mata_kuliah] = $map[$lowongan->mata_kuliah] ?? $meta;
        }

        return $map;
    }

    /**
     * @return Builder<Timesheet>
     */
    private function ownedTimesheets(): Builder
    {
        return Timesheet::query()
            ->whereHas('lowongan', fn (Builder $query) => $query->where('dosen_id', auth()->id()));
    }
}
