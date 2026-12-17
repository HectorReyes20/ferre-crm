@props([
    'title' => 'Iniciar sesión',
    'brandSubtitle' => 'Gestión inteligente para tu ferretería',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body style="color-scheme: dark;" class="min-h-dvh max-w-full overflow-x-hidden bg-[#0D1015] text-[#F5F5F5] antialiased selection:bg-[#75CEC5]/25 selection:text-[#F5F5F5]">
        <div class="grid min-h-dvh w-full grid-cols-1 lg:grid-cols-[2fr_3fr]">
            <!-- Panel Izquierdo (40% en escritorio, 100% en tablet/móvil): Formulario -->
            <main class="relative flex min-h-dvh flex-col justify-between bg-[#0D1015] px-4 py-6 sm:px-8 sm:py-8 lg:px-10 xl:px-14">
                <!-- Sutil línea de acento superior -->
                <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#75CEC5]/40 to-transparent"></div>

                <div class="mx-auto my-auto flex w-full max-w-[420px] flex-col items-center py-4 sm:py-6">
                    <!-- Identidad de marca -->
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        class="group mb-6 flex flex-col items-center text-center focus:outline-none sm:mb-7"
                    >
                        <div class="mb-3 flex size-13 items-center justify-center rounded-2xl border border-[#75CEC5]/25 bg-[#171B23] text-[#75CEC5] shadow-[0_8px_24px_rgba(0,0,0,0.45)] transition-transform duration-200 ease-out group-hover:scale-[1.03] group-focus-visible:ring-2 group-focus-visible:ring-[#75CEC5] sm:size-14">
                            <x-ferre-logo-cube class="size-8 sm:size-9" />
                        </div>

                        <span class="text-lg font-bold tracking-[0.16em] text-[#F5F5F5] sm:text-xl">
                            FERRE-CRM
                        </span>
                        <span class="mt-1 text-xs font-medium tracking-wide text-[#75CEC5]">
                            {{ $brandSubtitle }}
                        </span>
                    </a>

                    <!-- Tarjeta del formulario -->
                    <div class="w-full rounded-2xl border border-white/[0.08] bg-[#171B23] p-5 shadow-[0_24px_60px_rgba(0,0,0,0.5)] sm:p-7">
                        {{ $slot }}
                    </div>
                </div>

                <!-- Sello inferior de confianza -->
                <footer class="mt-5 flex items-center justify-center gap-2 text-center text-xs text-[#9299A3]">
                    <svg class="size-4 shrink-0 text-[#75CEC5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3l7 3v5c0 4.97-3.05 9.28-7 10-3.95-.72-7-5.03-7-10V6l7-3z" />
                        <path d="M9.5 12.25L11.25 14l3.5-3.75" />
                    </svg>
                    <span>Seguro. Confiable. Diseñado para ferreterías peruanas.</span>
                </footer>
            </main>

            <!-- Panel Derecho (60% en escritorio, oculto en móvil y tablet < 1024px): Composición geométrica de ferretería digitalizada -->
            <aside class="relative hidden overflow-hidden border-s border-white/[0.07] bg-[#0B0E13] lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-16" aria-hidden="true">
                <!-- Fondo arquitectónico de grilla isométrica y luz ambiental controlada -->
                <div
                    class="pointer-events-none absolute inset-0"
                    style="background-image: radial-gradient(circle at 65% 38%, rgba(117, 206, 197, 0.12) 0%, rgba(13, 16, 21, 0) 58%), radial-gradient(circle at 20% 85%, rgba(117, 206, 197, 0.06) 0%, rgba(13, 16, 21, 0) 45%);"
                ></div>

                <!-- Encabezado discreto del panel derecho -->
                <div class="relative z-10 flex items-center justify-between">
                    <div class="inline-flex items-center gap-2.5 rounded-full border border-[#75CEC5]/20 bg-[#171B23]/80 px-3.5 py-1.5 text-xs font-medium text-[#D1D5DB]">
                        <span class="size-1.5 rounded-full bg-[#75CEC5]"></span>
                        <span>Operación en Soles (PEN) y control IGV 18%</span>
                    </div>
                </div>

                <!-- Composición geométrica SVG: Almacén, estantes modulares y cubos isométricos de inventario -->
                <div class="relative z-10 my-auto flex items-center justify-center py-6">
                    <svg
                        viewBox="0 0 720 520"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-auto w-full max-w-[660px] drop-shadow-[0_24px_48px_rgba(0,0,0,0.45)]"
                    >
                        <defs>
                            <pattern id="iso-grid" width="60" height="34.64" patternUnits="userSpaceOnUse">
                                <path d="M0 17.32L30 0L60 17.32L30 34.64Z" stroke="#75CEC5" stroke-opacity="0.06" stroke-width="1" />
                            </pattern>
                            <linearGradient id="accent-face-top" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#75CEC5" stop-opacity="0.95" />
                                <stop offset="100%" stop-color="#48A39A" stop-opacity="0.85" />
                            </linearGradient>
                            <linearGradient id="accent-face-left" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#4FA9A0" stop-opacity="0.85" />
                                <stop offset="100%" stop-color="#275B57" stop-opacity="0.9" />
                            </linearGradient>
                            <linearGradient id="accent-face-right" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#357A74" stop-opacity="0.9" />
                                <stop offset="100%" stop-color="#1B3F3E" stop-opacity="0.95" />
                            </linearGradient>
                            <linearGradient id="rack-beam" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#75CEC5" stop-opacity="0.18" />
                                <stop offset="50%" stop-color="#75CEC5" stop-opacity="0.55" />
                                <stop offset="100%" stop-color="#75CEC5" stop-opacity="0.15" />
                            </linearGradient>
                        </defs>

                        <rect x="20" y="20" width="680" height="480" rx="24" fill="url(#iso-grid)" />

                        <!-- Plataforma isométrica del almacén -->
                        <polygon points="360,468 88,312 360,156 632,312" fill="#12161E" stroke="#262E3D" stroke-width="1.5" />
                        <polygon points="360,454 114,312 360,170 606,312" fill="none" stroke="#75CEC5" stroke-opacity="0.16" stroke-width="1" stroke-dasharray="4 6" />

                        <!-- Estantería industrial izquierda -->
                        <g>
                            <line x1="158" y1="128" x2="158" y2="306" stroke="#2D3748" stroke-width="2.5" />
                            <line x1="258" y1="70" x2="258" y2="248" stroke="#2D3748" stroke-width="2.5" />
                            <line x1="336" y1="115" x2="336" y2="293" stroke="#2D3748" stroke-width="2.5" />
                            <line x1="236" y1="173" x2="236" y2="351" stroke="#364154" stroke-width="2.5" />

                            <polygon points="236,306 158,261 258,203 336,248" fill="#171B23" stroke="#2F384A" stroke-width="1.5" />
                            <polygon points="236,238 158,193 258,135 336,180" fill="#1B202B" stroke="#384357" stroke-width="1.5" />
                            <polygon points="236,170 158,125 258,67 336,112" fill="#171B23" stroke="#2F384A" stroke-width="1.5" />

                            <g transform="translate(182, 212)">
                                <polygon points="34,0 68,19.5 34,39 0,19.5" fill="#232936" stroke="#384357" stroke-width="1.2" />
                                <polygon points="0,19.5 34,39 34,74 0,54.5" fill="#171B23" stroke="#2D3647" stroke-width="1.2" />
                                <polygon points="68,19.5 34,39 34,74 68,54.5" fill="#1D222D" stroke="#2D3647" stroke-width="1.2" />
                            </g>
                            <g transform="translate(238, 179)">
                                <polygon points="34,0 68,19.5 34,39 0,19.5" fill="#262D3B" stroke="#3B475C" stroke-width="1.2" />
                                <polygon points="0,19.5 34,39 34,74 0,54.5" fill="#171B23" stroke="#2D3647" stroke-width="1.2" />
                                <polygon points="68,19.5 34,39 34,74 68,54.5" fill="#1E2430" stroke="#2D3647" stroke-width="1.2" />
                            </g>

                            <g transform="translate(182, 144)">
                                <polygon points="34,0 68,19.5 34,39 0,19.5" fill="url(#accent-face-top)" />
                                <polygon points="0,19.5 34,39 34,74 0,54.5" fill="url(#accent-face-left)" />
                                <polygon points="68,19.5 34,39 34,74 68,54.5" fill="url(#accent-face-right)" />
                                <path d="M16 10L50 29.5" stroke="#0D1015" stroke-opacity="0.35" stroke-width="2" />
                            </g>
                            <g transform="translate(242, 113)">
                                <polygon points="30,0 60,17.3 30,34.6 0,17.3" fill="#232936" stroke="#3A4559" stroke-width="1.2" />
                                <polygon points="0,17.3 30,34.6 30,66 0,48.7" fill="#171B23" stroke="#2D3647" stroke-width="1.2" />
                                <polygon points="60,17.3 30,34.6 30,66 60,48.7" fill="#1D222D" stroke="#2D3647" stroke-width="1.2" />
                            </g>
                        </g>

                        <!-- Cubo central protagonista -->
                        <g transform="translate(324, 186)">
                            <polygon points="88,184 18,144 88,104 158,144" fill="#07090D" fill-opacity="0.7" />
                            <polygon points="88,82 158,122 88,162 18,122" fill="#171B23" stroke="#75CEC5" stroke-opacity="0.35" stroke-width="1.5" />
                            <polygon points="18,122 88,162 88,196 18,156" fill="#131720" stroke="#75CEC5" stroke-opacity="0.4" stroke-width="1.5" />
                            <polygon points="158,122 88,162 88,196 158,156" fill="#1B212C" stroke="#75CEC5" stroke-opacity="0.4" stroke-width="1.5" />

                            <polygon points="88,8 158,48 88,88 18,48" fill="#1F2633" stroke="#75CEC5" stroke-width="2" />
                            <polygon points="18,48 88,88 88,130 18,90" fill="#171B23" stroke="#75CEC5" stroke-width="2" />
                            <polygon points="158,48 88,88 88,130 158,90" fill="#12161E" stroke="#75CEC5" stroke-width="2" />

                            <polygon points="88,30 120,48 88,66 56,48" fill="#75CEC5" fill-opacity="0.18" stroke="#75CEC5" stroke-width="1.5" />
                            <circle cx="88" cy="48" r="4" fill="#75CEC5" />
                        </g>

                        <!-- Pallet de despacho derecha -->
                        <g transform="translate(494, 240)">
                            <polygon points="56,92 112,124 56,156 0,124" fill="#171B23" stroke="#323C4F" stroke-width="1.5" />
                            <polygon points="0,124 56,156 56,166 0,134" fill="#11151D" stroke="#2A3242" stroke-width="1.2" />
                            <polygon points="112,124 56,156 56,166 112,134" fill="#1B212D" stroke="#2A3242" stroke-width="1.2" />

                            <g transform="translate(8, 52)">
                                <polygon points="48,0 96,27.5 48,55 0,27.5" fill="#232936" stroke="#3E495E" stroke-width="1.3" />
                                <polygon points="0,27.5 48,55 48,96 0,68.5" fill="#171B23" stroke="#2F384A" stroke-width="1.3" />
                                <polygon points="96,27.5 48,55 48,96 96,68.5" fill="#1D222D" stroke="#2F384A" stroke-width="1.3" />
                                <line x1="62" y1="62" x2="62" y2="76" stroke="#75CEC5" stroke-opacity="0.7" stroke-width="2" />
                                <line x1="68" y1="58.5" x2="68" y2="72.5" stroke="#75CEC5" stroke-opacity="0.45" stroke-width="1.5" />
                                <line x1="74" y1="55" x2="74" y2="69" stroke="#75CEC5" stroke-opacity="0.8" stroke-width="2.5" />
                                <line x1="81" y1="51" x2="81" y2="65" stroke="#75CEC5" stroke-opacity="0.5" stroke-width="1.5" />
                            </g>

                            <g transform="translate(26, 6)">
                                <polygon points="30,0 60,17.3 30,34.6 0,17.3" fill="url(#accent-face-top)" />
                                <polygon points="0,17.3 30,34.6 30,66 0,48.7" fill="url(#accent-face-left)" />
                                <polygon points="60,17.3 30,34.6 30,66 60,48.7" fill="url(#accent-face-right)" />
                            </g>
                        </g>

                        <!-- Conectores de flujo -->
                        <path d="M250 182L342 234" stroke="url(#rack-beam)" stroke-width="2" stroke-dasharray="5 5" />
                        <path d="M482 288L532 260" stroke="url(#rack-beam)" stroke-width="2" stroke-dasharray="5 5" />
                        <circle cx="250" cy="182" r="4" fill="#75CEC5" />
                        <circle cx="532" cy="260" r="4" fill="#75CEC5" />

                        <!-- Panel geométrico de barras de stock -->
                        <g transform="translate(474, 86)">
                            <rect x="0" y="0" width="156" height="92" rx="14" fill="#171B23" fill-opacity="0.92" stroke="#293242" stroke-width="1.5" />
                            <rect x="16" y="18" width="52" height="6" rx="3" fill="#F5F5F5" fill-opacity="0.85" />
                            <rect x="16" y="30" width="32" height="4" rx="2" fill="#75CEC5" fill-opacity="0.6" />
                            <rect x="16" y="54" width="16" height="22" rx="4" fill="#252D3D" />
                            <rect x="38" y="46" width="16" height="30" rx="4" fill="#252D3D" />
                            <rect x="60" y="38" width="16" height="38" rx="4" fill="#75CEC5" fill-opacity="0.45" />
                            <rect x="82" y="28" width="16" height="48" rx="4" fill="#75CEC5" />
                            <rect x="104" y="42" width="16" height="34" rx="4" fill="#75CEC5" fill-opacity="0.7" />
                            <rect x="126" y="50" width="14" height="26" rx="4" fill="#252D3D" />
                        </g>

                        <!-- Tarjeta de verificación -->
                        <g transform="translate(96, 368)">
                            <rect x="0" y="0" width="176" height="68" rx="14" fill="#171B23" fill-opacity="0.92" stroke="#293242" stroke-width="1.5" />
                            <rect x="16" y="16" width="36" height="36" rx="10" fill="#75CEC5" fill-opacity="0.14" stroke="#75CEC5" stroke-opacity="0.4" stroke-width="1.2" />
                            <path d="M27 34.5L32 39.5L42 29" stroke="#75CEC5" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                            <rect x="64" y="22" width="84" height="7" rx="3.5" fill="#F5F5F5" fill-opacity="0.85" />
                            <rect x="64" y="37" width="58" height="5" rx="2.5" fill="#9299A3" fill-opacity="0.55" />
                        </g>
                    </svg>
                </div>

                <!-- Mensaje institucional inferior -->
                <div class="relative z-10 max-w-xl space-y-4">
                    <h2 class="text-2xl font-bold tracking-tight text-[#F5F5F5] xl:text-3xl">
                        Control total de inventario, facturación y fiados.
                    </h2>
                    <p class="text-sm leading-relaxed text-[#9299A3]">
                        Administra tu almacén en tiempo real, emite comprobantes con IGV y registra abonos parciales de tus clientes desde una sola plataforma.
                    </p>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <span class="inline-flex items-center gap-2 rounded-lg border border-white/[0.08] bg-[#171B23] px-3 py-1.5 text-xs font-medium text-[#E5E7EB]">
                            <svg class="size-3.5 text-[#75CEC5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
                            </svg>
                            <span>Kardex y Stock</span>
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-lg border border-white/[0.08] bg-[#171B23] px-3 py-1.5 text-xs font-medium text-[#E5E7EB]">
                            <svg class="size-3.5 text-[#75CEC5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                            </svg>
                            <span>Comprobantes PDF</span>
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-lg border border-white/[0.08] bg-[#171B23] px-3 py-1.5 text-xs font-medium text-[#E5E7EB]">
                            <svg class="size-3.5 text-[#75CEC5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                <line x1="2" y1="10" x2="22" y2="10" />
                            </svg>
                            <span>Fiados y Abonos</span>
                        </span>
                    </div>
                </div>
            </aside>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
