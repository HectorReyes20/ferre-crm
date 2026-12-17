@props([
    'title',
    'value',
    'description' => null,
    'icon' => 'chart-bar',
    'tone' => 'indigo',
    'badge' => null,
    'testId' => null,
])

@php
    $toneStyles = match ($tone) {
        'emerald' => [
            'border' => 'border-zinc-200/90 dark:border-zinc-800',
            'iconBg' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/15 dark:bg-emerald-950/60 dark:text-emerald-400 dark:ring-emerald-400/20',
            'value' => 'text-zinc-900 dark:text-white',
            'badgeColor' => 'emerald',
        ],
        'amber' => [
            'border' => 'border-amber-200/80 dark:border-amber-900/50',
            'iconBg' => 'bg-amber-50 text-amber-600 ring-1 ring-amber-500/20 dark:bg-amber-950/60 dark:text-amber-400 dark:ring-amber-400/20',
            'value' => 'text-amber-700 dark:text-amber-400',
            'badgeColor' => 'amber',
        ],
        'red' => [
            'border' => 'border-red-200/80 dark:border-red-900/50',
            'iconBg' => 'bg-red-50 text-red-600 ring-1 ring-red-500/20 dark:bg-red-950/60 dark:text-red-400 dark:ring-red-400/20',
            'value' => 'text-red-600 dark:text-red-400',
            'badgeColor' => 'red',
        ],
        'zinc' => [
            'border' => 'border-zinc-200/90 dark:border-zinc-800',
            'iconBg' => 'bg-zinc-100 text-zinc-600 ring-1 ring-zinc-500/10 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-700',
            'value' => 'text-zinc-900 dark:text-white',
            'badgeColor' => 'zinc',
        ],
        default => [
            'border' => 'border-zinc-200/90 dark:border-zinc-800',
            'iconBg' => 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-500/15 dark:bg-indigo-950/60 dark:text-indigo-400 dark:ring-indigo-400/20',
            'value' => 'text-zinc-900 dark:text-white',
            'badgeColor' => 'indigo',
        ],
    };
@endphp

<div {{ $attributes->class(['relative flex min-w-0 w-full flex-col justify-between rounded-xl border bg-white p-5 shadow-2xs transition-colors dark:bg-zinc-900', $toneStyles['border']]) }}>
    <div class="space-y-3">
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $toneStyles['iconBg'] }}">
                <flux:icon :name="$icon" variant="outline" class="size-5" />
            </div>

            @if ($badge)
                <div class="shrink-0">
                    <flux:badge :color="$toneStyles['badgeColor']" size="sm">{{ $badge }}</flux:badge>
                </div>
            @endif
        </div>

        <div class="min-w-0">
            <p class="text-xs font-medium leading-snug text-zinc-500 dark:text-zinc-400">{{ $title }}</p>
            <div
                class="mt-1 text-xl font-bold tracking-tight whitespace-nowrap tabular-nums sm:text-2xl {{ $toneStyles['value'] }}"
                @if ($testId) data-test="{{ $testId }}" @endif
            >
                {{ $value }}
            </div>
        </div>
    </div>

    @if ($description || $slot->isNotEmpty())
        <div class="mt-4 border-t border-zinc-100 pt-3.5 text-xs text-zinc-500 sm:pt-3 dark:border-zinc-800/80 dark:text-zinc-400">
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                {{ $description }}
            @endif
        </div>
    @endif
</div>
