<x-layouts::auth.ferre-split :title="__('Iniciar sesión')" brand-subtitle="Gestión inteligente para tu ferretería">
    <div class="flex flex-col gap-5 sm:gap-6">
        <div class="text-center">
            <h1 class="text-xl font-bold tracking-tight text-[#F5F5F5]">
                Bienvenido de nuevo
            </h1>
            <p class="mt-1.5 text-sm text-[#9299A3]">
                Ingresa tus credenciales para acceder a tu cuenta
            </p>
        </div>

        <!-- Estado de sesión -->
        @if (session('status'))
            <div class="rounded-xl border border-[#75CEC5]/30 bg-[#75CEC5]/10 px-4 py-3 text-center text-xs font-medium text-[#75CEC5]">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4 sm:gap-5">
            @csrf

            <!-- Correo electrónico -->
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-semibold tracking-wide text-[#D1D5DB]">
                    Correo electrónico
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-[#9299A3]">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                    </div>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="correo@ferreteria.pe"
                        class="block h-11 w-full rounded-xl border border-white/10 bg-[#0D1015] ps-10 pe-3.5 text-sm text-[#F5F5F5] placeholder-[#9299A3]/60 transition-colors duration-150 hover:border-white/20 focus:border-[#75CEC5] focus:outline-none focus:ring-2 focus:ring-[#75CEC5]/30"
                    />
                </div>
                @error('email')
                    <p class="text-xs font-medium text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Contraseña con botón de mostrar/ocultar -->
            <div class="space-y-1.5" x-data="{ showPassword: false }">
                <label for="password" class="block text-xs font-semibold tracking-wide text-[#D1D5DB]">
                    Contraseña
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-[#9299A3]">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                    </div>
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder="Ingresa tu contraseña"
                        class="block h-11 w-full rounded-xl border border-white/10 bg-[#0D1015] ps-10 pe-11 text-sm text-[#F5F5F5] placeholder-[#9299A3]/60 transition-colors duration-150 hover:border-white/20 focus:border-[#75CEC5] focus:outline-none focus:ring-2 focus:ring-[#75CEC5]/30"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                        class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-xl text-[#9299A3] transition-colors duration-150 hover:text-[#F5F5F5] focus:outline-none focus-visible:text-[#75CEC5]"
                    >
                        <svg x-show="!showPassword" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" y1="2" x2="22" y2="22" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="text-xs font-medium text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Recordarme y Olvidé mi contraseña -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-xs">
                <label for="remember" class="group inline-flex min-h-8 cursor-pointer items-center gap-2.5 text-[#D1D5DB] select-none">
                    <span class="relative flex size-4 items-center justify-center">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            value="1"
                            @checked(old('remember'))
                            class="peer size-4 cursor-pointer appearance-none rounded border border-white/20 bg-[#0D1015] transition-colors duration-150 checked:border-[#75CEC5] checked:bg-[#75CEC5] hover:border-white/35 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#75CEC5]/50 focus-visible:ring-offset-1 focus-visible:ring-offset-[#171B23]"
                        />
                        <svg class="pointer-events-none absolute size-3 text-[#0D1015] opacity-0 transition-opacity duration-150 peer-checked:opacity-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                    </span>
                    <span class="transition-colors duration-150 group-hover:text-[#F5F5F5]">Recordarme</span>
                </label>

                @if (Route::has('password.request'))
                    <a
                        href="{{ route('password.request') }}"
                        wire:navigate
                        class="inline-flex min-h-8 items-center font-medium text-[#75CEC5] transition-colors duration-150 hover:text-[#98DDD6] hover:underline focus:outline-none focus-visible:underline"
                    >
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif
            </div>

            <!-- Botón principal -->
            <button
                type="submit"
                data-test="login-button"
                class="group mt-1 inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#75CEC5] px-4 text-sm font-semibold text-[#0D1015] shadow-[0_8px_20px_rgba(117,206,197,0.18)] transition-[transform,background-color,box-shadow] duration-150 ease-out hover:bg-[#89D8D0] hover:shadow-[0_10px_24px_rgba(117,206,197,0.28)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#75CEC5] focus-visible:ring-offset-2 focus-visible:ring-offset-[#171B23] active:scale-[0.98]"
            >
                <span>Iniciar sesión</span>
                <svg class="size-4 transition-transform duration-150 ease-out group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </button>
        </form>

        @if (Route::has('register'))
            <div class="border-t border-white/[0.08] pt-5 text-center text-xs text-[#9299A3]">
                <span>¿No tienes una cuenta?</span>
                <a
                    href="{{ route('register') }}"
                    wire:navigate
                    class="ms-1 font-semibold text-[#75CEC5] transition-colors duration-150 hover:text-[#98DDD6] hover:underline"
                >
                    Crear cuenta
                </a>
            </div>
        @endif
    </div>
</x-layouts::auth.ferre-split>
