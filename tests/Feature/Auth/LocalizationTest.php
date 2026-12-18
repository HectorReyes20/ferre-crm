<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_displays_spanish_message_instead_of_translation_key(): void
    {
        App::setLocale('es');

        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'Estas credenciales no coinciden con nuestros registros.',
        ]);

        $this->assertNotSame('auth.failed', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_registration_with_short_password_displays_spanish_validation_message(): void
    {
        App::setLocale('es');

        $response = $this->post(route('register.store'), [
            'name' => 'Usuario Demo',
            'email' => 'nuevo@example.com',
            'password' => '1234',
            'password_confirmation' => '1234',
        ]);

        $response->assertSessionHasErrors('password');

        $message = session('errors')->first('password');

        $this->assertSame('El campo contraseña debe tener al menos 8 caracteres.', $message);
        $this->assertNotSame('validation.min.string', $message);
        $this->assertGuest();
    }

    public function test_production_password_policy_messages_are_translated_to_spanish(): void
    {
        App::setLocale('es');

        $validator = Validator::make(
            ['password' => '123456'],
            ['password' => [Password::min(12)->mixedCase()->letters()->numbers()->symbols()]]
        );

        $this->assertTrue($validator->fails());

        $messages = $validator->errors()->get('password');

        $this->assertContains('El campo contraseña debe tener al menos 12 caracteres.', $messages);
        $this->assertContains('El campo contraseña debe contener al menos una letra mayúscula y una minúscula.', $messages);
        $this->assertContains('El campo contraseña debe contener al menos una letra.', $messages);
        $this->assertContains('El campo contraseña debe contener al menos un símbolo.', $messages);

        $numbersValidator = Validator::make(
            ['password' => 'Abcdefghijkl!'],
            ['password' => [Password::min(12)->numbers()]]
        );

        $this->assertContains(
            'El campo contraseña debe contener al menos un número.',
            $numbersValidator->errors()->get('password')
        );

        $this->assertSame(
            'La contraseña ingresada ha aparecido en una filtración de datos. Por favor, elige una contraseña diferente.',
            trans('validation.password.uncompromised', ['attribute' => 'contraseña'])
        );
    }

    public function test_spanish_translations_and_english_fallback_are_configured(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertStringContainsString(
            "'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en')",
            (string) file_get_contents(config_path('app.php'))
        );

        App::setLocale('es');

        $this->assertSame('Este token de restablecimiento de contraseña no es válido.', trans('passwords.token'));
        $this->assertSame('Siguiente &raquo;', trans('pagination.next'));
    }
}
