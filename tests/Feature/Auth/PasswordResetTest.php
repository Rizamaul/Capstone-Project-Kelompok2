<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create(['name' => 'Riza Dosen']);

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertSessionHas('status', 'Tautan reset kata sandi telah dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            $this->assertSame('Reset Kata Sandi Akun ASSISTIN', $mail->subject);
            $rendered = view($mail->view, $mail->viewData)->render();
            $this->assertStringContainsString('Atur Ulang Kata Sandi', $rendered);
            $this->assertStringContainsString('60 menit', $rendered);

            return true;
        });
    }

    public function test_reset_password_rejects_unregistered_email_in_indonesian(): void
    {
        $response = $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tidak-ada@example.com']);

        $response->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'tidak terdaftar',
            session('errors')->first('email')
        );
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email));

            $response->assertStatus(200);
            $response->assertSee('readonly', false);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_local_log_mailer_surfaces_reset_link_in_session(): void
    {
        $user = User::factory()->create();

        app()->detectEnvironment(fn () => 'local');
        config()->set('mail.default', 'log');

        $response = $this->withSession(['_token' => 'csrf-token'])
            ->from('/forgot-password')
            ->post('/forgot-password', [
                '_token' => 'csrf-token',
                'email' => $user->email,
            ]);

        $response->assertRedirect('/forgot-password')
            ->assertSessionHas('local_reset_url');
    }
}
