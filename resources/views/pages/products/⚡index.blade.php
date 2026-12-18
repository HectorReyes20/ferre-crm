<?php

use App\Models\Product;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Inventario de Productos')] class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: false)]
    public bool $lowStockOnly = false;

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingProductId = null;

    public ?int $deletingProductId = null;

    public string $name = '';

    public ?string $sku = null;

    public string|float|int $price = '';

    public int|string $stock = 0;

    public string $unit = 'unidad';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLowStockOnly(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:40'],
        ];
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset(['editingProductId', 'name', 'sku', 'price', 'stock']);
        $this->unit = 'unidad';
        $this->stock = 0;
        $this->showFormModal = true;
    }

    public function edit(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $this->authorize('update', $product);

        $this->resetValidation();
        $this->editingProductId = $product->id;
        $this->name = $product->name;
        $this->sku = $product->sku;
        $this->price = (float) $product->price;
        $this->stock = $product->stock;
        $this->unit = $product->unit;
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $payload = [
            'name' => trim($validated['name']),
            'sku' => ($validated['sku'] ?? '') !== '' ? trim((string) $validated['sku']) : null,
            'price' => round((float) $validated['price'], 2),
            'stock' => (int) $validated['stock'],
            'unit' => trim($validated['unit']),
        ];

        if ($this->editingProductId !== null) {
            $product = Product::findOrFail($this->editingProductId);
            $this->authorize('update', $product);
            $product->update($payload);
            Flux::toast(variant: 'success', text: 'Producto actualizado correctamente.');
        } else {
            Auth::user()->products()->create($payload);
            Flux::toast(variant: 'success', text: 'Producto registrado en inventario.');
        }

        $this->showFormModal = false;
        $this->reset(['editingProductId', 'name', 'sku', 'price', 'stock']);
        $this->unit = 'unidad';
    }

    public function confirmDelete(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $this->authorize('delete', $product);

        $this->deletingProductId = $product->id;
        $this->showDeleteModal = true;
    }

    public function delete(?int $productId = null): void
    {
        $targetId = $productId ?? $this->deletingProductId;
        if ($targetId === null) {
            return;
        }

        $product = Product::findOrFail($targetId);
        $this->authorize('delete', $product);

        $product->delete();

        $this->showDeleteModal = false;
        $this->deletingProductId = null;

        Flux::toast(variant: 'success', text: 'Producto eliminado del inventario.');
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Auth::user()
            ->products()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery
                        ->whereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('sku', "%{$search}%", caseSensitive: false);
                });
            })
            ->when($this->lowStockOnly, function (Builder $query): void {
                $query->where('stock', '<', 5);
            })
            ->orderBy('name')
            ->paginate(10);
    }
}; ?>

