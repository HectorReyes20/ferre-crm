@props([
    'sidebar' => false,
])

@php
    $currentUser = auth()->user();
    $companyName = $currentUser ? $currentUser->companyDisplayName() : 'FERRE-CRM';
    $companyRuc = $currentUser?->company_ruc;
    $companyLogoUrl = $currentUser?->companyLogoUrl();
    $companyInitials = $currentUser ? $currentUser->companyInitials() : 'FC';
    $hasCustomCompanyName = $currentUser && filled($currentUser->company_name);
@endphp

@if($sidebar)
    <a {{ $attributes->class(['group flex min-w-0 items-center gap-3 rounded-lg px-1.5 py-1 transition-colors']) }}>
        @if ($companyLogoUrl)
            <img
                src="{{ $companyLogoUrl }}"
                alt="{{ $companyName }}"
                class="size-9 shrink-0 rounded-lg object-cover shadow-xs ring-1 ring-zinc-300/80 dark:ring-zinc-700"
            />
        @elseif ($hasCustomCompanyName)
            <div class="flex aspect-square size-9 shrink-0 items-center justify-center rounded-lg bg-[#0D1015] text-xs font-bold tracking-tight text-[#75CEC5] shadow-xs ring-1 ring-[#75CEC5]/30 transition-colors duration-150 group-hover:bg-[#171B23]">
                {{ $companyInitials }}
            </div>
        @else
            <div class="flex aspect-square size-9 shrink-0 items-center justify-center rounded-lg bg-[#0D1015] text-[#75CEC5] shadow-xs ring-1 ring-[#75CEC5]/30 transition-colors duration-150 group-hover:bg-[#171B23]">
                <x-ferre-logo-cube class="size-6" />
            </div>
        @endif

        <div class="grid min-w-0 flex-1 text-start leading-tight">
            <span class="truncate text-sm font-bold tracking-tight text-zinc-900 dark:text-[#F5F5F5]" data-test="sidebar-company-name">
                {{ $companyName }}
            </span>
            <span class="truncate text-[11px] font-medium tabular-nums text-zinc-500 dark:text-[#9299A3]">
                {{ filled($companyRuc) ? 'RUC: ' . $companyRuc : 'Gestión Ferretera' }}
            </span>
        </div>
    </a>
@else
    <a {{ $attributes->class(['group inline-flex min-w-0 items-center gap-2.5 rounded-lg py-1']) }}>
        @if ($companyLogoUrl)
            <img
                src="{{ $companyLogoUrl }}"
                alt="{{ $companyName }}"
                class="size-8 shrink-0 rounded-lg object-cover shadow-xs ring-1 ring-zinc-300/80 dark:ring-zinc-700"
            />
        @elseif ($hasCustomCompanyName)
            <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-[#0D1015] text-xs font-bold tracking-tight text-[#75CEC5] shadow-xs ring-1 ring-[#75CEC5]/30">
                {{ $companyInitials }}
            </div>
        @else
            <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-[#0D1015] text-[#75CEC5] shadow-xs ring-1 ring-[#75CEC5]/30">
                <x-ferre-logo-cube class="size-5" />
            </div>
        @endif
        <span class="truncate text-sm font-bold tracking-tight text-zinc-900 dark:text-[#F5F5F5]">
            {{ $companyName }}
        </span>
    </a>
@endif
