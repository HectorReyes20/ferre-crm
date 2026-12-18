@php
    $resolvedEmail = old('email', request('email'));
    $isEmailReadonly = filled($resolvedEmail);
@endphp

<x-layouts::auth.ferre-split :title="__('Restablecer contraseña')" brand-subtitle="Gestión inteligente para tu ferretería">
    <div class="flex flex-col gap-5 sm:gap-6">
        <div class="text-center">
            <h1 class="text-xl font-bold tracking-tight text-[#F5F5F5]">
                Restablecer contraseña
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-[#9299A3]">
                Crea una nueva contraseña segura para volver a acceder a tu cuenta
            </p>
        </div>

        <!-- Estado de sesión -->
        @if (session('status'))
            <div role="status" class="flex items-start gap-2.5 rounded-xl border border-[#75CEC5]/30 bg-[#75CEC5]/10 px-4 py-3 text-xs leading-relaxed font-medium text-[#75CEC5]">
                <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <path d="m9 12 2 2 4-4" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('password.update') }}"
            class="flex flex-col gap-4"
            x-data="{ submitting: false }"
            @submit="submitting = true"
        >
            @csrf

            <!-- Token de recuperación -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            @error('token')
                <div role="alert" class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-300">
                    {{ $message }}
                </div>
            @enderror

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
                        value="{{ $resolvedEmail }}"
                        required
                        autocomplete="email"
                        placeholder="correo@ferreteria.pe"
                        @readonly($isEmailReadonly)
                        class="block h-11 w-full rounded-xl border border-white/10 ps-10 pe-3.5 text-sm transition-colors duration-150 focus:border-[#75CEC5] focus:outline-none focus:ring-2 focus:ring-[#75CEC5]/30 {{ $isEmailReadonly ? 'cursor-not-allowed bg-[#0D1015]/60 text-[#9299A3]' : 'bg-[#0D1015] text-[#F5F5F5] placeholder-[#9299A3]/60 hover:border-white/20' }}"
                    />
                </div>
                @error('email')
                    <p class="text-xs font-medium text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nueva contraseña -->
            <div class="space-y-1.5" x-data="{ showPassword: false }">
                <label for="password" class="block text-xs font-semibold tracking-wide text-[#D1D5DB]">
                    Nueva contraseña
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
                        autofocus
                        autocomplete="new-password"
                        placeholder="Mínimo 12 caracteres"
                        aria-describedby="reset-password-requirements"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        class="block h-11 w-full rounded-xl border border-white/10 bg-[#0D1015] ps-10 pe-11 text-sm text-[#F5F5F5] placeholder-[#9299A3]/60 transition-colors duration-150 hover:border-white/20 focus:border-[#75CEC5] focus:outline-none focus:ring-2 focus:ring-[#75CEC5]/30"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Ocultar nueva contraseña' : 'Mostrar nueva contraseña'"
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
                <p id="reset-password-requirements" class="text-[11px] leading-relaxed text-[#9299A3]">
                    Usa al menos 12 caracteres con mayúsculas, minúsculas, números, símbolos y una contraseña no comprometida.
                </p>
                @error('password')
                    <p class="text-xs font-medium text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Confirmar contraseña -->
            <div class="space-y-1.5" x-data="{ showConfirm: false }">
                <label for="password_confirmation" class="block text-xs font-semibold tracking-wide text-[#D1D5DB]">
                    Confirmar contraseña
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-[#9299A3]">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3l7 3v5c0 4.97-3.05 9.28-7 10-3.95-.72-7-5.03-7-10V6l7-3z" />
                            <path d="M9.5 12.25L11.25 14l3.5-3.75" />
                        </svg>
                    </div>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="showConfirm ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Repite tu nueva contraseña"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        class="block h-11 w-full rounded-xl border border-white/10 bg-[#0D1015] ps-10 pe-11 text-sm text-[#F5F5F5] placeholder-[#9299A3]/60 transition-colors duration-150 hover:border-white/20 focus:border-[#75CEC5] focus:outline-none focus:ring-2 focus:ring-[#75CEC5]/30"
                    />
                    <button
                        type="button"
                        @click="showConfirm = !showConfirm"
                        :aria-label="showConfirm ? 'Ocultar confirmación de contraseña' : 'Mostrar confirmación de contraseña'"
                        class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-xl text-[#9299A3] transition-colors duration-150 hover:text-[#F5F5F5] focus:outline-none focus-visible:text-[#75CEC5]"
                    >
                        <svg x-show="!showConfirm" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg x-show="showConfirm" x-cloak class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" y1="2" x2="22" y2="22" />
                        </svg>
                    </button>
                </div>
                @error('password_confirmation')
                    <p class="text-xs font-medium text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Botón principal con estado de carga -->
            <button
                type="submit"
                data-test="reset-password-button"
                :disabled="submitting"
                class="group mt-1 inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#75CEC5] px-4 text-sm font-semibold text-[#0D1015] shadow-[0_8px_20px_rgba(117,206,197,0.18)] transition-[transform,background-color,box-shadow,opacity] duration-150 ease-out hover:bg-[#89D8D0] hover:shadow-[0_10px_24px_rgba(117,206,197,0.28)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#75CEC5] focus-visible:ring-offset-2 focus-visible:ring-offset-[#171B23] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-70"
            >
                <svg x-show="submitting" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V1C5.925 1 1 5.925 1 12h3z"></path>
                </svg>
                <span x-text="submitting ? 'Restableciendo...' : 'Restablecer contraseña'">Restablecer contraseña</span>
                <svg x-show="!submitting" class="size-4 transition-transform duration-150 ease-out group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </button>
        </form>

        <div class="border-t border-white/[0.08] pt-5 text-center">
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="group inline-flex min-h-9 items-center justify-center gap-1.5 text-xs font-semibold text-[#75CEC5] transition-colors duration-150 hover:text-[#98DDD6] hover:underline focus:outline-none focus-visible:underline"
            >
                <svg class="size-3.5 transition-transform duration-150 ease-out group-hover:-translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                <span>Volver al inicio de sesión</span>
            </a>
        </div>
    </div>
</x-layouts::auth.ferre-split>
