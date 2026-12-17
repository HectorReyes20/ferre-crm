<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordResetResponses();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }

    /**
     * Configure neutral responses for password reset link requests to prevent user enumeration.
     */
    private function configurePasswordResetResponses(): void
    {
        $neutralMessage = 'Si el correo electrónico está registrado en Ferre-CRM, recibirás un enlace para restablecer tu contraseña.';

        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, fn () => new class($neutralMessage) implements SuccessfulPasswordResetLinkRequestResponse
        {
            public function __construct(private readonly string $message) {}

            public function toResponse($request)
            {
                return $request->wantsJson()
                    ? response()->json(['message' => $this->message], 200)
                    : back()->with('status', $this->message);
            }
        });

        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, fn ($app, array $parameters) => new class($parameters['status'] ?? Password::INVALID_USER, $neutralMessage) implements FailedPasswordResetLinkRequestResponse
        {
            public function __construct(
                private readonly string $status,
                private readonly string $neutralMessage,
            ) {}

            public function toResponse($request)
            {
                if ($this->status === Password::INVALID_USER) {
                    return $request->wantsJson()
                        ? response()->json(['message' => $this->neutralMessage], 200)
                        : back()->with('status', $this->neutralMessage);
                }

                if ($request->wantsJson()) {
                    throw ValidationException::withMessages([
                        'email' => [trans($this->status)],
                    ]);
                }

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => trans($this->status)]);
            }
        });
    }
}
