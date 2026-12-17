<?php

use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Panel de Control - Ferre-CRM')] class extends Component
{
    #[Computed]
    public function billedThisMonth(): float
    {
        return (float) Auth::user()
            ->invoices()
            ->whereIn('status', [Invoice::STATUS_SENT, Invoice::STATUS_PAID])
            ->whereBetween('issue_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->sum('total');
    }

    #[Computed]
    public function pendingCollection(): float
    {
        return (float) Auth::user()
            ->invoices()
            ->where('status', Invoice::STATUS_SENT)
            ->sum('total');
    }

    #[Computed]
    public function totalFiado(): float
    {
        $row = Auth::user()
            ->invoices()
            ->where('payment_status', Invoice::PAYMENT_PENDING)
            ->selectRaw('COALESCE(SUM(total - amount_paid), 0) as pending_balance')
            ->first();

        return round(max(0.0, (float) ($row->pending_balance ?? 0)), 2);
    }

    #[Computed]
    public function lowStockCount(): int
    {
        return Auth::user()
            ->products()
            ->where('stock', '<', 5)
            ->count();
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function lowStockProducts(): Collection
    {
        return Auth::user()
            ->products()
            ->where('stock', '<', 5)
            ->orderBy('stock')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function clientsCount(): int
    {
        return Auth::user()->clients()->count();
    }

    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function latestInvoices(): Collection
    {
        return Auth::user()
            ->invoices()
            ->with('client')
            ->latest('issue_date')
            ->latest('id')
            ->limit(5)
            ->get();
    }
}; ?>

<div class="mx-auto flex h-full w-full min-w-0 max-w-7xl flex-1 flex-col gap-6">
    <x-ui.page-header
        title="Panel de Control"
        description="Resumen operativo de ventas, cuentas por cobrar (fiados) y estado de almacén en Soles (S/)."
    >
        <flux:button :href="route('products.index')" variant="filled" icon="cube" class="min-h-11 justify-center sm:min-h-9" wire:navigate>
            Inventario
        </flux:button>
        <flux:button :href="route('invoices.create')" variant="primary" icon="plus" class="min-h-11 justify-center sm:min-h-9" wire:navigate>
            Nueva venta
        </flux:button>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card
            title="Total Facturado (Mes)"
            :value="'S/ ' . number_format($this->billedThisMonth, 2, '.', ',')"
            icon="banknotes"
            tone="emerald"
            badge="Mes actual"
            testId="billed-this-month"
            :description="'Ventas emitidas y cobradas en ' . ucfirst(now()->translatedFormat('F Y'))"
        />

        <x-ui.stat-card
            title="Total Fiado (Por Cobrar)"
            :value="'S/ ' . number_format($this->totalFiado, 2, '.', ',')"
            icon="clock"
            tone="amber"
            badge="Fiados"
            testId="total-fiado"
        >
            <div class="flex items-center justify-between gap-2">
                <span>Saldo pendiente de abonos</span>
                <a href="{{ route('invoices.index', ['payment_status' => 'pending']) }}" wire:navigate class="inline-flex min-h-8 items-center font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                    Ver cuentas
                </a>
            </div>
        </x-ui.stat-card>

        <x-ui.stat-card
            title="Productos con Bajo Stock"
            :value="(string) $this->lowStockCount"
            icon="exclamation-triangle"
            tone="red"
            badge="< 5 unid."
            testId="low-stock-count"
        >
            <div class="flex items-center justify-between gap-2">
                <span>Materiales por agotar</span>
                <a href="{{ route('products.index', ['lowStockOnly' => true]) }}" wire:navigate class="inline-flex min-h-8 items-center font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                    Reponer stock
                </a>
            </div>
        </x-ui.stat-card>

        <x-ui.stat-card
            title="Cartera de Clientes"
            :value="(string) $this->clientsCount"
            icon="users"
            tone="indigo"
            badge="Activos"
            testId="clients-count"
        >
            <div class="flex items-center justify-between gap-2">
                <span>Clientes con RUC / DNI</span>
                <a href="{{ route('clients.index') }}" wire:navigate class="inline-flex min-h-8 items-center font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                    Directorio
                </a>
            </div>
        </x-ui.stat-card>
    </div>

    @if ($this->lowStockProducts->isNotEmpty())
        <div class="rounded-xl border border-red-200/80 bg-white p-5 shadow-2xs sm:p-6 dark:border-red-900/50 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-500/20 dark:bg-red-950/60 dark:text-red-400">
                        <flux:icon.exclamation-triangle variant="outline" class="size-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-zinc-900 sm:text-base dark:text-white">
                            Reposición prioritaria de almacén
                        </h2>
                        <p class="mt-0.5 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                            Artículos con menos de 5 unidades disponibles en inventario.
                        </p>
                    </div>
                </div>

                <flux:button :href="route('products.index', ['lowStockOnly' => true])" variant="filled" icon="arrow-top-right-on-square" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:navigate>
                    Revisar inventario
                </flux:button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->lowStockProducts as $lowProduct)
                    <div wire:key="low-stock-{{ $lowProduct->id }}" class="flex min-w-0 flex-col justify-between gap-3 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-800/50">
                        <div class="min-w-0">
                            <p class="line-clamp-2 text-sm font-semibold leading-snug break-words text-zinc-900 dark:text-white">
                                {{ $lowProduct->name }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200/60 pt-2.5 dark:border-zinc-700/60">
                            <span class="font-mono text-xs text-zinc-500 dark:text-zinc-400">
                                SKU: {{ $lowProduct->sku ?? 'S/C' }}
                            </span>
                            <x-ui.stock-badge :stock="$lowProduct->stock" :unit="$lowProduct->unit" />
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="w-full min-w-0 max-w-full overflow-hidden rounded-xl border border-zinc-200/90 bg-white shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 border-b border-zinc-200/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-zinc-800">
            <div>
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Últimas ventas registradas</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Las 5 operaciones más recientes y su estado de cobro</p>
            </div>
            <flux:button :href="route('invoices.index')" variant="ghost" size="sm" icon-trailing="arrow-right" class="min-h-11 w-full justify-center sm:min-h-8 sm:w-auto" wire:navigate>
                Ver historial completo
            </flux:button>
        </div>

        <!-- Vista móvil en tarjetas (< 768px) -->
        <div class="divide-y divide-zinc-200/80 md:hidden dark:divide-zinc-800">
            @forelse ($this->latestInvoices as $invoice)
                <div wire:key="dashboard-invoice-card-{{ $invoice->id }}" class="flex flex-col gap-3.5 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h3 class="line-clamp-2 text-base font-bold leading-snug text-zinc-900 dark:text-white">
                                {{ $invoice->client?->name ?? 'Cliente no disponible' }}
                            </h3>
                            <div class="mt-1 flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                <span class="font-mono font-semibold text-indigo-600 dark:text-indigo-400">{{ $invoice->number }}</span>
                                <span>|</span>
                                <span class="tabular-nums">{{ $invoice->issue_date->format('d/m/Y') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.status-badge type="status" :value="$invoice->status" />
                        <x-ui.status-badge type="payment" :value="$invoice->payment_status" />
                    </div>

                    <div class="rounded-xl border border-zinc-100 bg-zinc-50/80 p-3.5 text-xs dark:border-zinc-800 dark:bg-zinc-800/50">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-zinc-500 dark:text-zinc-400">Importe Total</span>
                            <span class="text-right text-base font-bold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white">
                                S/&nbsp;{{ number_format((float) $invoice->total, 2, '.', ',') }}
                            </span>
                        </div>
                        @if ($invoice->pendingBalance() > 0)
                            <div class="mt-1.5 flex items-center justify-between gap-2 border-t border-zinc-200/70 pt-1.5 dark:border-zinc-700/70">
                                <span class="font-medium text-amber-700 dark:text-amber-400">Saldo Fiado (Por cobrar)</span>
                                <span class="text-right text-sm font-bold whitespace-nowrap tabular-nums text-amber-600 dark:text-amber-400">
                                    S/&nbsp;{{ number_format($invoice->pendingBalance(), 2, '.', ',') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <flux:button :href="route('invoices.show', $invoice)" variant="filled" icon="eye" class="min-h-11 w-full justify-center" wire:navigate>
                        Ver detalle de venta
                    </flux:button>
                </div>
            @empty
                <x-ui.empty-state
                    icon="document-text"
                    title="Sin ventas registradas"
                    description="Registra tu primera venta de ferretería para visualizar las métricas financieras."
                >
                    <flux:button :href="route('invoices.create')" variant="primary" size="sm" icon="plus" class="min-h-11 w-full justify-center sm:w-auto" wire:navigate>
                        Registrar primera venta
                    </flux:button>
                </x-ui.empty-state>
            @endforelse
        </div>

        <!-- Vista tablet y escritorio (>= 768px) -->
        <div class="hidden w-full overflow-x-auto overscroll-x-contain md:block">
            <table class="min-w-full divide-y divide-zinc-200/80 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/80 dark:bg-zinc-800/40">
                    <tr>
                        <th class="py-3 ps-4 pe-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:ps-6 dark:text-zinc-400">Comprobante</th>
                        <th class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 xl:px-5 dark:text-zinc-400">Cliente</th>
                        <th class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Emisión</th>
                        <th class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Estado</th>
                        <th class="px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Cobro</th>
                        <th class="px-3.5 py-3 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Total</th>
                        <th class="px-3.5 py-3 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Saldo Fiado</th>
                        <th class="py-3 ps-3 pe-4 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:pe-6 dark:text-zinc-400">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                    @forelse ($this->latestInvoices as $invoice)
                        <tr wire:key="dashboard-invoice-{{ $invoice->id }}" class="ferre-row-hover hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40">
                            <td class="py-3.5 ps-4 pe-3 font-mono text-xs font-semibold whitespace-nowrap text-indigo-700 xl:ps-6 dark:text-indigo-400">
                                <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="hover:underline">
                                    {{ $invoice->number }}
                                </a>
                            </td>
                            <td class="min-w-[150px] max-w-[240px] px-3.5 py-3.5 xl:px-5">
                                <div class="line-clamp-2 font-medium leading-snug break-words text-zinc-900 dark:text-white">
                                    {{ $invoice->client?->name ?? 'Sin cliente' }}
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap tabular-nums text-zinc-600 xl:px-5 dark:text-zinc-400">
                                {{ $invoice->issue_date->format('d/m/Y') }}
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap xl:px-5">
                                <x-ui.status-badge type="status" :value="$invoice->status" />
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap xl:px-5">
                                <x-ui.status-badge type="payment" :value="$invoice->payment_status" />
                            </td>
                            <td class="px-3.5 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 xl:px-5 dark:text-white">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format((float) $invoice->total, 2, '.', ',') }}</span>
                            </td>
                            <td class="px-3.5 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums xl:px-5 {{ $invoice->pendingBalance() > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-zinc-600 dark:text-zinc-400' }}">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format($invoice->pendingBalance(), 2, '.', ',') }}</span>
                            </td>
                            <td class="py-3.5 ps-3 pe-4 text-right whitespace-nowrap xl:pe-6">
                                <flux:button :href="route('invoices.show', $invoice)" size="xs" variant="ghost" icon="eye" wire:navigate aria-label="Detalle de comprobante {{ $invoice->number }}">
                                    Detalle
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <x-ui.empty-state
                                    icon="document-text"
                                    title="Sin ventas registradas"
                                    description="Registra tu primera venta de ferretería para visualizar las métricas financieras."
                                >
                                    <flux:button :href="route('invoices.create')" variant="primary" size="sm" icon="plus" wire:navigate>
                                        Registrar primera venta
                                    </flux:button>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
