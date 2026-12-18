<?php

use App\Models\Client;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Clientes')] class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingClientId = null;

    public ?int $deletingClientId = null;

    public string $name = '';

    public ?string $email = null;

    public ?string $tax_id = null;

    public ?string $address = null;

    public function updatedSearch(): void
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
            'email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset(['editingClientId', 'name', 'email', 'tax_id', 'address']);
        $this->showFormModal = true;
    }

    public function edit(int $clientId): void
    {
        $client = Client::findOrFail($clientId);
        $this->authorize('update', $client);

        $this->resetValidation();
        $this->editingClientId = $client->id;
        $this->name = $client->name;
        $this->email = $client->email;
        $this->tax_id = $client->tax_id;
        $this->address = $client->address;
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $validated['email'] = $validated['email'] !== '' ? $validated['email'] : null;
        $validated['tax_id'] = $validated['tax_id'] !== '' ? $validated['tax_id'] : null;
        $validated['address'] = $validated['address'] !== '' ? $validated['address'] : null;

        if ($this->editingClientId !== null) {
            $client = Client::findOrFail($this->editingClientId);
            $this->authorize('update', $client);
            $client->update($validated);
            Flux::toast(variant: 'success', text: 'Cliente actualizado correctamente.');
        } else {
            Auth::user()->clients()->create($validated);
            Flux::toast(variant: 'success', text: 'Cliente creado correctamente.');
        }

        $this->showFormModal = false;
        $this->reset(['editingClientId', 'name', 'email', 'tax_id', 'address']);
    }

    public function confirmDelete(int $clientId): void
    {
        $client = Client::findOrFail($clientId);
        $this->authorize('delete', $client);

        $this->deletingClientId = $client->id;
        $this->showDeleteModal = true;
    }

    public function delete(?int $clientId = null): void
    {
        $targetId = $clientId ?? $this->deletingClientId;
        if ($targetId === null) {
            return;
        }

        $client = Client::findOrFail($targetId);
        $this->authorize('delete', $client);

        $client->delete();

        $this->showDeleteModal = false;
        $this->deletingClientId = null;

        Flux::toast(variant: 'success', text: 'Cliente eliminado correctamente.');
    }

    /**
     * @return LengthAwarePaginator<int, Client>
     */
    #[Computed]
    public function clients(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Auth::user()
            ->clients()
            ->withCount('invoices')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery
                        ->whereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('email', "%{$search}%", caseSensitive: false);
                });
            })
            ->orderBy('name')
            ->paginate(10);
    }
}; ?>

