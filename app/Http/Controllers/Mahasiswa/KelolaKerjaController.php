<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\PembayaranHonor;
use App\Models\Pengumuman;
use App\Models\Timesheet;
use App\Services\KelolaKerjaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaKerjaController extends Controller
{
    public function __construct(private readonly KelolaKerjaService $service) {}

    public function index(Request $request): View
    {
        $userId = (int) auth()->id();
        $q = trim((string) $request->query('q', ''));
        $registrations = $this->service->approvedRegistrationsForCurrentUser();

        $courses = $registrations
            ->map(fn ($reg): ?Pengumuman => $reg->lowongan)
            ->filter()
            ->unique('id')
            ->when($q !== '', fn ($collection) => $collection->filter(function (Pengumuman $course) use ($q): bool {
                $needle = mb_strtolower($q);

                return str_contains(mb_strtolower((string) $course->mata_kuliah), $needle)
                    || str_contains(mb_strtolower((string) $course->kode), $needle)
                    || str_contains(mb_strtolower((string) $course->kelas), $needle)
                    || str_contains(mb_strtolower((string) $course->semester), $needle);
            }))
            ->sortBy('mata_kuliah')
            ->values()
            ->map(function (Pengumuman $course) use ($userId): array {
                return [
                    'model' => $course,
                    'stats' => $this->service->courseStats($course, $userId),
                ];
            });

        $quota = $this->service->quotaSummary($userId, now());
        $totalUnpaidHonor = $courses->sum(fn (array $item): int => (int) $item['stats']['unpaid_honor']);
        $totalPaidHonor = $courses->sum(fn (array $item): int => (int) $item['stats']['paid_honor']);

        return view('mahasiswa.kelola-kerja.index', compact(
            'courses',
            'quota',
            'totalUnpaidHonor',
            'totalPaidHonor',
            'q'
        ));
    }

    public function show(Request $request, Pengumuman $lowongan): View
    {
        $userId = (int) auth()->id();
        $tab = $request->query('tab') === 'honor' ? 'honor' : 'timesheet';
        $statusFilter = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $registration = $this->service->approvedRegistrationForCourse($lowongan);

        $baseEntriesQuery = $this->service->courseTimesheetQuery($lowongan)
            ->where('asisten_id', $userId);

        $allCourseEntries = (clone $baseEntriesQuery)
            ->with('pembayaranHonor')
            ->latest('tanggal')
            ->latest('id')
            ->get();

        abort_if(! $registration && $allCourseEntries->isEmpty(), 403, 'Anda belum terdaftar sebagai asisten aktif pada mata kuliah ini.');

        $monthOptions = $this->service->monthFilterOptions($baseEntriesQuery);

        $filteredQuery = (clone $baseEntriesQuery)
            ->with('pembayaranHonor')
            ->latest('tanggal')
            ->latest('id');

        $bulanFilter = $this->service->applyMonthFilter($filteredQuery, $request->query('bulan'));

        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $filteredQuery->where('status_approval', $statusFilter);
        }

        if ($q !== '') {
            $filteredQuery->where(function ($sub) use ($q): void {
                $sub->where('aktivitas', 'like', "%{$q}%")
                    ->orWhere('uraian_pekerjaan', 'like', "%{$q}%");
            });
        }

        $entries = $filteredQuery->get();

        $stats = $this->service->courseStats($lowongan, $userId);
        $quota = $this->service->quotaSummary($userId, now());
        $tarif = (int) $stats['tarif'];

        $unpaidEntries = $allCourseEntries
            ->where('status_approval', 'approved')
            ->where('status_pembayaran', '!=', 'sudah_dibayar')
            ->values();

        $unpaidMonthlyBills = $this->service->groupUnpaidMonthlyBills($unpaidEntries, $tarif);

        $payments = PembayaranHonor::query()
            ->where('lowongan_id', $lowongan->id)
            ->where('asisten_id', $userId)
            ->latest('tanggal_bayar')
            ->latest('id')
            ->get();

        $isAsistenKursus = $registration !== null;
        $mahasiswaUser = auth()->user();

        return view('mahasiswa.kelola-kerja.show', compact(
            'lowongan',
            'tab',
            'statusFilter',
            'bulanFilter',
            'monthOptions',
            'q',
            'stats',
            'quota',
            'tarif',
            'entries',
            'unpaidMonthlyBills',
            'payments',
            'isAsistenKursus',
            'mahasiswaUser'
        ));
    }

    public function storeTimesheet(Request $request, Pengumuman $lowongan): RedirectResponse
    {
        $userId = (int) auth()->id();
        $registration = $this->service->approvedRegistrationForCourse($lowongan);

        if (! $registration) {
            return back()->withErrors([
                'aktivitas' => 'Pengisian timesheet hanya tersedia untuk mahasiswa yang sudah diterima sebagai asisten pada mata kuliah ini.',
            ]);
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'aktivitas' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:1000'],
        ]);

        $hours = $this->service->calculateHoursFromTimeRange($validated['jam_mulai'], $validated['jam_selesai']);

        if ($hours < 0.5 || abs(($hours * 2) - round($hours * 2)) > 0.001) {
            return back()
                ->withInput()
                ->withErrors(['jam_selesai' => 'Durasi kerja minimal 0,5 jam dan harus berkelipatan 30 menit (0,5 jam).']);
        }

        $quotaError = $this->service->validateSubmission(
            $userId,
            Carbon::parse($validated['tanggal']),
            $hours,
            $validated['jam_mulai'],
            $validated['jam_selesai']
        );

        if ($quotaError !== null) {
            return back()
                ->withInput()
                ->withErrors(['jam_selesai' => $quotaError]);
        }

        Timesheet::query()->create([
            'asisten_id' => $userId,
            'lowongan_id' => $lowongan->id,
            'pendaftaran_id' => $registration->id,
            'tanggal' => $validated['tanggal'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'jumlah_jam' => $hours,
            'tarif_honor' => $this->service->effectiveHourlyRate($lowongan),
            'mata_kuliah' => $this->service->courseLabel($lowongan),
            'semester' => $lowongan->semester,
            'aktivitas' => $validated['aktivitas'],
            'uraian_pekerjaan' => $validated['deskripsi'],
            'status_approval' => 'pending',
            'status_pembayaran' => 'belum_dibayar',
        ]);

        return redirect()
            ->route('mahasiswa.kelola-kerja.show', ['lowongan' => $lowongan->id, 'tab' => 'timesheet'])
            ->with('success', 'Timesheet berhasil diajukan dan menunggu persetujuan dosen.');
    }

    public function showBukti(Request $request, PembayaranHonor $pembayaran): StreamedResponse
    {
        $userId = (int) auth()->id();
        abort_unless((int) $pembayaran->asisten_id === (int) $userId, 403, 'Anda tidak berhak mengakses bukti pembayaran ini.');
        abort_if(! $pembayaran->transkrip_path || ! Storage::disk('local')->exists($pembayaran->transkrip_path), 404, 'Berkas bukti pembayaran tidak ditemukan.');

        $filename = basename($pembayaran->transkrip_path);

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($pembayaran->transkrip_path, $filename);
        }

        return Storage::disk('local')->response($pembayaran->transkrip_path, $filename);
    }
}