<div class="mx-auto flex h-full w-full min-w-0 max-w-7xl flex-1 flex-col gap-6">
    <x-ui.page-header
        title="Inventario de Ferretería"
        description="Catálogo de materiales, herramientas, precios de venta en Soles (S/) y control de existencias."
    >
        <flux:button variant="primary" icon="plus" class="min-h-11 justify-center sm:min-h-9" wire:click="openCreateModal" data-test="create-product-button">
            Nuevo producto
        </flux:button>
    </x-ui.page-header>

    <div class="flex flex-col gap-3.5 rounded-xl border border-zinc-200/90 bg-white p-4 shadow-2xs lg:flex-row lg:items-center lg:justify-between dark:border-zinc-800 dark:bg-zinc-900">
        <div class="w-full min-w-0 lg:max-w-md">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Buscar material por nombre o código SKU..."
                clearable
                data-test="search-products-input"
            />
        </div>

        <div class="flex min-h-11 shrink-0 items-center gap-3 rounded-lg border border-zinc-200/80 bg-zinc-50/70 px-3.5 py-2.5 lg:min-h-0 lg:py-2 dark:border-zinc-800 dark:bg-zinc-800/50">
            <flux:checkbox wire:model.live="lowStockOnly" label="Mostrar solo alertas de reposición (< 5 unid.)" data-test="filter-low-stock" />
        </div>
    </div>

    <!-- Vista móvil: Tarjetas apiladas (< 768px) -->
    <div wire:loading.class="opacity-60" class="grid grid-cols-1 gap-4 transition-opacity md:hidden">
        @forelse ($this->products as $product)
            <div wire:key="product-card-{{ $product->id }}" class="flex flex-col gap-4 rounded-xl border border-zinc-200/90 bg-white p-5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                <div class="space-y-2">
                    <h2 class="line-clamp-2 text-base font-bold leading-snug break-words text-zinc-900 dark:text-white">
                        {{ $product->name }}
                    </h2>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                            <span class="rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ $product->sku ?? 'SIN-SKU' }}
                            </span>
                            <span class="capitalize">Unidad: {{ $product->unit }}</span>
                        </div>

                        <x-ui.stock-badge :stock="$product->stock" :unit="$product->unit" />
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 rounded-xl border border-zinc-100 bg-zinc-50/80 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-800/50">
                    <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                        Precio unitario ({{ $product->unit }})
                    </span>
                    <span class="text-right text-lg font-bold whitespace-nowrap tabular-nums text-zinc-900 dark:text-white">
                        S/&nbsp;{{ number_format((float) $product->price, 2, '.', ',') }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2.5 border-t border-zinc-100 pt-3.5 dark:border-zinc-800">
                    <flux:button variant="filled" icon="pencil-square" class="min-h-11 w-full justify-center" wire:click="edit({{ $product->id }})">
                        Editar
                    </flux:button>
                    <flux:button variant="danger" icon="trash" class="min-h-11 w-full justify-center" wire:click="confirmDelete({{ $product->id }})">
                        Borrar
                    </flux:button>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-zinc-200/90 bg-white shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                <x-ui.empty-state
                    icon="cube"
                    title="No se encontraron productos"
                    description="No hay materiales que coincidan con tu búsqueda o filtro actual."
                >
                    <flux:button variant="primary" icon="plus" class="min-h-11 w-full justify-center sm:w-auto" wire:click="openCreateModal">
                        Agregar producto
                    </flux:button>
                </x-ui.empty-state>
            </div>
        @endforelse
    </div>

    <!-- Vista tablet y escritorio: Tabla (>= 768px) -->
    <div wire:loading.class="opacity-60" class="hidden w-full min-w-0 max-w-full overflow-hidden rounded-xl border border-zinc-200/90 bg-white shadow-2xs transition-opacity md:block dark:border-zinc-800 dark:bg-zinc-900">
        <div class="w-full overflow-x-auto overscroll-x-contain">
            <table class="min-w-full divide-y divide-zinc-200/80 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/80 dark:bg-zinc-800/40">
                    <tr>
                        <th class="py-3.5 ps-4 pe-3 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:ps-6 dark:text-zinc-400">Código SKU</th>
                        <th class="px-3.5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 xl:px-5 dark:text-zinc-400">Material / Producto</th>
                        <th class="px-3.5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Presentación</th>
                        <th class="px-3.5 py-3.5 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Precio Unit. (S/)</th>
                        <th class="px-3.5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Estado de Stock</th>
                        <th class="py-3.5 ps-3 pe-4 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:pe-6 dark:text-zinc-400">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                    @forelse ($this->products as $product)
                        <tr wire:key="product-row-{{ $product->id }}" class="ferre-row-hover hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40">
                            <td class="py-3.5 ps-4 pe-3 whitespace-nowrap xl:ps-6">
                                <span class="inline-flex rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                    {{ $product->sku ?? 'SIN-SKU' }}
                                </span>
                            </td>
                            <td class="min-w-[180px] max-w-[280px] px-3.5 py-3.5 xl:max-w-[340px] xl:px-5">
                                <div class="line-clamp-2 font-semibold leading-snug break-words text-zinc-900 dark:text-white">
                                    {{ $product->name }}
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap xl:px-5">
                                <span class="inline-flex items-center rounded-md border border-zinc-200/80 bg-zinc-50 px-2 py-0.5 text-xs font-medium capitalize text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300">
                                    {{ $product->unit }}
                                </span>
                            </td>
                            <td class="px-3.5 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums text-zinc-900 xl:px-5 dark:text-white">
                                <span class="inline-block whitespace-nowrap">S/&nbsp;{{ number_format((float) $product->price, 2, '.', ',') }}</span>
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap xl:px-5">
                                <x-ui.stock-badge :stock="$product->stock" :unit="$product->unit" />
                            </td>
                            <td class="py-3.5 ps-3 pe-4 text-right whitespace-nowrap xl:pe-6">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit({{ $product->id }})" data-test="edit-product-{{ $product->id }}">
                                        Editar
                                    </flux:button>
                                    <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/40" wire:click="confirmDelete({{ $product->id }})" data-test="delete-product-{{ $product->id }}">
                                        Borrar
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-ui.empty-state
                                    icon="cube"
                                    title="No se encontraron productos"
                                    description="No hay materiales que coincidan con tu búsqueda o filtro actual."
                                >
                                    <flux:button variant="primary" size="sm" icon="plus" wire:click="openCreateModal">
                                        Agregar producto
                                    </flux:button>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($this->products->hasPages())
        <div class="rounded-xl border border-zinc-200/90 bg-white px-4 py-3.5 shadow-2xs sm:px-6 dark:border-zinc-800 dark:bg-zinc-900">
            {{ $this->products->links() }}
        </div>
    @endif

    <flux:modal wire:model.self="showFormModal" class="max-w-lg w-full">
        <form wire:submit="save" class="space-y-5">
            <div class="border-b border-zinc-200/80 pb-4 dark:border-zinc-800">
                <flux:heading size="lg">
                    {{ $editingProductId ? 'Editar producto de inventario' : 'Nuevo producto de ferretería' }}
                </flux:heading>
                <flux:subheading>
                    Registra el precio unitario en Soles (S/), la unidad de despacho y el stock físico en almacén.
                </flux:subheading>
            </div>

            <flux:input
                wire:model="name"
                label="Nombre comercial del producto"
                placeholder="Ej. Cemento Sol Tipo I 42.5kg"
                required
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="sku"
                    label="Código SKU / Referencia"
                    placeholder="Ej. CEM-SOL-425"
                    maxlength="60"
                />

                <flux:select wire:model="unit" label="Unidad de despacho" required>
                    <option value="unidad">Unidad</option>
                    <option value="bolsa">Bolsa</option>
                    <option value="kilo">Kilo (kg)</option>
                    <option value="varilla">Varilla</option>
                    <option value="metro">Metro</option>
                    <option value="galón">Galón</option>
                    <option value="caja">Caja</option>
                    <option value="rollo">Rollo</option>
                    <option value="millar">Millar</option>
                </flux:select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="price"
                    type="number"
                    step="0.01"
                    min="0"
                    label="Precio de venta (S/)"
                    placeholder="0.00"
                    required
                />

                <flux:input
                    wire:model="stock"
                    type="number"
                    step="1"
                    min="0"
                    label="Stock físico disponible"
                    required
                />
            </div>

            <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-200/80 pt-4 sm:flex-row sm:items-center sm:justify-end dark:border-zinc-800">
                <flux:button type="button" variant="ghost" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="$set('showFormModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" data-test="save-product-button">
                    Guardar producto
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
                <div>
                    <flux:heading size="lg">¿Eliminar producto del inventario?</flux:heading>
                    <flux:subheading class="mt-1">
                        Esta acción retirará el producto del catálogo de ventas de forma permanente.
                    </flux:subheading>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-200/80 pt-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                <flux:button type="button" variant="ghost" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="$set('showDeleteModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="button" variant="danger" icon="trash" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="delete" data-test="confirm-delete-product-button">
                    Sí, eliminar
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
