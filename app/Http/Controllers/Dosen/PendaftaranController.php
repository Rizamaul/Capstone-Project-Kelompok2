<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $lowongans = Pengumuman::query()
            ->where('dosen_id', auth()->id())
            ->when($q !== '', function (Builder $query) use ($q): void {
                $query->where(function (Builder $subQuery) use ($q): void {
                    $subQuery->where('mata_kuliah', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%")
                        ->orWhereHas('pendaftarans', function (Builder $applicantQuery) use ($q): void {
                            $applicantQuery->where(function (Builder $detailsQuery) use ($q): void {
                                $detailsQuery->where('nama', 'like', "%{$q}%")
                                    ->orWhere('nim', 'like', "%{$q}%")
                                    ->orWhere('motivasi', 'like', "%{$q}%")
                                    ->orWhereHas('mahasiswa', fn (Builder $userQuery) => $userQuery
                                        ->where('name', 'like', "%{$q}%")
                                        ->orWhere('email', 'like', "%{$q}%"));
                            });
                        });
                });
            })
            ->withCount('pendaftarans')
            ->with([
                'pendaftarans' => function (HasMany $query): void {
                    $query->select([
                        'id',
                        'lowongan_id',
                        'user_id',
                        'nama',
                        'nim',
                        'status',
                    ])
                        ->with('mahasiswa:id,name,email')
                        ->latest();
                },
            ])
            ->latest('id')
            ->get();

        return view('dosen.pendaftar.index', compact('lowongans'));
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $pendaftaran = $this->ownedPendaftaran($pendaftaran->id);
        $pendaftaran->load(['lowongan', 'mahasiswa']);

        $kuotaTotal = (int) ($pendaftaran->lowongan?->kuota ?? 0);
        $kuotaTerisi = $pendaftaran->lowongan
            ? $pendaftaran->lowongan->pendaftarans()
                ->where('status_seleksi', 'disetujui')
                ->where('is_published', true)
                ->count()
            : 0;
        $sisaSlot = max(0, $kuotaTotal - $kuotaTerisi);
        $kandidatLolosMenunggu = $pendaftaran->lowongan
            ? $pendaftaran->lowongan->pendaftarans()
                ->where('hasil_wawancara', 'lulus')
                ->where('status', 'menunggu')
                ->count()
            : 0;

        return view('dosen.pendaftaran.show', compact(
            'pendaftaran',
            'kuotaTotal',
            'kuotaTerisi',
            'sisaSlot',
            'kandidatLolosMenunggu'
        ));
    }

    public function showBerkas(Request $request, Pendaftaran $pendaftaran, string $jenis): StreamedResponse
    {
        $this->ownedPendaftaran($pendaftaran->id);
        $filePath = $jenis === 'cv' ? $pendaftaran->cv_path : $pendaftaran->transkrip_path;

        abort_if(! $filePath || ! Storage::disk('public')->exists($filePath), 404, 'Berkas PDF tidak ditemukan.');

        $headers = ['Content-Type' => 'application/pdf'];
        $filename = basename($filePath);

        if ($request->boolean('download')) {
            return Storage::disk('public')->download($filePath, $filename, $headers);
        }

        return Storage::disk('public')->response($filePath, $filename, $headers);
    }

    public function verifikasiBerkas(Request $request, Pendaftaran $pendaftaran): JsonResponse|RedirectResponse
    {
        $this->ownedPendaftaran($pendaftaran->id);
        $validated = $request->validate([
            'status' => ['required', 'in:diverifikasi,ditolak'],
            'alasan' => ['nullable', 'required_if:status,ditolak', 'string', 'max:1000'],
        ]);

        $message = $validated['status'] === 'ditolak'
            ? 'Berkas dan seluruh pendaftaran ditolak.'
            : 'Status berkas pendaftaran berhasil diverifikasi.';

        $pendaftaran = DB::transaction(function () use ($pendaftaran, $validated): Pendaftaran {
            $currentPendaftaran = $this->ownedPendaftaran($pendaftaran->id, lock: true);

            $this->ensureApplicationIsOpen($currentPendaftaran);

            if ($validated['status'] === 'ditolak') {
                $reason = $validated['alasan'];
                $currentPendaftaran->update([
                    'status_berkas' => 'ditolak',
                    'berkas_diverifikasi' => false,
                    'catatan_berkas' => $reason,
                    'waktu_verifikasi_berkas' => now(),
                    'status' => 'ditolak',
                    'status_seleksi' => 'ditolak',
                    'catatan_dosen' => $reason,
                    'is_published' => true,
                ]);
            } else {
                $currentPendaftaran->update([
                    'status_berkas' => 'diverifikasi',
                    'berkas_diverifikasi' => true,
                    'catatan_berkas' => null,
                    'waktu_verifikasi_berkas' => now(),
                ]);
            }

            return $currentPendaftaran->refresh();
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status_berkas' => $pendaftaran->status_berkas,
                'status' => $pendaftaran->status,
                'is_published' => $pendaftaran->is_published,
                'message' => $message,
                'waktu' => $pendaftaran->waktu_verifikasi_berkas?->translatedFormat('d M Y, H:i'),
            ]);
        }

        return back()->with('success', $message);
    }

    public function aturWawancara(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $this->ownedPendaftaran($pendaftaran->id);
        $validated = $request->validate([
            'metode_wawancara' => ['required', Rule::in(['langsung', 'online'])],
            'waktu_wawancara' => ['required', 'date', 'after:now'],
            'lokasi_wawancara' => [
                'required',
                'string',
                'max:500',
                Rule::when($request->input('metode_wawancara') === 'online', ['url']),
            ],
            'catatan_wawancara' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        DB::transaction(function () use ($pendaftaran, $validated): void {
            $currentPendaftaran = $this->ownedPendaftaran($pendaftaran->id, lock: true);

            $this->ensureApplicationIsOpen($currentPendaftaran);

            abort_unless(
                $currentPendaftaran->status_berkas === 'diverifikasi' || $currentPendaftaran->berkas_diverifikasi,
                409,
                'Verifikasi berkas harus selesai sebelum wawancara dijadwalkan.'
            );
            abort_if(
                $currentPendaftaran->hasil_wawancara !== null,
                409,
                'Hasil wawancara sudah ditetapkan.'
            );

            $waktuWawancara = Carbon::parse($validated['waktu_wawancara']);
            $currentPendaftaran->update([
                'jadwal_wawancara' => $waktuWawancara->translatedFormat('l, d M Y, H:i'),
                'metode_wawancara' => $validated['metode_wawancara'],
                'waktu_wawancara' => $waktuWawancara,
                'lokasi_wawancara' => $validated['lokasi_wawancara'],
                'catatan_wawancara' => $validated['catatan_wawancara'],
            ]);
        });

        return back()->with('success', 'Jadwal wawancara berhasil disimpan. Pendaftaran tetap menunggu hasil wawancara.');
    }

    public function simpanHasilWawancara(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $this->ownedPendaftaran($pendaftaran->id);
        $validated = $request->validate([
            'hasil_wawancara' => ['required', Rule::in(['lulus', 'gagal'])],
            'catatan_hasil_wawancara' => ['nullable', 'required_if:hasil_wawancara,gagal', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($pendaftaran, $validated): void {
            $currentPendaftaran = $this->ownedPendaftaran($pendaftaran->id, lock: true);

            $this->ensureApplicationIsOpen($currentPendaftaran);
            abort_unless(
                $currentPendaftaran->status_berkas === 'diverifikasi' || $currentPendaftaran->berkas_diverifikasi,
                409,
                'Verifikasi berkas harus selesai sebelum hasil wawancara disimpan.'
            );
            abort_if($currentPendaftaran->jadwal_wawancara === null, 409, 'Jadwalkan wawancara sebelum menetapkan hasil.');
            abort_if($currentPendaftaran->hasil_wawancara !== null, 409, 'Hasil wawancara sudah ditetapkan.');

            $isPassed = $validated['hasil_wawancara'] === 'lulus';

            $currentPendaftaran->update([
                'hasil_wawancara' => $validated['hasil_wawancara'],
                'catatan_hasil_wawancara' => $validated['catatan_hasil_wawancara'] ?? null,
                'status' => $isPassed ? 'menunggu' : 'ditolak',
                'status_seleksi' => $isPassed ? 'menunggu' : 'ditolak',
                'catatan_dosen' => $isPassed ? null : $validated['catatan_hasil_wawancara'],
                'is_published' => ! $isPassed,
            ]);
        });

        return back()->with(
            'success',
            $validated['hasil_wawancara'] === 'lulus'
                ? 'Pelamar dinyatakan lolos wawancara dan masuk daftar kandidat pemilihan Asprak sesuai slot yang tersedia.'
                : 'Pelamar dinyatakan tidak lolos wawancara dan alasan penolakan telah dikirim.'
        );
    }

    public function simpanKeputusanAkhir(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $this->ownedPendaftaran($pendaftaran->id);
        $validated = $request->validate([
            'status_seleksi' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan_dosen' => ['nullable', 'required_if:status_seleksi,ditolak', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($pendaftaran, $validated): void {
            $currentPendaftaran = $this->ownedPendaftaran($pendaftaran->id, lock: true);

            $this->ensureApplicationIsOpen($currentPendaftaran);
            abort_unless($currentPendaftaran->hasil_wawancara === 'lulus', 409, 'Wawancara harus dinyatakan lulus sebelum keputusan akhir.');

            if ($validated['status_seleksi'] === 'disetujui') {
                $lowongan = Pengumuman::query()
                    ->lockForUpdate()
                    ->findOrFail($currentPendaftaran->lowongan_id);
                $terisi = $lowongan->pendaftarans()
                    ->where('status_seleksi', 'disetujui')
                    ->where('is_published', true)
                    ->count();

                abort_if($terisi >= $lowongan->kuota, 409, 'Kuota lowongan sudah terpenuhi.');
            }

            $currentPendaftaran->update([
                'status' => $validated['status_seleksi'],
                'status_seleksi' => $validated['status_seleksi'],
                'catatan_dosen' => $validated['catatan_dosen'] ?? null,
                'is_published' => true,
            ]);
        });

        return back()->with('success', 'Keputusan penerimaan Asprak berhasil disimpan dan diumumkan ke mahasiswa.');
    }

    private function ensureApplicationIsOpen(Pendaftaran $pendaftaran): void
    {
        abort_if(
            $pendaftaran->is_published || $pendaftaran->status !== 'menunggu',
            409,
            'Pendaftaran ini sudah ditinjau dan tidak dapat diubah.'
        );
    }

    private function ownedPendaftaran(int $id, bool $lock = false): Pendaftaran
    {
        $query = Pendaftaran::query()
            ->whereHas('lowongan', fn ($lowonganQuery) => $lowonganQuery
                ->where('dosen_id', auth()->id()));

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }
}
