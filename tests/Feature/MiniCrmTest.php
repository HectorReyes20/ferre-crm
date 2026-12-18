<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MiniCrmTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_demo_user_products_clients_and_invoices(): void
    {
        $this->seed(DatabaseSeeder::class);

        $demoUser = User::where('email', 'demo@example.com')->first();

        $this->assertNotNull($demoUser);
        $this->assertSame(5, $demoUser->clients()->count());
        $this->assertSame(10, $demoUser->products()->count());
        $this->assertSame(10, $demoUser->invoices()->count());
        $this->assertGreaterThan(0, $demoUser->invoices()->where('payment_status', Invoice::PAYMENT_PENDING)->count());
        $this->assertGreaterThan(0, $demoUser->invoices()->where('payment_status', Invoice::PAYMENT_PAID)->count());
    }

    public function test_new_user_can_create_products_client_and_invoice_decrementing_stock_and_calculating_totals(): void
    {
        $this->assertEquals(0.18, config('app.tax_rate'));

        $user = User::factory()->create();
        $this->actingAs($user);

        // Create 3 products via Livewire CRUD
        Livewire::test('pages::products.index')
            ->set('name', 'Cemento Sol 42.5kg')
            ->set('sku', 'CEM-01')
            ->set('price', 30.00)
            ->set('stock', 50)
            ->set('unit', 'bolsa')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test('pages::products.index')
            ->set('name', 'Fierro Corrugado 1/2"')
            ->set('sku', 'FIE-12')
            ->set('price', 40.00)
            ->set('stock', 30)
            ->set('unit', 'varilla')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test('pages::products.index')
            ->set('name', 'Tubo PVC 4"')
            ->set('sku', 'TUB-04')
            ->set('price', 50.00)
            ->set('stock', 20)
            ->set('unit', 'unidad')
            ->call('save')
            ->assertHasNoErrors();

        $products = $user->products()->orderBy('id')->get();
        $this->assertCount(3, $products);

        // Create client
        Livewire::test('pages::clients.index')
            ->set('name', 'Cliente Demo S.A.C.')
            ->set('email', 'cliente.demo@example.com')
            ->set('tax_id', 'DEMO-ID-010')
            ->set('address', 'Av. Ejemplo 1200, Distrito Demo')
            ->call('save')
            ->assertHasNoErrors();

        $client = $user->clients()->firstOrFail();

        // Create invoice selecting the 3 products from inventory
        Livewire::test('pages::invoices.create')
            ->call('addItem')
            ->call('addItem')
            ->call('addItem')
            ->assertCount('items', 4)
            ->call('removeItem', 3)
            ->assertCount('items', 3)
            ->set('client_id', $client->id)
            ->set('issue_date', '2026-10-15')
            ->set('payment_status', Invoice::PAYMENT_PENDING)
            ->set('items.0.product_id', $products[0]->id)
            ->set('items.0.quantity', 10) // 10 * 30.00 = 300.00
            ->set('items.1.product_id', $products[1]->id)
            ->set('items.1.quantity', 5)  // 5 * 40.00 = 200.00
            ->set('items.2.product_id', $products[2]->id)
            ->set('items.2.quantity', 2)  // 2 * 50.00 = 100.00
            ->call('save')
            ->assertHasNoErrors();

        $invoice = $user->invoices()->with('items')->first();
        $this->assertNotNull($invoice);
        $this->assertSame('FAC-0001', $invoice->number);
        $this->assertSame(Invoice::STATUS_DRAFT, $invoice->status);
        $this->assertSame(Invoice::PAYMENT_PENDING, $invoice->payment_status);
        $this->assertEquals(0.00, (float) $invoice->amount_paid);
        $this->assertCount(3, $invoice->items);

        // Subtotal: 300 + 200 + 100 = 600.00
        // IGV (18%): 108.00
        // Total: 708.00
        $this->assertEquals(600.00, (float) $invoice->subtotal);
        $this->assertEquals(108.00, (float) $invoice->tax_total);
        $this->assertEquals(708.00, (float) $invoice->total);

        // Verify stock was decremented in database
        $this->assertSame(40, $products[0]->fresh()->stock); // 50 - 10
        $this->assertSame(25, $products[1]->fresh()->stock); // 30 - 5
        $this->assertSame(18, $products[2]->fresh()->stock); // 20 - 2
    }

    public function test_cannot_create_invoice_when_product_stock_is_insufficient(): void
    {
        $user = User::factory()->create();
        $client = $user->clients()->create(['name' => 'Cliente Obra']);
        $product = $user->products()->create([
            'name' => 'Carretilla Truper',
            'sku' => 'CAR-01',
            'price' => 250.00,
            'stock' => 3,
            'unit' => 'unidad',
        ]);

        $this->actingAs($user);

        Livewire::test('pages::invoices.create')
            ->set('client_id', $client->id)
            ->set('issue_date', now()->toDateString())
            ->set('items.0.product_id', $product->id)
            ->set('items.0.quantity', 5) // Exceeds stock of 3
            ->call('save')
            ->assertHasErrors(['items.0.quantity']);

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, $user->invoices()->count());
    }

    public function test_partial_payments_increase_amount_paid_and_automatically_mark_as_paid_when_complete(): void
    {
        $user = User::factory()->create();
        $client = $user->clients()->create(['name' => 'Maestro Juan']);

        /** @var Invoice $invoice */
        $invoice = $user->invoices()->create([
            'client_id' => $client->id,
            'number' => 'FAC-0001',
            'issue_date' => now()->toDateString(),
            'status' => Invoice::STATUS_SENT,
            'payment_status' => Invoice::PAYMENT_PENDING,
            'amount_paid' => 0.00,
            'subtotal' => 423.73,
            'tax_total' => 76.27,
            'total' => 500.00,
        ]);

        $this->actingAs($user);

        // First partial payment (abono) of S/ 200.00
        Livewire::test('pages::invoices.show', ['invoice' => $invoice])
            ->set('paymentAmount', 200.00)
            ->call('registerPayment')
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertEquals(200.00, (float) $invoice->amount_paid);
        $this->assertEquals(300.00, $invoice->pendingBalance());
        $this->assertSame(Invoice::PAYMENT_PENDING, $invoice->payment_status);

        // Second payment of S/ 300.00 covers the remaining balance -> payment_status becomes 'paid'
        Livewire::test('pages::invoices.show', ['invoice' => $invoice])
            ->set('paymentAmount', 300.00)
            ->call('registerPayment')
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertEquals(500.00, (float) $invoice->amount_paid);
        $this->assertEquals(0.00, $invoice->pendingBalance());
        $this->assertSame(Invoice::PAYMENT_PAID, $invoice->payment_status);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
    }

    public function test_user_a_cannot_view_edit_or_delete_user_b_products_clients_or_invoices(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        /** @var Client $clientB */
        $clientB = $userB->clients()->create([
            'name' => 'Cliente Privado B',
            'email' => 'privado@b.com',
        ]);

        /** @var Product $productB */
        $productB = $userB->products()->create([
            'name' => 'Producto Privado B',
            'price' => 100.00,
            'stock' => 20,
            'unit' => 'unidad',
        ]);

        /** @var Invoice $invoiceB */
        $invoiceB = $userB->invoices()->create([
            'client_id' => $clientB->id,
            'number' => 'FAC-0001',
            'issue_date' => now()->toDateString(),
            'status' => Invoice::STATUS_DRAFT,
            'payment_status' => Invoice::PAYMENT_PENDING,
            'amount_paid' => 0,
            'subtotal' => 100.00,
            'tax_total' => 18.00,
            'total' => 118.00,
        ]);

        $this->actingAs($userA);

        $this->get(route('invoices.show', $invoiceB))->assertForbidden();
        $this->get(route('invoices.edit', $invoiceB))->assertForbidden();
        $this->get(route('invoices.pdf', $invoiceB))->assertForbidden();

        // User A cannot use User B's client or product
        Livewire::test('pages::invoices.create')
            ->set('client_id', $clientB->id)
            ->set('issue_date', now()->toDateString())
            ->set('items', [
                ['product_id' => $productB->id, 'description' => 'Intento', 'quantity' => 1, 'unit_price' => 100],
            ])
            ->call('save')
            ->assertHasErrors(['client_id', 'items.0.product_id']);

        // User A cannot edit or delete User B's product
        Livewire::test('pages::products.index')
            ->call('edit', $productB->id)
            ->assertForbidden();

        Livewire::test('pages::products.index')
            ->call('delete', $productB->id)
            ->assertForbidden();
    }

    public function test_paid_and_sent_invoices_cannot_be_edited_or_deleted(): void
    {
        $user = User::factory()->create();
        $client = $user->clients()->create(['name' => 'Cliente Test']);

        /** @var Invoice $paidInvoice */
        $paidInvoice = $user->invoices()->create([
            'client_id' => $client->id,
            'number' => 'FAC-0001',
            'issue_date' => now()->toDateString(),
            'status' => Invoice::STATUS_PAID,
            'payment_status' => Invoice::PAYMENT_PAID,
            'amount_paid' => 590.00,
            'subtotal' => 500.00,
            'tax_total' => 90.00,
            'total' => 590.00,
        ]);

        $this->actingAs($user);

        $this->get(route('invoices.edit', $paidInvoice))->assertForbidden();

        Livewire::test('pages::invoices.show', ['invoice' => $paidInvoice])
            ->call('delete')
            ->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $paidInvoice->id]);
    }

    public function test_dashboard_metrics_include_total_fiado_and_low_stock_products(): void
    {
        $user = User::factory()->create();
        $client = $user->clients()->create(['name' => 'Cliente 1']);

        // 2 products with stock < 5 and 1 product with stock >= 5
        $user->products()->create(['name' => 'Pintura 4L', 'price' => 60, 'stock' => 2, 'unit' => 'galón']);
        $user->products()->create(['name' => 'Carretilla', 'price' => 240, 'stock' => 4, 'unit' => 'unidad']);
        $user->products()->create(['name' => 'Cemento Sol', 'price' => 29.50, 'stock' => 100, 'unit' => 'bolsa']);

        // Paid invoice (118.00)
        $user->invoices()->create([
            'client_id' => $client->id,
            'number' => 'FAC-0001',
            'issue_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'status' => Invoice::STATUS_PAID,
            'payment_status' => Invoice::PAYMENT_PAID,
            'amount_paid' => 118.00,
            'subtotal' => 100.00,
            'tax_total' => 18.00,
            'total' => 118.00,
        ]);

        // Pending (Fiado) invoice: total 500.00, paid 200.00 -> pending balance = 300.00
        $user->invoices()->create([
            'client_id' => $client->id,
            'number' => 'FAC-0002',
            'issue_date' => now()->startOfMonth()->addDays(4)->toDateString(),
            'status' => Invoice::STATUS_SENT,
            'payment_status' => Invoice::PAYMENT_PENDING,
            'amount_paid' => 200.00,
            'subtotal' => 423.73,
            'tax_total' => 76.27,
            'total' => 500.00,
        ]);

        $this->actingAs($user);

        $component = Livewire::test('pages::dashboard');

        $this->assertEquals(618.00, $component->get('billedThisMonth'));
        $this->assertEquals(300.00, $component->get('totalFiado'));
        $this->assertSame(2, $component->get('lowStockCount'));
        $this->assertSame(1, $component->get('clientsCount'));
    }

    public function test_authenticated_owner_can_download_invoice_pdf(): void
    {
        $user = User::factory()->create();
        $client = $user->clients()->create([
            'name' => 'Cliente Demo PDF S.A.C.',
            'tax_id' => 'DEMO-ID-020',
        ]);

        /** @var Invoice $invoice */
        $invoice = $user->invoices()->create([
            'client_id' => $client->id,
            'number' => 'FAC-0001',
            'issue_date' => now()->toDateString(),
            'status' => Invoice::STATUS_SENT,
            'payment_status' => Invoice::PAYMENT_PENDING,
            'amount_paid' => 500.00,
            'subtotal' => 1500.00,
            'tax_total' => 270.00,
            'total' => 1770.00,
        ]);

        $invoice->items()->create([
            'description' => 'Cemento Sol Tipo I 42.5kg',
            'quantity' => 50,
            'unit_price' => 30.00,
            'line_total' => 1500.00,
        ]);

        $this->actingAs($user);

        Livewire::test('pages::invoices.show', ['invoice' => $invoice])
            ->call('downloadPdf')
            ->assertFileDownloaded('Factura-FAC-0001.pdf');

        $response = $this->get(route('invoices.pdf', $invoice));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_can_update_company_name_ruc_and_logo_in_settings(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Usuario Demo',
            'company_name' => null,
        ]);

        $this->actingAs($user);

        // Before customization, default company name is Ferre-CRM and initials are FC
        $this->assertSame('Ferre-CRM', $user->companyDisplayName());
        $this->assertSame('FC', $user->companyInitials());

        $fakeLogo = UploadedFile::fake()->image('logo-ferreteria.png', 200, 200);

        Livewire::test('pages::settings.company')
            ->set('company_name', 'Ferretería Demo')
            ->set('company_ruc', 'DEMO-RUC-002')
            ->set('logo', $fakeLogo)
            ->call('saveCompanySettings')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('Ferretería Demo', $user->companyDisplayName());
        $this->assertSame('DEMO-RUC-002', $user->company_ruc);
        $this->assertSame('FD', $user->companyInitials());
        $this->assertNotNull($user->company_logo_path);
        Storage::disk('public')->assertExists($user->company_logo_path);

        // Sidebar on dashboard renders the custom company name and RUC
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ferretería Demo')
            ->assertSee('DEMO-RUC-002');
    }
}
