@props([
    'title',
    'description' => null,
    'badge' => null,
    'badgeColor' => 'zinc',
])

<div {{ $attributes->class(['flex flex-col gap-4 border-b border-zinc-200/80 pb-5 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800']) }}>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl font-bold tracking-tight text-zinc-900 sm:text-2xl dark:text-white">
                {{ $title }}
            </h1>
            @if ($badge)
                <flux:badge :color="$badgeColor" size="sm">{{ $badge }}</flux:badge>
            @endif
        </div>

        @if ($description)
            <p class="mt-1.5 text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">
                {{ $description }}
            </p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex w-full shrink-0 flex-col gap-2.5 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center [&_a]:w-full sm:[&_a]:w-auto [&_button]:w-full sm:[&_button]:w-auto">
            {{ $slot }}
        </div>
    @endif
</div>
