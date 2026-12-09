<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\View\View;

class LowonganController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $q = trim((string) $request->query('q', ''));

        $lowongans = Pengumuman::query()
            ->where('dosen_id', auth()->id())
            ->withCount([
                'pendaftarans',
                'pendaftarans as accepted_count' => fn ($query) => $query
                    ->where('status_seleksi', 'disetujui')
                    ->where('is_published', true),
            ])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($subQuery) use ($q): void {
                    $subQuery->where('mata_kuliah', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%")
                        ->orWhere('kelas', 'like', "%{$q}%")
                        ->orWhere('semester', 'like', "%{$q}%")
                        ->orWhere('deskripsi', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->get()
            ->map(fn (Pengumuman $lowongan): array => $this->present($lowongan))
            ->all();

        if ($request->expectsJson()) {
            return response()->json($lowongans);
        }

        return view('dosen.lowongan.index', compact('lowongans'));
    }

    public function create(): View
    {
        return view('dosen.lowongan.create');
    }

    public function show(Request $request, int $id): JsonResponse|View
    {
        $lowongan = $this->ownedLowongan($id)
            ->with('dosen')
            ->withCount([
                'pendaftarans',
                'pendaftarans as accepted_count' => fn ($query) => $query
                    ->where('status_seleksi', 'disetujui')
                    ->where('is_published', true),
            ]);
        $data = $this->present($lowongan);

        if ($request->expectsJson()) {
            return response()->json($data);
        }

        return view('dosen.lowongan.show', ['lowongan' => $data]);
    }

    public function edit(Request $request, int $id): JsonResponse|View
    {
        $lowongan = $this->ownedLowongan($id);
        $data = $this->present($lowongan);

        if ($request->expectsJson()) {
            return response()->json($data);
        }

        return view('dosen.lowongan.edit', ['lowongan' => $data]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $lowongan = Pengumuman::create([
            'dosen_id' => auth()->id(),
            'status_aktif' => true,
        ] + $this->attributes($validated));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lowongan berhasil dibuat.',
                'data' => $this->present($lowongan),
            ], 201);
        }

        return redirect()->route('dosen.lowongan.index')
            ->with('success', 'Lowongan berhasil dibuat.');
    }

    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $lowongan = $this->ownedLowongan($id);
        $validated = $request->validate($this->rules(partial: true));

        $lowongan->update($this->attributes($validated));
        $data = $this->present($lowongan->refresh());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lowongan berhasil diperbarui.',
                'data' => $data,
            ]);
        }

        return redirect()->route('dosen.lowongan.index')
            ->with('success', 'Lowongan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $lowongan = $this->ownedLowongan($id);

        if ($lowongan->pendaftarans()->exists()) {
            abort(409, 'Lowongan yang sudah memiliki pendaftar tidak dapat dihapus.');
        }

        $lowongan->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lowongan berhasil dihapus.',
                'deleted_id' => $id,
            ]);
        }

        return redirect()->route('dosen.lowongan.index')
            ->with('success', 'Lowongan berhasil dihapus.');
    }

    public function toggleStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $lowongan = $this->ownedLowongan($id);
        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['aktif', 'tutup'])],
        ]);

        $lowongan->status_aktif = array_key_exists('status', $validated)
            ? $validated['status'] === 'aktif'
            : ! $lowongan->status_aktif;
        $lowongan->save();
        $data = $this->present($lowongan->refresh());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status pengumuman berhasil diubah.',
                'data' => $data,
            ]);
        }

        return back()->with('success', 'Status pengumuman berhasil diubah.');
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    private function rules(bool $partial = false): array
    {
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'nama' => [...$required, 'string', 'max:255'],
            'kode' => [...$required, 'string', 'max:20'],
            'sks' => [...$required, 'integer', 'min:1', 'max:6'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'semester' => ['nullable', 'string', 'max:60'],
            'kuota' => [...$required, 'integer', 'min:1'],
            'honor' => ['nullable', 'integer', 'min:0'],
            'jadwal' => [...$required, 'string', 'max:100'],
            'tenggat' => [...$required, 'date'],
            'syarat_nilai' => ['nullable', 'string', 'max:10'],
            'syarat_ipk' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'syarat' => [...$required, 'string', 'max:2000'],
            'deskripsi' => [...$required, 'string', 'max:2000'],
            'berkas_diminta' => ['sometimes', 'array'],
            'berkas_diminta.*' => ['string', 'max:100'],
            'berkas_diminta_present' => ['sometimes', 'accepted'],
            'status' => ['sometimes', 'required', Rule::in(['aktif', 'tutup'])],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated): array
    {
        $mapping = [
            'nama' => 'mata_kuliah',
            'kode' => 'kode',
            'sks' => 'sks',
            'kelas' => 'kelas',
            'semester' => 'semester',
            'kuota' => 'kuota',
            'honor' => 'honor',
            'jadwal' => 'jadwal',
            'tenggat' => 'tenggat',
            'syarat_nilai' => 'syarat_nilai',
            'syarat_ipk' => 'syarat_ipk',
            'syarat' => 'syarat',
            'deskripsi' => 'deskripsi',
            'berkas_diminta' => 'berkas_diminta',
        ];

        $attributes = [];

        foreach ($mapping as $input => $column) {
            if (array_key_exists($input, $validated)) {
                $attributes[$column] = $input === 'berkas_diminta'
                    ? json_encode($validated[$input], JSON_THROW_ON_ERROR)
                    : $validated[$input];
            }
        }

        if (array_key_exists('berkas_diminta_present', $validated) && ! array_key_exists('berkas_diminta', $validated)) {
            $attributes['berkas_diminta'] = json_encode([], JSON_THROW_ON_ERROR);
        }

        if (array_key_exists('status', $validated)) {
            $attributes['status_aktif'] = $validated['status'] === 'aktif';
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Pengumuman $lowongan): array
    {
        $terisi = $lowongan->accepted_count ?? $lowongan->pendaftarans()
            ->where('status_seleksi', 'disetujui')
            ->where('is_published', true)
            ->count();

        return [
            'id' => $lowongan->id,
            'nama' => $lowongan->mata_kuliah,
            'dosen' => $lowongan->dosen?->name ?? 'Dosen pengampu',
            'kode' => $lowongan->kode ?? 'MK',
            'sks' => $lowongan->sks,
            'kelas' => $lowongan->kelas,
            'semester' => $lowongan->semester,
            'kuota' => $lowongan->kuota,
            'honor' => $lowongan->honor,
            'terisi' => $terisi,
            'total_pendaftar' => $lowongan->pendaftarans_count ?? $lowongan->pendaftarans()->count(),
            'jadwal' => $lowongan->jadwal ?? 'Belum diatur',
            'tenggat' => $lowongan->tenggat?->format('Y-m-d'),
            'tenggat_label' => $lowongan->tenggat?->translatedFormat('d M Y') ?? '-',
            'tenggat_input' => $lowongan->tenggat?->format('Y-m-d\TH:i'),
            'status' => $lowongan->status_aktif
                && $lowongan->tenggat?->isFuture()
                && $terisi < $lowongan->kuota
                    ? 'aktif'
                    : 'tutup',
            'status_aktif' => $lowongan->status_aktif ? 'aktif' : 'tutup',
            'deskripsi' => $lowongan->deskripsi ?? $lowongan->syarat,
            'syarat' => $lowongan->syarat_nilai ?? $lowongan->syarat,
            'persyaratan' => $lowongan->syarat,
            'syarat_nilai' => $lowongan->syarat_nilai,
            'syarat_ipk' => $lowongan->syarat_ipk,
            'berkas_diminta' => $this->documents($lowongan),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function documents(Pengumuman $lowongan): array
    {
        $documents = json_decode((string) $lowongan->berkas_diminta, true);

        return is_array($documents) ? $documents : ['CV', 'Transkrip nilai'];
    }

    private function ownedLowongan(int $id): Pengumuman
    {
        return Pengumuman::query()
            ->where('dosen_id', auth()->id())
            ->findOrFail($id);
    }
}
