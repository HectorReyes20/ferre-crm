<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Editar factura')] class extends Component
{
    #[Locked]
    public Invoice $invoice;

    public string|int $client_id = '';

    public string $issue_date = '';

    /**
     * @var array<int, array{product_id: int|string, description: string, quantity: int|float|numeric-string, unit_price: float|int|numeric-string}>
     */
    public array $items = [];

    public function mount(Invoice $invoice): void
    {
        $this->authorize('update', $invoice);

        $this->invoice = $invoice->load('items');
        $this->client_id = $invoice->client_id;
        $this->issue_date = $invoice->issue_date->toDateString();

        $this->items = $this->invoice->items
            ->map(fn ($item): array => [
                'product_id' => $item->product_id ?? '',
                'description' => $item->description,
                'quantity' => (int) round((float) $item->quantity),
                'unit_price' => (float) $item->unit_price,
            ])
            ->values()
            ->all();

        if ($this->items === []) {
            $this->items = [
                ['product_id' => '', 'description' => '', 'quantity' => 1, 'unit_price' => 0],
            ];
        }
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
     * @return Collection<int, Product>
     */
    #[Computed]
    public function availableProducts(): Collection
    {
        return Auth::user()->products()->orderBy('name')->get();
    }

    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            return;
        }

        $parts = explode('.', $key);
        if (count($parts) === 2 && $parts[1] === 'product_id') {
            $index = (int) $parts[0];
            $productId = (int) $value;

            if ($productId > 0) {
                $product = Auth::user()->products()->find($productId);
                if ($product !== null) {
                    $this->items[$index]['description'] = $product->name;
                    $this->items[$index]['unit_price'] = (float) $product->price;
                }
            } else {
                $this->items[$index]['description'] = '';
                $this->items[$index]['unit_price'] = 0;
            }
        }
    }

    public function addItem(): void
    {
        $this->items[] = [
            'product_id' => '',
            'description' => '',
            'quantity' => 1,
            'unit_price' => 0,
        ];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    #[Computed]
    public function previewSubtotal(): float
    {
        $subtotal = 0.0;
        $productsMap = $this->availableProducts->keyBy('id');

        foreach ($this->items as $item) {
            $qty = is_numeric($item['quantity'] ?? null) ? (float) $item['quantity'] : 0.0;
            $productId = (int) ($item['product_id'] ?? 0);
            $product = $productsMap->get($productId);
            $price = $product !== null
                ? (float) $product->price
                : (is_numeric($item['unit_price'] ?? null) ? (float) $item['unit_price'] : 0.0);

            $subtotal += round($qty * $price, 2);
        }

        return round($subtotal, 2);
    }

    #[Computed]
    public function previewTaxTotal(): float
    {
        $taxRate = (float) config('app.tax_rate', 0.18);

        return round($this->previewSubtotal * $taxRate, 2);
    }

    #[Computed]
    public function previewTotal(): float
    {
        return round($this->previewSubtotal + $this->previewTaxTotal, 2);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where('user_id', Auth::id()),
            ],
            'issue_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('user_id', Auth::id()),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function save(): void
    {
        $this->invoice->refresh();
        $this->authorize('update', $this->invoice);

        $validated = $this->validate();

        DB::transaction(function () use ($validated): void {
            $user = Auth::user();
            $taxRate = (float) config('app.tax_rate', 0.18);

            // Restore stock from previous draft items first
            foreach ($this->invoice->items()->get() as $oldItem) {
                if ($oldItem->product_id) {
                    $oldProduct = $user->products()->lockForUpdate()->find($oldItem->product_id);
                    $oldProduct?->increment('stock', (int) round((float) $oldItem->quantity));
                }
            }

            $requestedByProduct = [];
            foreach ($validated['items'] as $item) {
                $pid = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0) + $qty;
            }

            /** @var Collection<int, Product> $lockedProducts */
            $lockedProducts = $user->products()
                ->whereIn('id', array_keys($requestedByProduct))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($validated['items'] as $index => $item) {
                $pid = (int) $item['product_id'];
                $product = $lockedProducts->get($pid);

                if ($product === null || $product->stock < $requestedByProduct[$pid]) {
                    $available = $product?->stock ?? 0;
                    $name = $product?->name ?? 'el producto seleccionado';
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Stock insuficiente para {$name} (disponible: {$available}).",
                    ]);
                }
            }

            $preparedItems = [];
            $subtotal = 0.0;

            foreach ($validated['items'] as $item) {
                $pid = (int) $item['product_id'];
                /** @var Product $product */
                $product = $lockedProducts->get($pid);

                $quantity = (int) $item['quantity'];
                $unitPrice = round((float) $product->price, 2);
                $lineTotal = round($quantity * $unitPrice, 2);

                $subtotal = round($subtotal + $lineTotal, 2);

                $product->decrement('stock', $quantity);

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $taxTotal = round($subtotal * $taxRate, 2);
            $total = round($subtotal + $taxTotal, 2);

            $amountPaid = (float) $this->invoice->amount_paid;
            $paymentStatus = $amountPaid >= $total && $total > 0
                ? Invoice::PAYMENT_PAID
                : Invoice::PAYMENT_PENDING;

            $this->invoice->update([
                'client_id' => (int) $validated['client_id'],
                'issue_date' => $validated['issue_date'],
                'payment_status' => $paymentStatus,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
            ]);

            $this->invoice->items()->delete();
            $this->invoice->items()->createMany($preparedItems);
        });

        Flux::toast(variant: 'success', text: 'Factura y stock actualizados correctamente.');

        $this->redirect(route('invoices.show', $this->invoice), navigate: true);
    }
}; ?>

