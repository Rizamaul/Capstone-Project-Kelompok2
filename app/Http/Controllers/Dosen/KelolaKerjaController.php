<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\PembayaranHonor;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Services\KelolaKerjaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class KelolaKerjaController extends Controller
{
    public function __construct(private readonly KelolaKerjaService $service) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $courses = Pengumuman::query()
            ->where('dosen_id', auth()->id())
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('mata_kuliah', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%")
                        ->orWhere('kelas', 'like', "%{$q}%")
                        ->orWhere('semester', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->get()
            ->map(function (Pengumuman $course): array {
                $stats = $this->service->courseStats($course);

                return [
                    'model' => $course,
                    'stats' => $stats,
                ];
            });

        $summary = [
            'total_courses' => $courses->count(),
            'total_pending' => $courses->sum(fn (array $item): int => (int) $item['stats']['pending_count']),
            'total_unpaid_honor' => $courses->sum(fn (array $item): int => (int) $item['stats']['unpaid_honor']),
            'total_paid_honor' => $courses->sum(fn (array $item): int => (int) $item['stats']['paid_honor']),
        ];

        return view('dosen.kelola-kerja.index', compact('courses', 'summary', 'q'));
    }

    public function show(Request $request, Pengumuman $lowongan): View
    {
        $this->ensureOwnedCourse($lowongan);
        $tab = $request->query('tab') === 'honor' ? 'honor' : 'timesheet';
        $statusFilter = $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $stats = $this->service->courseStats($lowongan);
        $tarif = (int) $stats['tarif'];

        $timesheetQuery = $this->service->courseTimesheetQuery($lowongan)
            ->with(['asisten', 'pembayaranHonor'])
            ->latest('tanggal')
            ->latest('id');

        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $timesheetQuery->where('status_approval', $statusFilter);
        }

        if ($q !== '') {
            $timesheetQuery->where(function ($sub) use ($q): void {
                $sub->where('aktivitas', 'like', "%{$q}%")
                    ->orWhere('uraian_pekerjaan', 'like', "%{$q}%")
                    ->orWhereHas('asisten', fn ($asisten) => $asisten->where('name', 'like', "%{$q}%"));
            });
        }

        $entries = $timesheetQuery->get();

        // Build per-assistant honor breakdown for this course
        $approvedEntries = $this->service->courseTimesheetQuery($lowongan)
            ->with('asisten')
            ->where('status_approval', 'approved')
            ->orderBy('tanggal')
            ->get();

        $registrationsByUser = Pendaftaran::query()
            ->where('lowongan_id', $lowongan->id)
            ->get()
            ->keyBy('user_id');

        $assistants = $approvedEntries
            ->groupBy('asisten_id')
            ->map(function ($rows, $asistenId) use ($tarif, $registrationsByUser): array {
                $first = $rows->first();
                $pendaftaran = $registrationsByUser->get($asistenId);
                $nama = $first?->asisten?->name ?? $pendaftaran?->nama ?? 'Asisten #'.$asistenId;
                $nim = $pendaftaran?->nim ?? ('12'.str_pad((string) $asistenId, 7, '0', STR_PAD_LEFT));

                $unpaid = $rows->where('status_pembayaran', '!=', 'sudah_dibayar')->values();
                $paid = $rows->where('status_pembayaran', 'sudah_dibayar')->values();

                $unpaidHours = (float) $unpaid->sum('jumlah_jam');
                $paidHours = (float) $paid->sum('jumlah_jam');
                $unpaidHonor = (int) $unpaid->sum(fn (Timesheet $t): int => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $tarif)));
                $paidHonor = (int) $paid->sum(fn (Timesheet $t): int => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $tarif)));

                return [
                    'asisten_id' => (int) $asistenId,
                    'nama' => $nama,
                    'nim' => $nim,
                    'nama_bank' => $first?->asisten?->nama_bank,
                    'nomor_rekening' => $first?->asisten?->nomor_rekening,
                    'unpaid_hours' => $unpaidHours,
                    'paid_hours' => $paidHours,
                    'unpaid_honor' => $unpaidHonor,
                    'paid_honor' => $paidHonor,
                    'unpaid_entries' => $unpaid->map(fn (Timesheet $t): array => [
                        'id' => $t->id,
                        'tanggal' => $t->tanggal?->translatedFormat('d M Y') ?? '-',
                        'aktivitas' => $t->aktivitas ?: 'Asistensi Praktikum',
                        'jam' => (float) $t->jumlah_jam,
                        'tarif' => (int) ($t->tarif_honor ?? $tarif),
                        'honor' => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $tarif)),
                    ])->all(),
                ];
            })
            ->values();

        $payments = PembayaranHonor::query()
            ->with('asisten')
            ->where('lowongan_id', $lowongan->id)
            ->latest('tanggal_bayar')
            ->latest('id')
            ->get();

        return view('dosen.kelola-kerja.show', compact(
            'lowongan',
            'tab',
            'statusFilter',
            'q',
            'stats',
            'entries',
            'assistants',
            'payments'
        ));
    }

    public function approvePending(Pengumuman $lowongan): RedirectResponse
    {
        $this->ensureOwnedCourse($lowongan);
        $tarif = $this->service->effectiveHourlyRate($lowongan);
        $updated = 0;

        DB::transaction(function () use ($lowongan, $tarif, &$updated): void {
            $pendingEntries = $this->service->courseTimesheetQuery($lowongan)
                ->where('status_approval', 'pending')
                ->lockForUpdate()
                ->get();

            foreach ($pendingEntries as $entry) {
                $entry->update([
                    'lowongan_id' => $entry->lowongan_id ?? $lowongan->id,
                    'semester' => $entry->semester ?? $lowongan->semester,
                    'tarif_honor' => $entry->tarif_honor ?? $tarif,
                    'status_approval' => 'approved',
                    'catatan_revisi' => null,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
                $updated++;
            }
        });

        return back()->with('success', "{$updated} timesheet menunggu pada {$lowongan->mata_kuliah} berhasil disetujui.");
    }

    public function storePembayaran(Request $request, Pengumuman $lowongan): RedirectResponse
    {
        $this->ensureOwnedCourse($lowongan);
        $validated = $request->validate([
            'asisten_id' => ['required', 'integer'],
            'timesheet_ids' => ['required', 'array', 'min:1'],
            'timesheet_ids.*' => ['required', 'integer'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'periode' => ['required', 'string', 'max:80'],
            'kode_referensi' => ['nullable', 'string', 'max:80'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'bukti_pembayaran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $selectedIds = array_values(array_unique(array_map('intval', $validated['timesheet_ids'])));
        $courseRate = $this->service->effectiveHourlyRate($lowongan);
        $storedPath = null;

        try {
            $storedPath = $request->file('bukti_pembayaran')->storeAs(
                'pembayaran/'.now()->format('Y/m'),
                'bukti-'.Str::slug($lowongan->kode ?: 'mk').'-'.$validated['asisten_id'].'-'.Str::uuid().'.'.$request->file('bukti_pembayaran')->getClientOriginalExtension(),
                'local'
            );

            if (! is_string($storedPath) || $storedPath === '') {
                throw new RuntimeException('Gagal menyimpan berkas bukti pembayaran.');
            }

            DB::transaction(function () use ($lowongan, $validated, $selectedIds, $courseRate, $storedPath): void {
                $entries = $this->service->courseTimesheetQuery($lowongan)
                    ->where('asisten_id', (int) $validated['asisten_id'])
                    ->whereIn('id', $selectedIds)
                    ->lockForUpdate()
                    ->get();

                if ($entries->count() !== count($selectedIds)) {
                    throw ValidationException::withMessages([
                        'timesheet_ids' => 'Sebagian timesheet yang dipilih tidak sesuai dengan asisten atau mata kuliah ini.',
                    ]);
                }

                foreach ($entries as $entry) {
                    if ($entry->status_approval !== 'approved') {
                        throw ValidationException::withMessages([
                            'timesheet_ids' => 'Hanya timesheet yang sudah disetujui yang dapat dibayarkan.',
                        ]);
                    }
                    if ($entry->status_pembayaran === 'sudah_dibayar' || $entry->pembayaran_honor_id !== null) {
                        throw ValidationException::withMessages([
                            'timesheet_ids' => 'Salah satu timesheet yang dipilih sudah pernah dibayarkan sebelumnya.',
                        ]);
                    }
                }

                $totalJam = (float) $entries->sum('jumlah_jam');
                $totalHonor = (int) $entries->sum(
                    fn (Timesheet $t): int => (int) round((float) $t->jumlah_jam * (int) ($t->tarif_honor ?? $courseRate))
                );

                $pembayaran = PembayaranHonor::query()->create([
                    'lowongan_id' => $lowongan->id,
                    'asisten_id' => (int) $validated['asisten_id'],
                    'uploaded_by' => auth()->id(),
                    'kode_referensi' => $validated['kode_referensi'] ?? null,
                    'periode' => $validated['periode'],
                    'total_jam' => $totalJam,
                    'total_honor' => $totalHonor,
                    'tanggal_bayar' => $validated['tanggal_bayar'],
                    'transkrip_path' => $storedPath,
                    'catatan' => $validated['catatan'] ?? null,
                ]);

                foreach ($entries as $entry) {
                    $entry->update([
                        'lowongan_id' => $entry->lowongan_id ?? $lowongan->id,
                        'tarif_honor' => $entry->tarif_honor ?? $courseRate,
                        'status_pembayaran' => 'sudah_dibayar',
                        'pembayaran_honor_id' => $pembayaran->id,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('dosen.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'honor'])
            ->with('success', 'Bukti pembayaran berhasil dikirim. Status timesheet terkait kini Sudah Dibayar.');
    }

    public function showBukti(Request $request, PembayaranHonor $pembayaran): StreamedResponse
    {
        abort_unless(
            $pembayaran->lowongan()->where('dosen_id', auth()->id())->exists(),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );
        abort_if(! $pembayaran->transkrip_path || ! Storage::disk('local')->exists($pembayaran->transkrip_path), 404, 'Berkas bukti pembayaran tidak ditemukan.');

        $filename = basename($pembayaran->transkrip_path);

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($pembayaran->transkrip_path, $filename);
        }

        return Storage::disk('local')->response($pembayaran->transkrip_path, $filename);
    }

    private function ensureOwnedCourse(Pengumuman $lowongan): void
    {
        abort_unless((int) $lowongan->dosen_id === (int) auth()->id(), 404, 'Lowongan tidak ditemukan.');
    }
}
