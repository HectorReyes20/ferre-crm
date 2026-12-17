@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->class(['flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex size-12 items-center justify-center rounded-xl bg-zinc-100 text-zinc-500 ring-1 ring-zinc-200/80 dark:bg-zinc-800/80 dark:text-zinc-400 dark:ring-zinc-700/80">
        <flux:icon :name="$icon" variant="outline" class="size-6" />
    </div>

    <h2 class="mt-4 text-sm font-semibold text-zinc-900 dark:text-white">
        {{ $title }}
    </h2>

    @if ($description)
        <p class="mt-1 max-w-sm text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">
            {{ $description }}
        </p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-5 flex items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
