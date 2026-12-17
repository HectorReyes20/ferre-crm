<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => 'Gestión Inteligente para Ferreterías'])
    </head>
    <body style="color-scheme: dark;" class="min-h-dvh max-w-full overflow-x-hidden bg-[#0D1015] text-[#F5F5F5] antialiased selection:bg-[#75CEC5]/25 selection:text-[#F5F5F5]">
        <div class="mx-auto flex min-h-dvh max-w-6xl flex-col justify-between px-5 py-7 sm:px-6 lg:px-8">
            <header class="flex items-center justify-between border-b border-white/[0.08] pb-5">
                <a href="{{ route('home') }}" class="group inline-flex items-center gap-3">
                    <div class="flex size-10 items-center justify-center rounded-xl border border-[#75CEC5]/25 bg-[#171B23] text-[#75CEC5] shadow-xs transition-transform duration-150 group-hover:scale-[1.03]">
                        <x-ferre-logo-cube class="size-6" />
                    </div>
                    <span class="text-base font-bold tracking-[0.14em] text-[#F5F5F5]">FERRE-CRM</span>
                </a>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-3">
                        @auth
                            <a
                                href="{{ route('dashboard') }}"
                                wire:navigate
                                class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#75CEC5] px-4 text-sm font-semibold text-[#0D1015] transition-colors hover:bg-[#89D8D0]"
                            >
                                <span>Ir al Panel</span>
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="inline-flex h-10 items-center rounded-xl px-4 text-sm font-medium text-[#D1D5DB] transition-colors hover:bg-[#171B23] hover:text-[#F5F5F5]"
                            >
                                Iniciar sesión
                            </a>
                            @if (Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    wire:navigate
                                    class="inline-flex h-10 items-center rounded-xl bg-[#75CEC5] px-4 text-sm font-semibold text-[#0D1015] transition-colors hover:bg-[#89D8D0]"
                                >
                                    Crear cuenta
                                </a>
                            @endif
                        @endauth
                    </nav>
                @endif
            </header>

            <main class="my-auto py-12 lg:py-16">
                <div class="grid items-center gap-10 lg:grid-cols-12">
                    <div class="space-y-6 lg:col-span-7">
                        <span class="inline-flex items-center gap-2 rounded-full border border-[#75CEC5]/25 bg-[#171B23] px-3.5 py-1.5 text-xs font-medium text-[#75CEC5]">
                            <x-ferre-logo-cube class="size-4" />
                            <span>ERP Comercial para Ferreterías en Perú</span>
                        </span>

                        <h1 class="text-3xl font-bold tracking-tight text-[#F5F5F5] sm:text-5xl">
                            Control total de tu inventario, ventas y cuentas por cobrar.
                        </h1>

                        <p class="max-w-xl text-base leading-relaxed text-[#9299A3]">
                            Gestiona tu catálogo de materiales en Soles (S/), descuenta stock en tiempo real en cada comprobante con IGV (18%) y lleva el registro exacto de fiados y abonos parciales de tus clientes.
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            @auth
                                <a
                                    href="{{ route('dashboard') }}"
                                    wire:navigate
                                    class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#75CEC5] px-5 text-sm font-semibold text-[#0D1015] transition-[transform,background-color] duration-150 hover:bg-[#89D8D0] active:scale-[0.98]"
                                >
                                    Abrir Panel de Control
                                </a>
                                <a
                                    href="{{ route('invoices.create') }}"
                                    wire:navigate
                                    class="inline-flex h-11 items-center gap-2 rounded-xl border border-white/10 bg-[#171B23] px-5 text-sm font-semibold text-[#F5F5F5] transition-colors hover:border-[#75CEC5]/40"
                                >
                                    Registrar nueva venta
                                </a>
                            @else
                                <a
                                    href="{{ route('login') }}"
                                    wire:navigate
                                    class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#75CEC5] px-5 text-sm font-semibold text-[#0D1015] transition-[transform,background-color] duration-150 hover:bg-[#89D8D0] active:scale-[0.98]"
                                >
                                    Acceder al sistema
                                </a>
                                @if (Route::has('register'))
                                    <a
                                        href="{{ route('register') }}"
                                        wire:navigate
                                        class="inline-flex h-11 items-center gap-2 rounded-xl border border-white/10 bg-[#171B23] px-5 text-sm font-semibold text-[#F5F5F5] transition-colors hover:border-[#75CEC5]/40"
                                    >
                                        Crear cuenta
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:col-span-5">
                        <div class="rounded-2xl border border-white/[0.08] bg-[#171B23] p-5">
                            <div class="flex size-10 items-center justify-center rounded-xl border border-[#75CEC5]/25 bg-[#0D1015] text-[#75CEC5]">
                                <flux:icon.cube variant="outline" class="size-5" />
                            </div>
                            <h2 class="mt-4 text-sm font-semibold text-[#F5F5F5]">Kardex y Alertas de Stock</h2>
                            <p class="mt-1 text-xs leading-relaxed text-[#9299A3]">
                                Descuento transaccional por cada venta y alertas automáticas cuando un material baja de 5 unidades.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-white/[0.08] bg-[#171B23] p-5">
                            <div class="flex size-10 items-center justify-center rounded-xl border border-[#75CEC5]/25 bg-[#0D1015] text-[#75CEC5]">
                                <flux:icon.clock variant="outline" class="size-5" />
                            </div>
                            <h2 class="mt-4 text-sm font-semibold text-[#F5F5F5]">Control de Fiados y Abonos</h2>
                            <p class="mt-1 text-xs leading-relaxed text-[#9299A3]">
                                Registra adelantos y pagos parciales de maestros de obra y contratistas con liquidación automática.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-white/[0.08] bg-[#171B23] p-5 sm:col-span-2">
                            <div class="flex items-center gap-3.5">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-[#75CEC5]/25 bg-[#0D1015] text-[#75CEC5]">
                                    <flux:icon.document-check variant="outline" class="size-5" />
                                </div>
                                <div>
                                    <h2 class="text-sm font-semibold text-[#F5F5F5]">Facturación en Soles (PEN) y Exportación PDF</h2>
                                    <p class="mt-0.5 text-xs text-[#9299A3]">
                                        Cálculo de IGV (18%), registro de RUC / DNI y descarga inmediata de comprobantes en PDF.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <footer class="border-t border-white/[0.08] pt-5 text-xs text-[#9299A3]">
                <div class="flex flex-col items-center justify-between gap-2 sm:flex-row">
                    <span>FERRE-CRM - Gestión inteligente para tu ferretería</span>
                    <span class="tabular-nums">Moneda: Soles Peruanos (S/) | IGV 18%</span>
                </div>
            </footer>
        </div>

        @fluxScripts
    </body>
</html>