<div class="mx-auto flex w-full min-w-0 max-w-7xl flex-1 flex-col gap-6" x-data="{ productFilter: '' }">
    <x-ui.page-header
        :title="'Editar Comprobante ' . $invoice->number"
        description="Modifica los productos o cantidades del borrador; el stock de almacén se reajustará automáticamente."
        badge="Borrador editable"
        badgeColor="zinc"
    >
        <flux:button :href="route('invoices.show', $invoice)" variant="ghost" icon="arrow-left" wire:navigate>
            Volver al detalle
        </flux:button>
    </x-ui.page-header>

    @php
        $productsById = $this->availableProducts->keyBy('id');
        $alreadyPaid = (float) $invoice->amount_paid;
        $estimatedPending = max(0.0, round($this->previewTotal - $alreadyPaid, 2));
    @endphp

    <form wire:submit="save" class="grid min-w-0 items-start gap-6 xl:grid-cols-12">
        <div class="min-w-0 space-y-6 xl:col-span-8">
            <div class="rounded-xl border border-zinc-200/90 bg-white p-5 shadow-2xs sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-5 flex items-center gap-2.5 border-b border-zinc-100 pb-3.5 dark:border-zinc-800">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <flux:icon.user-circle variant="outline" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Datos del Cliente y Emisión</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Actualiza el cliente asignado o la fecha del comprobante</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="min-w-0">
                        <flux:select wire:model="client_id" label="Cliente (RUC / DNI)" required data-test="invoice-client-select">
                            <option value="">Selecciona un cliente...</option>
                            @foreach ($this->clients as $client)
                                <option value="{{ $client->id }}">
                                    {{ $client->name }}{{ $client->tax_id ? ' (' . $client->tax_id . ')' : '' }}
                                </option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div class="min-w-0">
                        <flux:input wire:model="issue_date" type="date" label="Fecha de emisión" required data-test="invoice-issue-date" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-zinc-200/90 bg-white p-5 shadow-2xs sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-5 flex flex-col gap-3 border-b border-zinc-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                            <flux:icon.cube variant="outline" class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Líneas de Productos</h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Modifica, añade o quita materiales del inventario</p>
                        </div>
                    </div>

                    <flux:button type="button" variant="filled" size="sm" icon="plus" class="min-h-11 w-full shrink-0 justify-center sm:min-h-8 sm:w-auto" wire:click="addItem" data-test="add-item-button">
                        Añadir producto
                    </flux:button>
                </div>

                <div class="mb-5 rounded-lg border border-zinc-200/80 bg-zinc-50/70 p-3.5 dark:border-zinc-800 dark:bg-zinc-800/40">
                    <flux:input
                        x-model="productFilter"
                        icon="magnifying-glass"
                        placeholder="Filtrar opciones del selector por nombre o SKU..."
                    />
                </div>

                <div class="space-y-4">
                    @foreach ($items as $index => $item)
                        @php
                            $selectedProduct = $productsById->get((int) ($item['product_id'] ?? 0));
                            $rowQty = is_numeric($item['quantity'] ?? null) ? (int) $item['quantity'] : 0;
                            $rowPrice = $selectedProduct ? (float) $selectedProduct->price : (float) ($item['unit_price'] ?? 0);
                            $rowTotal = round($rowQty * $rowPrice, 2);
                        @endphp
                        <div wire:key="edit-item-{{ $index }}" class="rounded-xl border border-zinc-200/90 bg-zinc-50/40 p-4 transition-colors hover:border-zinc-300 sm:p-5 dark:border-zinc-800 dark:bg-zinc-800/30 dark:hover:border-zinc-700">
                            <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-600 dark:text-zinc-300">
                                    <span class="flex size-6 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                        {{ $index + 1 }}
                                    </span>
                                    <span>Línea de producto</span>
                                </span>

                                @if ($selectedProduct)
                                    <x-ui.stock-badge :stock="$selectedProduct->stock" :unit="$selectedProduct->unit" />
                                @endif
                            </div>

                            <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-12">
                                <div class="min-w-0 md:col-span-5">
                                    <flux:select
                                        wire:model.live="items.{{ $index }}.product_id"
                                        label="Material / Producto"
                                        required
                                    >
                                        <option value="">Selecciona un producto...</option>
                                        @foreach ($this->availableProducts as $product)
                                            <option
                                                value="{{ $product->id }}"
                                                x-show="productFilter === '' || '{{ strtolower(addslashes($product->name . ' ' . ($product->sku ?? ''))) }}'.includes(productFilter.toLowerCase()) || '{{ $product->id }}' == '{{ $item['product_id'] ?? '' }}'"
                                            >
                                                {{ $product->name }} - S/ {{ number_format((float) $product->price, 2, '.', ',') }} (Stock: {{ $product->stock }} {{ $product->unit }})
                                            </option>
                                        @endforeach
                                    </flux:select>
                                </div>

                                <div class="grid grid-cols-2 gap-3 md:col-span-4">
                                    <div class="min-w-0">
                                        <flux:input
                                            wire:model.live="items.{{ $index }}.quantity"
                                            type="number"
                                            step="1"
                                            min="1"
                                            label="Cantidad"
                                            required
                                        />
                                    </div>

                                    <div class="min-w-0">
                                        <span class="mb-1.5 block truncate text-xs font-semibold tracking-tight text-zinc-700 dark:text-zinc-300">Precio unit.</span>
                                        <div class="flex min-h-11 items-center justify-end rounded-lg border border-zinc-200/80 bg-white px-3 text-right text-sm font-medium whitespace-nowrap tabular-nums text-zinc-700 sm:min-h-10 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                                            S/&nbsp;{{ number_format($rowPrice, 2, '.', ',') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="min-w-0 md:col-span-3">
                                    <div class="flex items-end justify-between gap-2 md:items-start">
                                        <div class="min-w-0 flex-1">
                                            <span class="mb-1.5 block truncate text-xs font-semibold tracking-tight text-zinc-700 dark:text-zinc-300">Subtotal línea</span>
                                            <div class="flex min-h-11 items-center justify-end rounded-lg border border-zinc-200/80 bg-white px-3 text-right text-sm font-bold whitespace-nowrap tabular-nums text-zinc-900 sm:min-h-10 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
                                                S/&nbsp;{{ number_format($rowTotal, 2, '.', ',') }}
                                            </div>
                                        </div>

                                        <div class="shrink-0 md:pt-6">
                                            <flux:button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                icon="trash"
                                                class="min-h-11 min-w-11 justify-center text-red-600 hover:bg-red-50 hover:text-red-700 sm:min-h-10 sm:min-w-9 dark:text-red-400 dark:hover:bg-red-950/40"
                                                wire:click="removeItem({{ $index }})"
                                                :disabled="count($items) <= 1"
                                                data-test="remove-item-{{ $index }}"
                                                aria-label="Quitar línea"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Columna Derecha / Bloque Final en Móvil y Tablet: Resumen de Facturación Destacado -->
        <div class="min-w-0 xl:col-span-4 xl:sticky xl:top-6">
            <div class="overflow-hidden rounded-2xl border-2 border-indigo-200/90 bg-indigo-50/40 shadow-sm xl:rounded-xl xl:border xl:border-zinc-200/90 xl:bg-white xl:shadow-xs dark:border-indigo-800/70 dark:bg-indigo-950/30 xl:dark:border-zinc-800 xl:dark:bg-zinc-900">
                <div class="border-b border-indigo-200/70 bg-indigo-100/50 px-5 py-4 sm:px-6 xl:border-zinc-200/80 xl:bg-zinc-50/80 dark:border-indigo-900/60 dark:bg-indigo-950/50 xl:dark:border-zinc-800 xl:dark:bg-zinc-800/50">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-zinc-900 xl:text-sm xl:font-semibold dark:text-white">Resumen Actualizado</h2>
                        <span class="font-mono text-xs font-semibold text-indigo-600 dark:text-indigo-400">{{ $invoice->number }}</span>
                    </div>
                    <p class="mt-0.5 text-xs text-zinc-600 xl:text-zinc-500 dark:text-zinc-400">
                        Recálculo automático en servidor
                    </p>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <div class="space-y-2.5 rounded-xl border border-zinc-200/80 bg-white p-4 text-sm xl:rounded-none xl:border-0 xl:bg-transparent xl:p-0 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center justify-between gap-2 text-zinc-600 dark:text-zinc-400">
                            <span>Subtotal estimado</span>
                            <span class="text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white">
                                S/&nbsp;{{ number_format($this->previewSubtotal, 2, '.', ',') }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-zinc-600 dark:text-zinc-400">
                            <span>IGV ({{ (int) round(config('app.tax_rate', 0.18) * 100) }}%)</span>
                            <span class="text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white">
                                S/&nbsp;{{ number_format($this->previewTaxTotal, 2, '.', ',') }}
                            </span>
                        </div>
                    </div>

                    <div class="rounded-xl border border-indigo-300/80 bg-indigo-600 p-4 text-white shadow-xs xl:border-indigo-200/80 xl:bg-indigo-50/70 xl:text-indigo-950 xl:shadow-none dark:border-indigo-500/40 dark:bg-indigo-600 xl:dark:border-indigo-900/60 xl:dark:bg-indigo-950/50 xl:dark:text-white">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-100 xl:text-indigo-700 xl:dark:text-indigo-300">
                                Nuevo Total
                            </span>
                            <span class="text-right text-2xl font-bold tracking-tight whitespace-nowrap tabular-nums">
                                S/&nbsp;{{ number_format($this->previewTotal, 2, '.', ',') }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2 rounded-xl border border-zinc-200/80 bg-white p-4 text-xs xl:bg-zinc-50/70 dark:border-zinc-800 dark:bg-zinc-900 xl:dark:bg-zinc-800/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-zinc-500 dark:text-zinc-400">Abonos previos:</span>
                            <span class="text-right font-semibold whitespace-nowrap tabular-nums text-emerald-600 dark:text-emerald-400">
                                S/&nbsp;{{ number_format($alreadyPaid, 2, '.', ',') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 border-t border-zinc-200/70 pt-2 dark:border-zinc-700/70">
                            <span class="font-semibold text-zinc-700 dark:text-zinc-300">Saldo Fiado resultante:</span>
                            <span class="text-right text-sm font-bold whitespace-nowrap tabular-nums {{ $estimatedPending > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-500' }}">
                                S/&nbsp;{{ number_format($estimatedPending, 2, '.', ',') }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-2">
                        <flux:button type="submit" variant="primary" icon="check" class="min-h-12 w-full justify-center text-base font-semibold xl:min-h-10 xl:text-sm" data-test="update-invoice-button">
                            Guardar cambios
                        </flux:button>

                        <flux:button :href="route('invoices.show', $invoice)" variant="ghost" class="min-h-11 w-full justify-center xl:min-h-9" wire:navigate>
                            Cancelar
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
