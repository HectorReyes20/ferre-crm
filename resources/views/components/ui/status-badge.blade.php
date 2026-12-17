@props([
    'type' => 'status',
    'value' => 'draft',
])

@if ($type === 'payment')
    @if ($value === 'paid')
        <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30">
            <flux:icon.check-circle variant="mini" class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
            <span>Pagado</span>
        </span>
    @else
        <span class="inline-flex items-center gap-1.5 rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30">
            <flux:icon.clock variant="mini" class="size-3.5 shrink-0 text-amber-600 dark:text-amber-400" />
            <span>Fiado</span>
        </span>
    @endif
@else
    @if ($value === 'paid')
        <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30">
            <flux:icon.check-badge variant="mini" class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
            <span>Pagada</span>
        </span>
    @elseif ($value === 'sent')
        <span class="inline-flex items-center gap-1.5 rounded-md bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 ring-1 ring-blue-600/20 dark:bg-blue-950/60 dark:text-blue-300 dark:ring-blue-500/30">
            <flux:icon.paper-airplane variant="mini" class="size-3.5 shrink-0 text-blue-600 dark:text-blue-400" />
            <span>Enviada</span>
        </span>
    @else
        <span class="inline-flex items-center gap-1.5 rounded-md bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 ring-1 ring-zinc-500/15 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-700">
            <flux:icon.document variant="mini" class="size-3.5 shrink-0 text-zinc-500 dark:text-zinc-400" />
            <span>Borrador</span>
        </span>
    @endif
@endif
