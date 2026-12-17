<x-layouts::auth.ferre-split :title="__('Recuperar contraseña')" brand-subtitle="Gestión inteligente para tu ferretería">
    <div class="flex flex-col gap-5 sm:gap-6">
        <div class="text-center">
            <h1 class="text-xl font-bold tracking-tight text-[#F5F5F5]">
                ¿Olvidaste tu contraseña?
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-[#9299A3]">
                Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña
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
            action="{{ route('password.email') }}"
            class="flex flex-col gap-5"
            x-data="{ submitting: false }"
            @submit="submitting = true"
        >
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

            <!-- Botón principal con estado de carga -->
            <button
                type="submit"
                data-test="email-password-reset-link-button"
                :disabled="submitting"
                class="group inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#75CEC5] px-4 text-sm font-semibold text-[#0D1015] shadow-[0_8px_20px_rgba(117,206,197,0.18)] transition-[transform,background-color,box-shadow,opacity] duration-150 ease-out hover:bg-[#89D8D0] hover:shadow-[0_10px_24px_rgba(117,206,197,0.28)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#75CEC5] focus-visible:ring-offset-2 focus-visible:ring-offset-[#171B23] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-70"
            >
                <svg x-show="submitting" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V1C5.925 1 1 5.925 1 12h3z"></path>
                </svg>
                <span x-text="submitting ? 'Enviando enlace...' : 'Enviar enlace de recuperación'">Enviar enlace de recuperación</span>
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
