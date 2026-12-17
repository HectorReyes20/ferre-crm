<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body style="color-scheme: dark;" class="min-h-dvh max-w-full overflow-x-hidden bg-[#0D1015] text-[#F5F5F5] antialiased selection:bg-[#75CEC5]/25 selection:text-[#F5F5F5]">
        <div class="flex min-h-dvh flex-col items-center justify-center gap-6 px-4 py-8 sm:px-6 md:p-10">
            <div class="flex w-full max-w-[420px] flex-col items-center gap-6">
                <a href="{{ route('home') }}" wire:navigate class="group flex flex-col items-center text-center focus:outline-none">
                    <div class="mb-3 flex size-13 items-center justify-center rounded-2xl border border-[#75CEC5]/25 bg-[#171B23] text-[#75CEC5] shadow-[0_8px_24px_rgba(0,0,0,0.45)] transition-transform duration-200 ease-out group-hover:scale-[1.03]">
                        <x-ferre-logo-cube class="size-8" />
                    </div>
                    <span class="text-lg font-bold tracking-[0.16em] text-[#F5F5F5]">FERRE-CRM</span>
                    <span class="mt-1 text-xs font-medium tracking-wide text-[#75CEC5]">Gestión inteligente para tu ferretería</span>
                </a>

                <div class="w-full rounded-2xl border border-white/[0.08] bg-[#171B23] p-6 shadow-[0_24px_60px_rgba(0,0,0,0.5)] sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
