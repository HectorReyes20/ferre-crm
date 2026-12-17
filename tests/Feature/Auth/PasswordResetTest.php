<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response
            ->assertOk()
            ->assertSee('¿Olvidaste tu contraseña?')
            ->assertSee('Enviar enlace de recuperación');
    }

    public function test_reset_password_link_can_be_requested_for_registered_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post(route('password.email'), ['email' => $user->email]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unregistered_email_returns_neutral_status_without_sending_notification(): void
    {
        Notification::fake();

        $response = $this->post(route('password.email'), [
            'email' => 'no-existe@ferreteria.pe',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->get(route('password.reset', [
                'token' => $notification->token,
                'email' => $user->email,
            ]));

            $response
                ->assertOk()
                ->assertSee('Restablecer contraseña')
                ->assertSee($user->email);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token_and_cannot_be_reused(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'nueva-clave-segura-2026',
                'password_confirmation' => 'nueva-clave-segura-2026',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login', absolute: false));

            $user->refresh();
            $this->assertTrue(Hash::check('nueva-clave-segura-2026', $user->password));

            // Attempting to reuse the exact same token must fail
            $reuseResponse = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'otra-clave-2026',
                'password_confirmation' => 'otra-clave-2026',
            ]);

            $reuseResponse->assertSessionHasErrors('email');

            return true;
        });
    }

    public function test_password_reset_fails_with_invalid_token_or_mismatched_confirmation(): void
    {
        $user = User::factory()->create();

        $invalidTokenResponse = $this->post(route('password.update'), [
            'token' => 'token-invalido-123456',
            'email' => $user->email,
            'password' => 'nueva-clave-segura-2026',
            'password_confirmation' => 'nueva-clave-segura-2026',
        ]);

        $invalidTokenResponse->assertSessionHasErrors('email');

        Notification::fake();
        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mismatchResponse = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'nueva-clave-segura-2026',
                'password_confirmation' => 'no-coincide-2026',
            ]);

            $mismatchResponse->assertSessionHasErrors('password');

            return true;
        });
    }

    public function test_forgot_password_route_returns_200_and_simulates_mail_sending_with_mail_fake(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('¿Olvidaste tu contraseña?');

        $response = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }

    public function test_reset_password_route_returns_200_with_valid_broker_token(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $response = $this->get("/reset-password/{$token}?email=".urlencode($user->email));

        $response
            ->assertOk()
            ->assertSee('Restablecer contraseña')
            ->assertSee($user->email);
    }
}
