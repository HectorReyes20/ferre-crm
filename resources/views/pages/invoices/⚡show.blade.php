<?php

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Detalle de factura')] class extends Component
{
    #[Locked]
    public Invoice $invoice;

    public bool $showDeleteModal = false;

    public bool $showPaymentModal = false;

    public string|float|int $paymentAmount = '';

    public function mount(Invoice $invoice): void
    {
        $this->authorize('view', $invoice);

        $this->invoice = $invoice->load(['client', 'items', 'user']);
    }

    public function openPaymentModal(): void
    {
        $this->resetValidation();
        $this->paymentAmount = $this->invoice->pendingBalance();
        $this->showPaymentModal = true;
    }

    public function registerPayment(?float $amount = null): void
    {
        $this->invoice->refresh();
        $this->authorize('view', $this->invoice);

        if ($amount !== null) {
            $this->paymentAmount = $amount;
        }

        $validated = $this->validate([
            'paymentAmount' => ['required', 'numeric', 'gt:0'],
        ]);

        $abono = round((float) $validated['paymentAmount'], 2);
        $newAmountPaid = round((float) $this->invoice->amount_paid + $abono, 2);
        $total = round((float) $this->invoice->total, 2);

        $newPaymentStatus = $this->invoice->payment_status;
        $newStatus = $this->invoice->status;

        if ($newAmountPaid >= $total) {
            $newPaymentStatus = Invoice::PAYMENT_PAID;
            $newStatus = Invoice::STATUS_PAID;
        }

        $this->invoice->update([
            'amount_paid' => $newAmountPaid,
            'payment_status' => $newPaymentStatus,
            'status' => $newStatus,
        ]);

        $this->invoice->refresh()->load(['client', 'items', 'user']);
        $this->showPaymentModal = false;
        $this->paymentAmount = '';

        Flux::toast(
            variant: 'success',
            text: $newPaymentStatus === Invoice::PAYMENT_PAID
                ? 'Abono registrado. ¡La factura ha quedado pagada en su totalidad!'
                : 'Abono registrado correctamente.'
        );
    }

    public function downloadPdf(): StreamedResponse
    {
        $this->invoice->refresh();
        $this->authorize('view', $this->invoice);

        $this->invoice->load(['client', 'items', 'user']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $this->invoice,
        ]);

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            "Factura-{$this->invoice->number}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function transitionStatus(string $targetStatus): void
    {
        $this->invoice->refresh();
        $this->authorize('view', $this->invoice);

        $validTransition = match ($this->invoice->status) {
            Invoice::STATUS_DRAFT => $targetStatus === Invoice::STATUS_SENT,
            Invoice::STATUS_SENT => $targetStatus === Invoice::STATUS_PAID,
            default => false,
        };

        if (! $validTransition) {
            throw ValidationException::withMessages([
                'status' => "No se puede cambiar el estado de '{$this->invoice->status}' a '{$targetStatus}'.",
            ]);
        }

        $updates = ['status' => $targetStatus];
        if ($targetStatus === Invoice::STATUS_PAID) {
            $updates['payment_status'] = Invoice::PAYMENT_PAID;
            $updates['amount_paid'] = $this->invoice->total;
        }

        $this->invoice->update($updates);
        $this->invoice->refresh()->load(['client', 'items', 'user']);

        Flux::toast(
            variant: 'success',
            text: $targetStatus === Invoice::STATUS_SENT
                ? 'Factura enviada correctamente.'
                : 'Factura marcada como pagada.'
        );
    }

    public function send(): void
    {
        $this->transitionStatus(Invoice::STATUS_SENT);
    }

    public function markAsPaid(): void
    {
        $this->transitionStatus(Invoice::STATUS_PAID);
    }

    public function delete(): void
    {
        $this->invoice->refresh();
        $this->authorize('delete', $this->invoice);

        DB::transaction(function (): void {
            $user = Auth::user();
            foreach ($this->invoice->items()->get() as $item) {
                if ($item->product_id) {
                    $product = $user->products()->lockForUpdate()->find($item->product_id);
                    $product?->increment('stock', (int) round((float) $item->quantity));
                }
            }

            $this->invoice->delete();
        });

        Flux::toast(variant: 'success', text: 'Factura eliminada y stock restaurado.');

        $this->redirect(route('invoices.index'), navigate: true);
    }
}; ?>

