<?php

use App\Models\Client;
use App\Models\Invoice;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Facturas y Ventas')] class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $payment_status = '';

    #[Url(except: '')]
    public string $client_id = '';

    public bool $showDeleteModal = false;

    public ?int $deletingInvoiceId = null;

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentStatus(): void
    {
        $this->resetPage();
    }

    public function updatedClientId(): void
    {
        $this->resetPage();
    }

    /**
     * @return Collection<int, Client>
     */
    #[Computed]
    public function clients(): Collection
    {
        return Auth::user()->clients()->orderBy('name')->get();
    }

    /**
     * @return LengthAwarePaginator<int, Invoice>
     */
    #[Computed]
    public function invoices(): LengthAwarePaginator
    {
        return Auth::user()
            ->invoices()
            ->with('client')
            ->when($this->status !== '', function (Builder $query): void {
                $query->where('status', $this->status);
            })
            ->when($this->payment_status !== '', function (Builder $query): void {
                $query->where('payment_status', $this->payment_status);
            })
            ->when($this->client_id !== '', function (Builder $query): void {
                $query->where('client_id', (int) $this->client_id);
            })
            ->latest('issue_date')
            ->latest('id')
            ->paginate(10);
    }

    public function transitionStatus(int $invoiceId, string $targetStatus): void
    {
        $invoice = Invoice::findOrFail($invoiceId);
        $this->authorize('view', $invoice);

        $validTransition = match ($invoice->status) {
            Invoice::STATUS_DRAFT => $targetStatus === Invoice::STATUS_SENT,
            Invoice::STATUS_SENT => $targetStatus === Invoice::STATUS_PAID,
            default => false,
        };

        if (! $validTransition) {
            throw ValidationException::withMessages([
                'status' => "No se puede cambiar el estado de '{$invoice->status}' a '{$targetStatus}'.",
            ]);
        }

        $updates = ['status' => $targetStatus];
        if ($targetStatus === Invoice::STATUS_PAID) {
            $updates['payment_status'] = Invoice::PAYMENT_PAID;
            $updates['amount_paid'] = $invoice->total;
        }

        $invoice->update($updates);

        Flux::toast(
            variant: 'success',
            text: $targetStatus === Invoice::STATUS_SENT
                ? 'Factura marcada como enviada.'
                : 'Factura marcada como pagada.'
        );
    }

    public function sendInvoice(int $invoiceId): void
    {
        $this->transitionStatus($invoiceId, Invoice::STATUS_SENT);
    }

    public function markAsPaid(int $invoiceId): void
    {
        $this->transitionStatus($invoiceId, Invoice::STATUS_PAID);
    }

    public function confirmDelete(int $invoiceId): void
    {
        $invoice = Invoice::findOrFail($invoiceId);
        $this->authorize('delete', $invoice);

        $this->deletingInvoiceId = $invoice->id;
        $this->showDeleteModal = true;
    }

    public function delete(?int $invoiceId = null): void
    {
        $targetId = $invoiceId ?? $this->deletingInvoiceId;
        if ($targetId === null) {
            return;
        }

        $invoice = Invoice::findOrFail($targetId);
        $this->authorize('delete', $invoice);

        DB::transaction(function () use ($invoice): void {
            $user = Auth::user();
            foreach ($invoice->items()->get() as $item) {
                if ($item->product_id) {
                    $product = $user->products()->lockForUpdate()->find($item->product_id);
                    $product?->increment('stock', (int) round((float) $item->quantity));
                }
            }

            $invoice->delete();
        });

        $this->showDeleteModal = false;
        $this->deletingInvoiceId = null;

        Flux::toast(variant: 'success', text: 'Factura eliminada y stock restaurado.');
    }
}; ?>

