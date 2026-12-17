@props([
    'stock' => 0,
    'unit' => 'unidad',
    'showUnit' => true,
])

@php
    $stockValue = (int) $stock;
    $unitLabel = $showUnit ? ' ' . $unit : '';
@endphp

@if ($stockValue <= 0)
    <span class="inline-flex items-center gap-1.5 rounded-md bg-zinc-900 px-2.5 py-1 text-xs font-semibold tabular-nums text-white ring-1 ring-zinc-800 dark:bg-rose-950/90 dark:text-rose-200 dark:ring-rose-800">
        <flux:icon.x-circle variant="mini" class="size-3.5 shrink-0 text-rose-400" />
        <span>Agotado (0{{ $unitLabel }})</span>
    </span>
@elseif ($stockValue < 5)
    <span class="inline-flex items-center gap-1.5 rounded-md bg-red-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-red-700 ring-1 ring-red-600/20 dark:bg-red-950/60 dark:text-red-300 dark:ring-red-500/30">
        <flux:icon.exclamation-triangle variant="mini" class="size-3.5 shrink-0 text-red-600 dark:text-red-400" />
        <span>¡Reponer! ({{ $stockValue }}{{ $unitLabel }})</span>
    </span>
@else
    <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-50/80 px-2.5 py-1 text-xs font-medium tabular-nums text-emerald-700 ring-1 ring-emerald-600/15 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-500/25">
        <flux:icon.check-circle variant="mini" class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
        <span>{{ $stockValue }}{{ $unitLabel }}</span>
    </span>
@endif