<div class="mx-auto flex w-full min-w-0 max-w-5xl flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 border-b border-zinc-200/80 pb-5 lg:flex-row lg:items-center lg:justify-between dark:border-zinc-800">
        <div class="flex min-w-0 flex-wrap items-center gap-2.5 sm:gap-3">
            <flux:button :href="route('invoices.index')" variant="ghost" size="sm" icon="arrow-left" wire:navigate>
                Ventas
            </flux:button>
            <h1 class="font-mono text-xl font-bold tracking-tight text-zinc-900 sm:text-2xl dark:text-white">
                {{ $invoice->number }}
            </h1>
            <x-ui.status-badge type="status" :value="$invoice->status" />
            <x-ui.status-badge type="payment" :value="$invoice->payment_status" />
        </div>

        <div class="flex w-full flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center lg:w-auto">
            @if ($invoice->payment_status === 'pending' && $invoice->pendingBalance() > 0)
                <flux:button variant="primary" icon="banknotes" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="openPaymentModal" data-test="register-payment-button">
                    Registrar Abono
                </flux:button>
            @endif

            <flux:button variant="filled" icon="arrow-down-tray" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="downloadPdf" data-test="download-pdf-button">
                Descargar PDF
            </flux:button>

            @if ($invoice->status === 'draft')
                <div class="grid grid-cols-3 gap-1.5 sm:flex sm:items-center sm:gap-2">
                    <flux:button variant="filled" icon="paper-airplane" class="min-h-11 w-full justify-center px-2 text-xs sm:min-h-9 sm:w-auto sm:px-3 sm:text-sm" wire:click="send" data-test="send-invoice-button">
                        Enviar
                    </flux:button>
                    <flux:button :href="route('invoices.edit', $invoice)" variant="filled" icon="pencil-square" class="min-h-11 w-full justify-center px-2 text-xs sm:min-h-9 sm:w-auto sm:px-3 sm:text-sm" wire:navigate data-test="edit-invoice-button">
                        Editar
                    </flux:button>
                    <flux:button variant="danger" icon="trash" class="min-h-11 w-full justify-center px-2 text-xs sm:min-h-9 sm:w-auto sm:px-3 sm:text-sm" wire:click="$set('showDeleteModal', true)" data-test="delete-invoice-button">
                        Borrar
                    </flux:button>
                </div>
            @elseif ($invoice->status === 'sent')
                <flux:button variant="filled" icon="check-circle" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="markAsPaid" data-test="mark-paid-button">
                    Marcar pagada
                </flux:button>
            @endif
        </div>
    </div>

    @error('status')
        <flux:callout variant="danger" icon="exclamation-triangle">
            {{ $message }}
        </flux:callout>
    @enderror

    <!-- Tarjetas de resumen del estado de cobro / fiado -->
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200/90 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Importe Total de Venta</span>
            <div class="mt-1 text-xl font-bold tabular-nums text-zinc-900 dark:text-white">
                S/ {{ number_format((float) $invoice->total, 2, '.', ',') }}
            </div>
            <span class="mt-0.5 block text-[11px] text-zinc-600 dark:text-zinc-400">Incluye IGV ({{ (int) round(config('app.tax_rate', 0.18) * 100) }}%)</span>
        </div>

        <div class="rounded-xl border border-emerald-200/80 bg-white p-4 shadow-2xs dark:border-emerald-900/50 dark:bg-zinc-900">
            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Monto Abonado / Pagado</span>
            <div class="mt-1 text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400" data-test="invoice-amount-paid">
                S/ {{ number_format((float) $invoice->amount_paid, 2, '.', ',') }}
            </div>
            <span class="mt-0.5 block text-[11px] text-zinc-600 dark:text-zinc-400">Pagos recibidos del cliente</span>
        </div>

        <div class="rounded-xl border {{ $invoice->pendingBalance() > 0 ? 'border-amber-200/90 dark:border-amber-900/50' : 'border-zinc-200/90 dark:border-zinc-800' }} bg-white p-4 shadow-2xs dark:bg-zinc-900">
            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Saldo Pendiente (Fiado)</span>
            <div class="mt-1 text-xl font-bold tabular-nums {{ $invoice->pendingBalance() > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400' }}" data-test="invoice-pending-balance">
                S/ {{ number_format($invoice->pendingBalance(), 2, '.', ',') }}
            </div>
            <span class="mt-0.5 block text-[11px] text-zinc-600 dark:text-zinc-400">
                {{ $invoice->pendingBalance() > 0 ? 'Cuenta pendiente de cobro' : 'Comprobante cancelado al 100%' }}
            </span>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200/90 bg-white shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
        <!-- Cabecera del Comprobante -->
        <div class="grid gap-6 border-b border-zinc-200/80 bg-zinc-50/50 p-6 sm:grid-cols-2 dark:border-zinc-800 dark:bg-zinc-800/30">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Datos del Cliente</h2>
                <div class="mt-2 space-y-1">
                    <div class="text-base font-bold text-zinc-900 dark:text-white">
                        {{ $invoice->client?->name ?? 'Cliente no registrado' }}
                    </div>
                    @if ($invoice->client?->tax_id)
                        <div class="text-sm tabular-nums text-zinc-600 dark:text-zinc-400">
                            <span class="font-medium text-zinc-600 dark:text-zinc-400">RUC / DNI:</span> {{ $invoice->client->tax_id }}
                        </div>
                    @endif
                    @if ($invoice->client?->email)
                        <div class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $invoice->client->email }}
                        </div>
                    @endif
                    @if ($invoice->client?->address)
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">
                            {{ $invoice->client->address }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="sm:text-right">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Información del Comprobante</h2>
                <div class="mt-2 space-y-1.5 text-sm">
                    <div>
                        <span class="text-zinc-500">Número de serie:</span>
                        <span class="ms-1 font-mono font-bold text-zinc-900 dark:text-white">{{ $invoice->number }}</span>
                    </div>
                    <div>
                        <span class="text-zinc-500">Fecha de emisión:</span>
                        <span class="ms-1 font-medium tabular-nums text-zinc-900 dark:text-white">{{ $invoice->issue_date->format('d/m/Y') }}</span>
                    </div>
                    <div>
                        <span class="text-zinc-500">Condición comercial:</span>
                        <span class="ms-1 font-semibold text-zinc-900 dark:text-white">
                            {{ $invoice->payment_status === 'paid' ? 'Pagado' : 'Fiado (Cuenta por cobrar)' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Líneas en móvil (< 768px) -->
        <div class="space-y-3 p-4 md:hidden">
            @foreach ($invoice->items as $item)
                <div wire:key="show-item-card-{{ $item->id }}" class="rounded-lg border border-zinc-200/80 p-3.5 dark:border-zinc-800">
                    <div class="font-semibold text-zinc-900 dark:text-white">{{ $item->description }}</div>
                    <div class="mt-2 flex items-center justify-between text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                        <span>{{ number_format((float) $item->quantity, 2, '.', ',') }} x S/ {{ number_format((float) $item->unit_price, 2, '.', ',') }}</span>
                        <span class="text-sm font-bold text-zinc-900 dark:text-white">
                            S/ {{ number_format((float) $item->line_total, 2, '.', ',') }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Tabla de líneas en tablet y escritorio (>= 768px) -->
        <div class="hidden w-full overflow-x-auto overscroll-x-contain md:block">
            <table class="min-w-full divide-y divide-zinc-200/80 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 dark:bg-zinc-800/40">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Producto / Material</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Cantidad</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Precio Unit.</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Importe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                    @foreach ($invoice->items as $item)
                        <tr wire:key="show-item-{{ $item->id }}" class="ferre-row-hover hover:bg-zinc-50/60 dark:hover:bg-zinc-800/30">
                            <td class="px-6 py-4 font-medium text-zinc-900 dark:text-white">{{ $item->description }}</td>
                            <td class="px-6 py-4 text-right whitespace-nowrap tabular-nums text-zinc-600 dark:text-zinc-300">{{ number_format((float) $item->quantity, 2, '.', ',') }}</td>
                            <td class="px-6 py-4 text-right whitespace-nowrap tabular-nums text-zinc-600 dark:text-zinc-300">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format((float) $item->unit_price, 2, '.', ',') }}</span>
                            </td>
                            <td class="px-6 py-4 text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format((float) $item->line_total, 2, '.', ',') }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Resumen Fiscal y Estado de Cuenta -->
        <div class="flex flex-col items-end border-t border-zinc-200/80 bg-zinc-50/40 p-6 dark:border-zinc-800 dark:bg-zinc-800/20">
            <div class="w-full max-w-sm space-y-2.5 text-sm">
                <div class="flex justify-between gap-3 text-zinc-600 dark:text-zinc-400">
                    <span>Operación gravada (Subtotal)</span>
                    <span class="text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white" data-test="invoice-subtotal">
                        S/&nbsp;{{ number_format((float) $invoice->subtotal, 2, '.', ',') }}
                    </span>
                </div>
                <div class="flex justify-between gap-3 text-zinc-600 dark:text-zinc-400">
                    <span>IGV ({{ (int) round(config('app.tax_rate', 0.18) * 100) }}%)</span>
                    <span class="text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white" data-test="invoice-tax-total">
                        S/&nbsp;{{ number_format((float) $invoice->tax_total, 2, '.', ',') }}
                    </span>
                </div>
                <div class="flex justify-between gap-3 border-t border-zinc-200 pt-2.5 text-base font-bold text-zinc-900 dark:border-zinc-700 dark:text-white">
                    <span>Total Comprobante</span>
                    <span class="text-right whitespace-nowrap tabular-nums" data-test="invoice-total">
                        S/&nbsp;{{ number_format((float) $invoice->total, 2, '.', ',') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <flux:modal wire:model.self="showPaymentModal" class="max-w-md w-full">
        <form wire:submit="registerPayment" class="space-y-5">
            <div class="border-b border-zinc-200/80 pb-4 dark:border-zinc-800">
                <flux:heading size="lg">Registrar Abono - {{ $invoice->number }}</flux:heading>
                <flux:subheading class="mt-1">
                    Ingresa el pago parcial o total recibido del cliente.
                </flux:subheading>
            </div>

            <div class="rounded-lg border border-amber-200/80 bg-amber-50/60 p-3.5 text-xs dark:border-amber-900/50 dark:bg-amber-950/30">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-amber-800 dark:text-amber-300">Saldo pendiente actual:</span>
                    <span class="text-sm font-bold tabular-nums text-amber-900 dark:text-amber-200">
                        S/ {{ number_format($invoice->pendingBalance(), 2, '.', ',') }}
                    </span>
                </div>
            </div>

            <flux:input
                wire:model="paymentAmount"
                type="number"
                step="0.01"
                min="0.01"
                label="Monto a abonar (S/)"
                placeholder="Ej. 200.00"
                required
                data-test="payment-amount-input"
            />

            <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-200/80 pt-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                <flux:button type="button" variant="ghost" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="$set('showPaymentModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" data-test="confirm-payment-button">
                    Guardar abono
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model.self="showDeleteModal" class="max-w-md w-full">
        <div class="space-y-5">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-500/20 dark:bg-red-950/60 dark:text-red-400">
                    <flux:icon.exclamation-triangle variant="outline" class="size-5" />
                </div>
                <div class="min-w-0">
                    <flux:heading size="lg">¿Eliminar factura {{ $invoice->number }}?</flux:heading>
                    <flux:subheading class="mt-1">
                        Esta acción eliminará el comprobante y devolverá los productos al stock del inventario.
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
