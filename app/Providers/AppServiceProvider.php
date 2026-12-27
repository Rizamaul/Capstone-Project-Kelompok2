<?php

namespace App\Providers;

use App\Models\PembayaranHonor;
use App\Models\Pendaftaran;
use App\Models\Timesheet;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
            $broker = (string) config('auth.defaults.passwords', 'users');
            $expireMinutes = (int) config("auth.passwords.{$broker}.expire", 60);

            return (new MailMessage)
                ->subject('Reset Kata Sandi Akun ASSISTIN')
                ->view('emails.reset-password', [
                    'url' => $url,
                    'userName' => $notifiable->name ?? null,
                    'expireMinutes' => $expireMinutes,
                ]);
        });

        View::composer('layouts.dosen', function ($view): void {
            $dosenNotifications = $this->buildDosenNotifications(8);

            $view->with([
                'dosenNotifications' => $dosenNotifications,
                'dosenNotifSignature' => $this->notificationSignature($dosenNotifications),
            ]);
        });

        View::composer('dosen.notifikasi.index', function ($view): void {
            $notifications = $this->buildDosenNotifications(30);
            $courseOptions = collect($notifications)
                ->pluck('course')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $view->with([
                'notifications' => $notifications,
                'courseOptions' => $courseOptions,
                'dosenNotifSignature' => $this->notificationSignature($this->buildDosenNotifications(8)),
            ]);
        });

        View::composer('layouts.mahasiswa', function ($view): void {
            $notifications = collect();

            $pendaftaranQuery = Pendaftaran::query()
                ->with('lowongan')
                ->where('user_id', auth()->id());

            $pendaftarans = $pendaftaranQuery
                ->latest('updated_at')
                ->take(5)
                ->get();

            foreach ($pendaftarans as $pendaftaran) {
                $matkul = $pendaftaran->lowongan?->mata_kuliah ?? 'Asistensi Praktikum';

                if ($pendaftaran->status === 'disetujui') {
                    $title = 'Pendaftaran Disetujui';
                    $message = "Selamat! Lamaran Anda untuk {$matkul} telah diterima.";
                    $type = 'success';
                } elseif ($pendaftaran->status === 'ditolak' || $pendaftaran->status_berkas === 'ditolak') {
                    $title = $pendaftaran->status_berkas === 'ditolak' ? 'Berkas Pendaftaran Ditolak' : 'Pendaftaran Ditolak';
                    $message = "Lamaran Anda untuk {$matkul} perlu dicek pada detail status.";
                    $type = 'danger';
                } elseif ($pendaftaran->jadwal_wawancara) {
                    $title = 'Jadwal Wawancara Tersedia';
                    $message = "Wawancara {$matkul}: {$pendaftaran->jadwal_wawancara}.";
                    $type = 'info';
                } elseif ($pendaftaran->berkas_diverifikasi || $pendaftaran->status_berkas === 'diverifikasi') {
                    $title = 'Berkas Terverifikasi';
                    $message = "Berkas pendaftaran {$matkul} telah diverifikasi dosen.";
                    $type = 'success';
                } else {
                    $title = 'Pendaftaran Terkirim';
                    $message = "Lamaran {$matkul} sedang menunggu peninjauan dosen.";
                    $type = 'warning';
                }

                $notifications->push([
                    'title' => $title,
                    'message' => $message,
                    'time' => $pendaftaran->updated_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $pendaftaran->updated_at?->timestamp ?? 0,
                    'url' => route('mahasiswa.status.show', $pendaftaran->id),
                    'type' => $type,
                ]);
            }

            $reviewedTimesheets = Timesheet::query()
                ->where('asisten_id', auth()->id())
                ->whereIn('status_approval', ['approved', 'rejected'])
                ->latest('updated_at')
                ->take(5)
                ->get();

            foreach ($reviewedTimesheets as $ts) {
                $jam = number_format((float) $ts->jumlah_jam, 1, '.', '');
                $mk = $ts->mata_kuliah ?? 'Asistensi';
                $isApproved = $ts->status_approval === 'approved';

                $notifications->push([
                    'title' => $isApproved ? 'Timesheet Disetujui' : 'Timesheet Ditolak',
                    'message' => $isApproved
                        ? "Timesheet {$jam} jam ({$mk}) telah disetujui dosen."
                        : "Timesheet {$jam} jam ({$mk}) ditolak. Cek catatan revisi.",
                    'time' => $ts->updated_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $ts->updated_at?->timestamp ?? 0,
                    'url' => route('mahasiswa.timesheet.show', $ts->id),
                    'type' => $isApproved ? 'success' : 'danger',
                ]);
            }

            $paidHonors = PembayaranHonor::query()
                ->with('lowongan')
                ->where('asisten_id', auth()->id())
                ->latest('tanggal_bayar')
                ->latest('id')
                ->take(5)
                ->get();

            foreach ($paidHonors as $pay) {
                $mk = $pay->lowongan?->mata_kuliah ?? 'Asistensi Praktikum';
                $nominal = number_format((int) $pay->total_honor, 0, ',', '.');
                $timestamp = $pay->updated_at?->timestamp ?? $pay->tanggal_bayar?->timestamp ?? 0;

                $notifications->push([
                    'title' => 'Honor Telah Dibayarkan',
                    'message' => "Honor {$mk} ({$pay->periode}) sebesar Rp {$nominal} sudah dibayarkan.",
                    'time' => $pay->updated_at?->diffForHumans() ?? ($pay->tanggal_bayar?->translatedFormat('d M Y') ?? 'Baru saja'),
                    'timestamp' => $timestamp,
                    'url' => route('mahasiswa.kelola-kerja.show', ['lowongan' => $pay->lowongan_id, 'tab' => 'honor']),
                    'type' => 'success',
                ]);
            }

            $mahasiswaNotifications = $notifications
                ->sortByDesc('timestamp')
                ->take(8)
                ->values()
                ->all();

            $view->with([
                'mahasiswaNotifications' => $mahasiswaNotifications,
                'mahasiswaNotifSignature' => $this->notificationSignature($mahasiswaNotifications),
            ]);
        });
    }

    /**
     * Build dynamic notification entries for Portal Dosen header and notifications center.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildDosenNotifications(int $limit = 8): array
    {
        $notifications = collect();

        $pendingApplicants = Pendaftaran::query()
            ->with('lowongan')
            ->whereHas('lowongan', fn ($query) => $query->where('dosen_id', auth()->id()))
            ->where('status', 'menunggu')
            ->latest('updated_at')
            ->take($limit)
            ->get();

        foreach ($pendingApplicants as $pendaftaran) {
            $matkul = $pendaftaran->lowongan?->mata_kuliah ?? 'Lowongan Asisten';

            if (! $pendaftaran->berkas_diverifikasi && $pendaftaran->status_berkas !== 'diverifikasi') {
                $title = 'Pendaftar Baru Menunggu Verifikasi';
                $message = "{$pendaftaran->nama} melamar pada {$matkul}.";
                $type = 'warning';
            } elseif (! $pendaftaran->jadwal_wawancara) {
                $title = 'Berkas Terverifikasi · Atur Wawancara';
                $message = "Berkas {$pendaftaran->nama} ({$matkul}) siap dijadwalkan.";
                $type = 'info';
            } else {
                $title = 'Menunggu Hasil Seleksi';
                $message = "{$pendaftaran->nama} ({$matkul}) telah dijadwalkan wawancara.";
                $type = 'info';
            }

            $notifications->push([
                'id' => 'pendaftaran-'.$pendaftaran->id,
                'category' => 'rekrutmen',
                'course' => $matkul,
                'title' => $title,
                'message' => $message,
                'action_label' => 'Tinjau Pelamar →',
                'time' => $pendaftaran->updated_at?->diffForHumans() ?? 'Baru saja',
                'timestamp' => $pendaftaran->updated_at?->timestamp ?? 0,
                'url' => route('dosen.pendaftar.show', $pendaftaran),
                'type' => $type,
            ]);
        }

        $pendingTimesheets = Timesheet::query()
            ->with('asisten')
            ->whereHas('lowongan', fn ($query) => $query->where('dosen_id', auth()->id()))
            ->where('status_approval', 'pending')
            ->latest('updated_at')
            ->take($limit)
            ->get();

        foreach ($pendingTimesheets as $ts) {
            $asistenName = $ts->asisten?->name ?? 'Asisten Praktikum';
            $jam = number_format((float) $ts->jumlah_jam, 1, '.', '');
            $mk = $ts->mata_kuliah ?? 'Asistensi';

            $notifications->push([
                'id' => 'timesheet-'.$ts->id,
                'category' => 'timesheet',
                'course' => $mk,
                'title' => 'Timesheet Menunggu Review',
                'message' => "{$asistenName} mengajukan {$jam} jam ({$mk}).",
                'action_label' => 'Review Timesheet →',
                'time' => $ts->updated_at?->diffForHumans() ?? 'Baru saja',
                'timestamp' => $ts->updated_at?->timestamp ?? 0,
                'url' => route('dosen.timesheet.show', $ts->id),
                'type' => 'warning',
            ]);
        }

        return $notifications
            ->sortByDesc('timestamp')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Build a deterministic signature so client read state resets only when notifications change.
     *
     * @param  array<int, array<string, mixed>>  $notifications
     */
    private function notificationSignature(array $notifications): string
    {
        if ($notifications === []) {
            return '';
        }

        $fingerprint = array_map(static fn (array $item): array => [
            $item['title'] ?? '',
            $item['message'] ?? '',
            $item['timestamp'] ?? 0,
            $item['url'] ?? '',
        ], $notifications);

        return sha1((string) json_encode($fingerprint));
    }
}