<div class="mx-auto flex h-full w-full min-w-0 max-w-7xl flex-1 flex-col gap-6">
    <x-ui.page-header
        title="Ventas y Cuentas por Cobrar"
        description="Historial de comprobantes emitidos en Soles (S/), control de fiados y seguimiento de abonos."
    >
        <flux:button :href="route('invoices.create')" variant="primary" icon="plus" class="min-h-11 justify-center sm:min-h-9" wire:navigate data-test="create-invoice-button">
            Nueva factura
        </flux:button>
    </x-ui.page-header>

    @error('status')
        <flux:callout variant="danger" icon="exclamation-triangle">
            {{ $message }}
        </flux:callout>
    @enderror

    <div class="grid grid-cols-1 gap-4 rounded-xl border border-zinc-200/90 bg-white p-4 shadow-2xs sm:grid-cols-2 lg:grid-cols-3 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="min-w-0">
            <flux:select wire:model.live="status" label="Estado del comprobante" data-test="filter-status">
                <option value="">Todos los estados</option>
                <option value="draft">Borrador (draft)</option>
                <option value="sent">Enviada (sent)</option>
                <option value="paid">Pagada (paid)</option>
            </flux:select>
        </div>

        <div class="min-w-0">
            <flux:select wire:model.live="payment_status" label="Condición de cobro" data-test="filter-payment-status">
                <option value="">Todos (Pagados y Fiados)</option>
                <option value="pending">Fiado (Con saldo pendiente)</option>
                <option value="paid">Pagado al 100%</option>
            </flux:select>
        </div>

        <div class="min-w-0 sm:col-span-2 lg:col-span-1">
            <flux:select wire:model.live="client_id" label="Filtrar por cliente" data-test="filter-client">
                <option value="">Todos los clientes</option>
                @foreach ($this->clients as $client)
                    <option value="{{ $client->id }}">{{ $client->name }}</option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <!-- Vista móvil: Tarjetas apiladas (< 768px) -->
    <div wire:loading.class="opacity-60" class="grid grid-cols-1 gap-4 transition-opacity md:hidden">
        @forelse ($this->invoices as $invoice)
            <div wire:key="invoice-card-{{ $invoice->id }}" class="flex min-w-0 flex-col gap-3.5 rounded-xl border border-zinc-200/90 bg-white p-4 shadow-2xs sm:p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                            <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="font-mono text-sm font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ $invoice->number }}
                            </a>
                            <span aria-hidden="true">|</span>
                            <span class="tabular-nums">{{ $invoice->issue_date->format('d/m/Y') }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-ui.status-badge type="status" :value="$invoice->status" />
                            <x-ui.status-badge type="payment" :value="$invoice->payment_status" />
                        </div>
                    </div>

                    <h2 class="line-clamp-2 text-base font-bold leading-snug break-words text-zinc-900 dark:text-white">
                        {{ $invoice->client?->name ?? 'Sin cliente' }}
                    </h2>
                </div>

                <div class="space-y-2 rounded-xl border border-zinc-100 bg-zinc-50/80 p-3.5 text-xs tabular-nums dark:border-zinc-800 dark:bg-zinc-800/50">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-zinc-600 dark:text-zinc-400">Importe Total</span>
                        <span class="text-right text-base font-bold whitespace-nowrap text-zinc-900 dark:text-white">
                            S/&nbsp;{{ number_format((float) $invoice->total, 2, '.', ',') }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-zinc-600 dark:text-zinc-400">Monto Abonado</span>
                        <span class="text-right font-semibold whitespace-nowrap text-emerald-700 dark:text-emerald-400">
                            S/&nbsp;{{ number_format((float) $invoice->amount_paid, 2, '.', ',') }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-zinc-200/70 pt-2 dark:border-zinc-700/70">
                        <span class="font-semibold text-zinc-700 dark:text-zinc-300">Saldo Fiado (Por cobrar)</span>
                        <span class="text-right text-sm font-bold whitespace-nowrap {{ $invoice->pendingBalance() > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-zinc-600 dark:text-zinc-400' }}">
                            S/&nbsp;{{ number_format($invoice->pendingBalance(), 2, '.', ',') }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-col gap-2 border-t border-zinc-100 pt-3.5 dark:border-zinc-800">
                    <flux:button :href="route('invoices.show', $invoice)" variant="filled" icon="eye" class="min-h-11 w-full justify-center" wire:navigate aria-label="Ver detalle de comprobante {{ $invoice->number }}">
                        Ver detalle / Registrar abono
                    </flux:button>

                    @if ($invoice->status === 'draft')
                        <div class="grid grid-cols-3 gap-1.5 sm:gap-2">
                            <flux:button variant="primary" class="min-h-11 w-full justify-center px-2 text-xs sm:text-sm" wire:click="sendInvoice({{ $invoice->id }})" aria-label="Enviar comprobante {{ $invoice->number }}">
                                Enviar
                            </flux:button>
                            <flux:button :href="route('invoices.edit', $invoice)" variant="filled" class="min-h-11 w-full justify-center px-2 text-xs sm:text-sm" wire:navigate aria-label="Editar comprobante {{ $invoice->number }}">
                                Editar
                            </flux:button>
                            <flux:button variant="danger" class="min-h-11 w-full justify-center px-2 text-xs sm:text-sm" wire:click="confirmDelete({{ $invoice->id }})" aria-label="Borrar comprobante {{ $invoice->number }}">
                                Borrar
                            </flux:button>
                        </div>
                    @elseif ($invoice->status === 'sent')
                        <flux:button variant="primary" icon="check-circle" class="min-h-11 w-full justify-center" wire:click="markAsPaid({{ $invoice->id }})" aria-label="Marcar pagada factura {{ $invoice->number }}">
                            Marcar pagada
                        </flux:button>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-zinc-200/90 bg-white shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                <x-ui.empty-state
                    icon="document-text"
                    title="No se encontraron comprobantes"
                    description="No existen facturas ni ventas que coincidan con los filtros seleccionados."
                >
                    <flux:button :href="route('invoices.create')" variant="primary" icon="plus" class="min-h-11 w-full justify-center sm:w-auto" wire:navigate>
                        Registrar nueva venta
                    </flux:button>
                </x-ui.empty-state>
            </div>
        @endforelse
    </div>

    <!-- Vista tablet y escritorio: Tabla (>= 768px) con desplazamiento contenido -->
    <div wire:loading.class="opacity-60" class="hidden w-full min-w-0 max-w-full overflow-hidden rounded-xl border border-zinc-200/90 bg-white shadow-2xs transition-opacity md:block dark:border-zinc-800 dark:bg-zinc-900">
        <div class="w-full overflow-x-auto overscroll-x-contain">
            <table class="min-w-full divide-y divide-zinc-200/80 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/80 dark:bg-zinc-800/40">
                    <tr>
                        <th class="py-3 ps-4 pe-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:py-3.5 xl:ps-5 dark:text-zinc-400">Comprobante</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Cliente</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Fecha</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Estado</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Cobro</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Total</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Abonado</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-4 xl:py-3.5 dark:text-zinc-400">Saldo Fiado</th>
                        <th class="py-3 ps-3 pe-4 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:py-3.5 xl:pe-5 dark:text-zinc-400">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                    @forelse ($this->invoices as $invoice)
                        <tr wire:key="invoice-row-{{ $invoice->id }}" class="ferre-row-hover hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40">
                            <td class="py-3 ps-4 pe-3 font-mono text-xs font-semibold whitespace-nowrap text-indigo-700 xl:py-3.5 xl:ps-5 dark:text-indigo-400">
                                <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="hover:underline">
                                    {{ $invoice->number }}
                                </a>
                            </td>
                            <td class="min-w-[140px] max-w-[200px] px-3 py-3 xl:max-w-[260px] xl:px-4 xl:py-3.5">
                                <div class="line-clamp-2 font-medium leading-snug break-words text-zinc-900 dark:text-white">
                                    {{ $invoice->client?->name ?? 'Sin cliente' }}
                                </div>
                            </td>
                            <td class="px-3 py-3 text-xs whitespace-nowrap tabular-nums text-zinc-600 xl:px-4 xl:py-3.5 xl:text-sm dark:text-zinc-400">
                                {{ $invoice->issue_date->format('d/m/Y') }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap xl:px-4 xl:py-3.5">
                                <x-ui.status-badge type="status" :value="$invoice->status" />
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap xl:px-4 xl:py-3.5">
                                <x-ui.status-badge type="payment" :value="$invoice->payment_status" />
                            </td>
                            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 xl:px-4 xl:py-3.5 dark:text-white">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format((float) $invoice->total, 2, '.', ',') }}</span>
                            </td>
                            <td class="px-3 py-3 text-right font-medium whitespace-nowrap tabular-nums text-emerald-700 xl:px-4 xl:py-3.5 dark:text-emerald-400">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format((float) $invoice->amount_paid, 2, '.', ',') }}</span>
                            </td>
                            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap tabular-nums xl:px-4 xl:py-3.5 {{ $invoice->pendingBalance() > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-zinc-600 dark:text-zinc-400' }}">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format($invoice->pendingBalance(), 2, '.', ',') }}</span>
                            </td>
                            <td class="py-3 ps-3 pe-4 text-right whitespace-nowrap xl:py-3.5 xl:pe-5">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button :href="route('invoices.show', $invoice)" size="xs" variant="ghost" wire:navigate aria-label="Ver comprobante {{ $invoice->number }}">
                                        Ver
                                    </flux:button>

                                    @if ($invoice->status === 'draft')
                                        <flux:button size="xs" variant="filled" wire:click="sendInvoice({{ $invoice->id }})" data-test="send-invoice-{{ $invoice->id }}" aria-label="Enviar comprobante {{ $invoice->number }}">
                                            Enviar
                                        </flux:button>
                                        <flux:button :href="route('invoices.edit', $invoice)" size="xs" variant="ghost" wire:navigate data-test="edit-invoice-{{ $invoice->id }}" aria-label="Editar comprobante {{ $invoice->number }}">
                                            Editar
                                        </flux:button>
                                        <flux:button size="xs" variant="ghost" class="text-red-700 hover:bg-red-50 hover:text-red-800 dark:text-red-400 dark:hover:bg-red-950/40" wire:click="confirmDelete({{ $invoice->id }})" data-test="delete-invoice-{{ $invoice->id }}" aria-label="Borrar comprobante {{ $invoice->number }}">
                                            Borrar
                                        </flux:button>
                                    @elseif ($invoice->status === 'sent')
                                        <flux:button size="xs" variant="primary" wire:click="markAsPaid({{ $invoice->id }})" data-test="pay-invoice-{{ $invoice->id }}" aria-label="Marcar pagada factura {{ $invoice->number }}">
                                            Marcar pagada
                                        </flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-0">
                                <x-ui.empty-state
                                    icon="document-text"
                                    title="No se encontraron comprobantes"
                                    description="No existen facturas ni ventas que coincidan con los filtros seleccionados."
                                >
                                    <flux:button :href="route('invoices.create')" variant="primary" size="sm" icon="plus" wire:navigate>
                                        Registrar nueva venta
                                    </flux:button>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($this->invoices->hasPages())
        <div class="rounded-xl border border-zinc-200/90 bg-white px-4 py-3.5 shadow-2xs sm:px-6 dark:border-zinc-800 dark:bg-zinc-900">
            {{ $this->invoices->links() }}
        </div>
    @endif

    <flux:modal wire:model.self="showDeleteModal" class="max-w-md w-full">
        <div class="space-y-5">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-500/20 dark:bg-red-950/60 dark:text-red-400">
                    <flux:icon.exclamation-triangle variant="outline" class="size-5" />
                </div>
                <div>
                    <flux:heading size="lg">¿Eliminar factura en borrador?</flux:heading>
                    <flux:subheading class="mt-1">
                        Esta acción eliminará el comprobante y reintegrará las unidades al stock del inventario.
                    </flux:subheading>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-200/80 pt-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                <flux:button type="button" variant="ghost" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="$set('showDeleteModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="button" variant="danger" icon="trash" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="delete" data-test="confirm-delete-invoice-button">
                    Sí, eliminar
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
