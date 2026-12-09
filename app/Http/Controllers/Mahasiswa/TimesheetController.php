<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Services\KelolaKerjaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TimesheetController extends Controller
{
    public function __construct(private readonly KelolaKerjaService $service) {}

    public function index(): View
    {
        $userId = auth()->id() ?? 1;
        $courseMetaMap = $this->courseMetaMap();

        $entries = Timesheet::query()
            ->with('lowongan')
            ->where('asisten_id', $userId)
            ->latest('tanggal')
            ->get()
            ->map(function (Timesheet $entry) use ($courseMetaMap): array {
                $rawCourse = $entry->mata_kuliah ?? 'Algoritma & Struktur Data';
                $parts = explode(' · ', $rawCourse, 2);
                $meta = $courseMetaMap[$rawCourse] ?? null;
                $code = $entry->lowongan?->kode ?? $meta['kode'] ?? (count($parts) === 2 ? $parts[0] : '—');
                $courseName = $entry->lowongan?->mata_kuliah ?? (count($parts) === 2 ? $parts[1] : $rawCourse);
                $timeRange = ($entry->jam_mulai && $entry->jam_selesai)
                    ? substr((string) $entry->jam_mulai, 0, 5).' - '.substr((string) $entry->jam_selesai, 0, 5).' WIB'
                    : ($entry->lowongan?->jadwal ?? $meta['jadwal'] ?? '08.00 - 11.00 WIB');

                return [
                    'id' => $entry->id,
                    'course' => $courseName,
                    'raw_course' => $rawCourse,
                    'code' => $code,
                    'class' => $entry->lowongan?->kelas ?? $meta['kelas'] ?? null,
                    'sks' => $entry->lowongan?->sks ?? $meta['sks'] ?? 3,
                    'week' => 'Minggu '.$entry->tanggal->weekOfYear,
                    'title' => $entry->aktivitas ?: 'Mendampingi Praktikum',
                    'activity' => $entry->uraian_pekerjaan ?: 'Mendampingi sesi lab dan membantu mahasiswa.',
                    'date' => $entry->tanggal->translatedFormat('d M, Y'),
                    'time_range' => $timeRange,
                    'hours' => (float) $entry->jumlah_jam,
                    'status' => match ($entry->status_approval) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu',
                    },
                    'catatan_revisi' => $entry->catatan_revisi ?: '',
                ];
            })
            ->all();

        $totalJamDisetujui = (float) Timesheet::query()
            ->where('asisten_id', $userId)
            ->where('status_approval', 'approved')
            ->sum('jumlah_jam');

        $pendingCount = Timesheet::query()
            ->where('asisten_id', $userId)
            ->where('status_approval', 'pending')
            ->count();

        $matakuliahAktif = $this->activeCourses();
        $isAsistenAktif = count($matakuliahAktif) > 0;
        $quota = $this->service->quotaSummary($userId, now());

        return view('mahasiswa.timesheet', compact('entries', 'totalJamDisetujui', 'pendingCount', 'matakuliahAktif', 'isAsistenAktif', 'quota'));
    }

    public function show(Timesheet $timesheet): View
    {
        abort_if(auth()->check() && (int) $timesheet->asisten_id !== (int) auth()->id(), 403, 'Anda tidak berhak melihat timesheet ini.');

        $rawCourse = $timesheet->mata_kuliah ?? 'Algoritma & Struktur Data';
        $parts = explode(' · ', $rawCourse, 2);
        $meta = $this->courseMetaMap()[$rawCourse] ?? null;
        $code = $timesheet->lowongan?->kode ?? $meta['kode'] ?? (count($parts) === 2 ? $parts[0] : '—');
        $courseName = $timesheet->lowongan?->mata_kuliah ?? (count($parts) === 2 ? $parts[1] : $rawCourse);

        return view('mahasiswa.timesheet-detail', [
            'entry' => $timesheet,
            'courseName' => $courseName,
            'code' => $code,
            'kelas' => $timesheet->lowongan?->kelas ?? $meta['kelas'] ?? null,
            'sks' => $timesheet->lowongan?->sks ?? $meta['sks'] ?? 3,
        ]);
    }

    public function edit(Timesheet $timesheet): View
    {
        abort_if(auth()->check() && (int) $timesheet->asisten_id !== (int) auth()->id(), 403, 'Anda tidak berhak mengubah timesheet ini.');
        abort_if($timesheet->status_approval === 'approved', 403, 'Timesheet yang sudah disetujui tidak dapat diubah lagi.');

        $rawCourse = $timesheet->mata_kuliah ?? 'Algoritma & Struktur Data';
        $parts = explode(' · ', $rawCourse, 2);
        $code = count($parts) === 2 ? $parts[0] : 'IF101';
        $courseName = count($parts) === 2 ? $parts[1] : $rawCourse;
        $matakuliahAktif = $this->activeCourses();

        return view('mahasiswa.timesheet-edit', [
            'entry' => $timesheet,
            'courseName' => $courseName,
            'code' => $code,
            'matakuliahAktif' => $matakuliahAktif,
        ]);
    }

    public function update(Request $request, Timesheet $timesheet): RedirectResponse
    {
        abort_if(auth()->check() && (int) $timesheet->asisten_id !== (int) auth()->id(), 403, 'Anda tidak berhak mengubah timesheet ini.');
        abort_if($timesheet->status_approval === 'approved', 403, 'Timesheet yang sudah disetujui tidak dapat diubah lagi.');

        $matakuliahAktif = $this->activeCourses();

        $validated = $request->validate([
            'matakuliah' => ['sometimes', 'required', 'string'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam' => ['required', 'numeric', 'min:0.5', 'max:10', 'multiple_of:0.5'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'aktivitas' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:1000'],
        ]);

        $userId = auth()->id() ?? $timesheet->asisten_id ?? 1;
        $hours = (float) $validated['jam'];

        $quotaError = $this->service->validateSubmission(
            (int) $userId,
            Carbon::parse($validated['tanggal']),
            $hours,
            $validated['jam_mulai'] ?? null,
            $validated['jam_selesai'] ?? null,
            $timesheet->id
        );

        if ($quotaError !== null) {
            return back()->withInput()->withErrors(['jam' => $quotaError]);
        }

        $selectedCourseName = $validated['matakuliah'] ?? $timesheet->mata_kuliah;
        $course = $this->service->findMatchingCourse($selectedCourseName);

        $timesheet->update([
            'lowongan_id' => $course?->id ?? $timesheet->lowongan_id,
            'semester' => $course?->semester ?? $timesheet->semester,
            'tarif_honor' => $course ? $this->service->effectiveHourlyRate($course) : $timesheet->tarif_honor,
            'tanggal' => $validated['tanggal'],
            'jam_mulai' => $validated['jam_mulai'] ?? $timesheet->jam_mulai,
            'jam_selesai' => $validated['jam_selesai'] ?? $timesheet->jam_selesai,
            'jumlah_jam' => $hours,
            'mata_kuliah' => $selectedCourseName,
            'aktivitas' => $validated['aktivitas'],
            'uraian_pekerjaan' => $validated['deskripsi'],
            'status_approval' => 'pending',
            'catatan_revisi' => null,
        ]);

        return redirect()->route('mahasiswa.timesheet.show', $timesheet->id)
            ->with('success', 'Timesheet berhasil diperbarui dan diajukan kembali untuk review.');
    }

    public function store(Request $request): RedirectResponse
    {
        $matakuliahAktif = $this->activeCourses();

        if ($matakuliahAktif === []) {
            return back()
                ->withInput()
                ->withErrors([
                    'matakuliah' => 'Pengisian timesheet hanya tersedia untuk mahasiswa yang sudah berstatus asisten praktikum (pendaftaran disetujui).',
                ]);
        }

        $validated = $request->validate([
            'matakuliah' => ['required', 'string', Rule::in($matakuliahAktif)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam' => ['required', 'numeric', 'min:0.5', 'max:10', 'multiple_of:0.5'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'aktivitas' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:1000'],
        ]);

        $userId = auth()->id() ?? 1;
        $hours = (float) $validated['jam'];

        $quotaError = $this->service->validateSubmission(
            (int) $userId,
            Carbon::parse($validated['tanggal']),
            $hours,
            $validated['jam_mulai'] ?? null,
            $validated['jam_selesai'] ?? null
        );

        if ($quotaError !== null) {
            return back()->withInput()->withErrors(['jam' => $quotaError]);
        }

        $course = $this->service->findMatchingCourse($validated['matakuliah']);
        $registration = $course ? $this->service->approvedRegistrationForCourse($course) : null;

        Timesheet::create([
            'asisten_id' => $userId,
            'lowongan_id' => $course?->id,
            'pendaftaran_id' => $registration?->id,
            'tanggal' => $validated['tanggal'],
            'jam_mulai' => $validated['jam_mulai'] ?? null,
            'jam_selesai' => $validated['jam_selesai'] ?? null,
            'jumlah_jam' => $hours,
            'tarif_honor' => $this->service->effectiveHourlyRate($course),
            'mata_kuliah' => $validated['matakuliah'],
            'semester' => $course?->semester,
            'aktivitas' => $validated['aktivitas'],
            'uraian_pekerjaan' => $validated['deskripsi'],
            'status_approval' => 'pending',
            'status_pembayaran' => 'belum_dibayar',
        ]);

        return redirect()->route('mahasiswa.timesheet')
            ->with('success', 'Timesheet berhasil diajukan dan sedang menunggu review dosen.');
    }

    /**
     * @return array<int, string>
     */
    private function activeCourses(): array
    {
        return $this->service->approvedRegistrationsForCurrentUser()
            ->map(fn (Pendaftaran $pendaftaran): ?Pengumuman => $pendaftaran->lowongan)
            ->filter()
            ->unique('id')
            ->sortBy('mata_kuliah')
            ->map(fn (Pengumuman $lowongan): string => $this->service->courseLabel($lowongan))
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{kode: string, kelas: ?string, sks: int, jadwal: ?string}>
     */
    private function courseMetaMap(): array
    {
        $map = [];

        foreach (Pengumuman::query()->latest()->get() as $lowongan) {
            $key = $this->service->courseLabel($lowongan);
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
}