<div class="mx-auto flex h-full w-full min-w-0 max-w-7xl flex-1 flex-col gap-6">
    <x-ui.page-header
        title="Directorio de Clientes"
        description="Gestiona contratistas, constructoras y maestros de obra con registro de RUC / DNI."
    >
        <flux:button variant="primary" icon="plus" class="min-h-11 justify-center sm:min-h-9" wire:click="openCreateModal" data-test="create-client-button">
            Nuevo cliente
        </flux:button>
    </x-ui.page-header>

    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200/90 bg-white p-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900">
        <div class="w-full sm:max-w-md">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Buscar cliente por razón social, nombre o correo..."
                clearable
                data-test="search-clients-input"
            />
        </div>
    </div>

    <!-- Vista móvil: Tarjetas apiladas (< 768px) -->
    <div wire:loading.class="opacity-60" class="grid grid-cols-1 gap-4 transition-opacity md:hidden">
        @forelse ($this->clients as $client)
            <div wire:key="client-card-{{ $client->id }}" class="flex flex-col gap-3.5 rounded-xl border border-zinc-200/90 bg-white p-5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="line-clamp-2 text-base font-bold leading-snug break-words text-zinc-900 dark:text-white">
                            {{ $client->name }}
                        </h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                            <span>RUC / DNI:</span>
                            <span class="rounded-md bg-zinc-100 px-2 py-0.5 font-mono font-medium tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ $client->tax_id ?? 'No registrado' }}
                            </span>
                        </div>
                    </div>
                    <flux:badge color="zinc" size="sm">{{ $client->invoices_count }} comp.</flux:badge>
                </div>

                @if ($client->email || $client->address)
                    <div class="space-y-1.5 rounded-xl border border-zinc-100 bg-zinc-50/80 p-3.5 text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-800/50 dark:text-zinc-300">
                        @if ($client->email)
                            <div class="break-all">
                                <span class="font-medium text-zinc-500 dark:text-zinc-400">Correo:</span> {{ $client->email }}
                            </div>
                        @endif
                        @if ($client->address)
                            <div class="leading-relaxed break-words text-zinc-500 dark:text-zinc-400">
                                <span class="font-medium">Dirección:</span> {{ $client->address }}
                            </div>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2.5 border-t border-zinc-100 pt-3.5 dark:border-zinc-800">
                    <flux:button variant="filled" icon="pencil-square" class="min-h-11 w-full justify-center" wire:click="edit({{ $client->id }})">
                        Editar
                    </flux:button>
                    <flux:button variant="danger" icon="trash" class="min-h-11 w-full justify-center" wire:click="confirmDelete({{ $client->id }})">
                        Borrar
                    </flux:button>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-zinc-200/90 bg-white shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                <x-ui.empty-state
                    icon="users"
                    title="No se encontraron clientes"
                    description="Agrega clientes con su RUC o DNI para emitir facturas y controlar cuentas por cobrar."
                >
                    <flux:button variant="primary" icon="plus" class="min-h-11 w-full justify-center sm:w-auto" wire:click="openCreateModal">
                        Registrar cliente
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
                        <th class="py-3.5 ps-4 pe-3 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 xl:ps-6 dark:text-zinc-400">Nombre / Razón Social</th>
                        <th class="px-3.5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">RUC / DNI</th>
                        <th class="px-3.5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 xl:px-5 dark:text-zinc-400">Correo Electrónico</th>
                        <th class="px-3.5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-zinc-600 xl:px-5 dark:text-zinc-400">Dirección Fiscal</th>
                        <th class="px-3.5 py-3.5 text-center text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:px-5 dark:text-zinc-400">Comp.</th>
                        <th class="py-3.5 ps-3 pe-4 text-right text-xs font-semibold uppercase tracking-wide whitespace-nowrap text-zinc-600 xl:pe-6 dark:text-zinc-400">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                    @forelse ($this->clients as $client)
                        <tr wire:key="client-row-{{ $client->id }}" class="ferre-row-hover hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40">
                            <td class="min-w-[150px] max-w-[220px] py-3.5 ps-4 pe-3 xl:max-w-[260px] xl:ps-6">
                                <div class="line-clamp-2 font-semibold leading-snug break-words text-zinc-900 dark:text-white">
                                    {{ $client->name }}
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 whitespace-nowrap xl:px-5">
                                @if ($client->tax_id)
                                    <span class="inline-flex rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-xs font-medium tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                        {{ $client->tax_id }}
                                    </span>
                                @else
                                    <span class="text-xs text-zinc-400">Sin documento</span>
                                @endif
                            </td>
                            <td class="min-w-[140px] max-w-[200px] px-3.5 py-3.5 text-zinc-600 xl:max-w-[240px] xl:px-5 dark:text-zinc-300">
                                <div class="truncate" title="{{ $client->email ?? '' }}">
                                    {{ $client->email ?? 'Sin correo' }}
                                </div>
                            </td>
                            <td class="min-w-[150px] max-w-[230px] px-3.5 py-3.5 text-zinc-600 xl:max-w-[280px] xl:px-5 dark:text-zinc-300">
                                <div class="line-clamp-2 leading-snug break-words">
                                    {{ $client->address ?? 'Sin dirección' }}
                                </div>
                            </td>
                            <td class="px-3.5 py-3.5 text-center whitespace-nowrap tabular-nums xl:px-5">
                                <flux:badge color="zinc" size="sm">{{ $client->invoices_count }}</flux:badge>
                            </td>
                            <td class="py-3.5 ps-3 pe-4 text-right whitespace-nowrap xl:pe-6">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit({{ $client->id }})" data-test="edit-client-{{ $client->id }}">
                                        Editar
                                    </flux:button>
                                    <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/40" wire:click="confirmDelete({{ $client->id }})" data-test="delete-client-{{ $client->id }}">
                                        Borrar
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-ui.empty-state
                                    icon="users"
                                    title="No se encontraron clientes"
                                    description="Agrega clientes con su RUC o DNI para emitir facturas y controlar cuentas por cobrar."
                                >
                                    <flux:button variant="primary" size="sm" icon="plus" wire:click="openCreateModal">
                                        Registrar cliente
                                    </flux:button>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($this->clients->hasPages())
        <div class="rounded-xl border border-zinc-200/90 bg-white px-4 py-3.5 shadow-2xs sm:px-6 dark:border-zinc-800 dark:bg-zinc-900">
            {{ $this->clients->links() }}
        </div>
    @endif

    <flux:modal wire:model.self="showFormModal" class="max-w-lg w-full">
        <form wire:submit="save" class="space-y-5">
            <div class="border-b border-zinc-200/80 pb-4 dark:border-zinc-800">
                <flux:heading size="lg">
                    {{ $editingClientId ? 'Editar ficha de cliente' : 'Registrar nuevo cliente' }}
                </flux:heading>
                <flux:subheading>
                    Completa los datos fiscales (RUC / DNI) y de ubicación para la emisión de comprobantes.
                </flux:subheading>
            </div>

            <flux:input wire:model="name" label="Nombre completo o razón social" placeholder="Ej. Cliente Demo S.A.C." required />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="tax_id" label="RUC / DNI" placeholder="Ej. DEMO-ID-001" maxlength="30" />

                <flux:input wire:model="email" type="email" label="Correo electrónico" placeholder="cliente@example.com" />
            </div>

            <flux:input wire:model="address" label="Dirección fiscal o de obra" placeholder="Av. Ejemplo 101, Distrito Demo" />

            <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-200/80 pt-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                <flux:button type="button" variant="ghost" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="$set('showFormModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" data-test="save-client-button">
                    Guardar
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
                    <flux:heading size="lg">¿Eliminar cliente?</flux:heading>
                    <flux:subheading class="mt-1">
                        Esta acción eliminará al cliente y todos sus comprobantes asociados de forma permanente.
                    </flux:subheading>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-200/80 pt-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                <flux:button type="button" variant="ghost" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="$set('showDeleteModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="button" variant="danger" icon="trash" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" wire:click="delete" data-test="confirm-delete-client-button">
                    Sí, eliminar
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
