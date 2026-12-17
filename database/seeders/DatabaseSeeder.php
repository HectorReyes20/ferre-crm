<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Usuario Demo',
            'email' => 'demo@example.com',
            'company_name' => 'Ferretería Demo',
            'company_ruc' => 'DEMO-RUC-001',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $clientsData = [
            [
                'name' => 'Cliente Demo 01 S.A.C.',
                'email' => 'cliente01@example.com',
                'tax_id' => 'DEMO-ID-001',
                'address' => 'Av. Ejemplo 101, Distrito Demo',
            ],
            [
                'name' => 'Cliente Demo 02 (Obra)',
                'email' => 'cliente02@example.com',
                'tax_id' => 'DEMO-ID-002',
                'address' => 'Jr. Muestra 202, Distrito Demo',
            ],
            [
                'name' => 'Cliente Demo 03 S.A.',
                'email' => 'cliente03@example.com',
                'tax_id' => 'DEMO-ID-003',
                'address' => 'Calle Ficticia 303, Distrito Demo',
            ],
            [
                'name' => 'Cliente Demo 04 E.I.R.L.',
                'email' => 'cliente04@example.com',
                'tax_id' => 'DEMO-ID-004',
                'address' => 'Av. Prueba 404, Distrito Demo',
            ],
            [
                'name' => 'Cliente Demo 05 S.A.C.',
                'email' => 'cliente05@example.com',
                'tax_id' => 'DEMO-ID-005',
                'address' => 'Pasaje Demo 505, Distrito Demo',
            ],
        ];

        $clients = collect($clientsData)->map(
            fn (array $data) => $user->clients()->create($data)
        );

        $productsData = [
            [
                'name' => 'Cemento Sol Tipo I 42.5kg',
                'sku' => 'CEM-SOL-425',
                'price' => 29.50,
                'stock' => 180,
                'unit' => 'bolsa',
            ],
            [
                'name' => 'Fierro Corrugado Aceros Arequipa 1/2" x 9m',
                'sku' => 'FIE-AA-12',
                'price' => 38.00,
                'stock' => 95,
                'unit' => 'varilla',
            ],
            [
                'name' => 'Tubo PVC SAP Pavco 4" x 3m Desagüe',
                'sku' => 'TUB-PVC-4',
                'price' => 45.00,
                'stock' => 40,
                'unit' => 'unidad',
            ],
            [
                'name' => 'Ladrillo King Kong 18 Huecos Lark (Millar)',
                'sku' => 'LAD-KK-18',
                'price' => 850.00,
                'stock' => 12,
                'unit' => 'millar',
            ],
            [
                'name' => 'Pintura Látex Vencedor Supermate Blanco 4L',
                'sku' => 'PIN-VEN-4L',
                'price' => 68.00,
                'stock' => 3, // Bajo stock (< 5)
                'unit' => 'galón',
            ],
            [
                'name' => 'Alambre Recocido Nº 16',
                'sku' => 'ALA-REC-16',
                'price' => 6.50,
                'stock' => 120,
                'unit' => 'kilo',
            ],
            [
                'name' => 'Clavos para Madera con Cabeza 3"',
                'sku' => 'CLA-MAD-3',
                'price' => 7.20,
                'stock' => 85,
                'unit' => 'kilo',
            ],
            [
                'name' => 'Disco de Corte Diamantado Bosch 4.5"',
                'sku' => 'DIS-BOS-45',
                'price' => 32.00,
                'stock' => 30,
                'unit' => 'unidad',
            ],
            [
                'name' => 'Pegamento para PVC Oatey Dorado 1/4 Galón',
                'sku' => 'PEG-OAT-14',
                'price' => 85.00,
                'stock' => 25,
                'unit' => 'unidad',
            ],
            [
                'name' => 'Carretilla Buggy Truper 5.5 ft³ Llanta Neumática',
                'sku' => 'CAR-TRU-55',
                'price' => 245.00,
                'stock' => 2, // Bajo stock (< 5)
                'unit' => 'unidad',
            ],
        ];

        /** @var Collection<int, Product> $products */
        $products = collect($productsData)->map(
            fn (array $data) => $user->products()->create($data)
        );

        $taxRate = (float) config('app.tax_rate', 0.18);
        $startOfMonth = now()->startOfMonth();

        $invoicesBlueprint = [
            [
                'client_index' => 0,
                'status' => Invoice::STATUS_PAID,
                'payment_status' => Invoice::PAYMENT_PAID,
                'paid_ratio' => 1.0,
                'issue_date' => $startOfMonth->copy()->addDays(1)->toDateString(),
                'items' => [
                    ['product_index' => 0, 'quantity' => 50], // 50 bolsas de Cemento Sol
                    ['product_index' => 1, 'quantity' => 30], // 30 varillas de Fierro 1/2
                ],
            ],
            [
                'client_index' => 1,
                'status' => Invoice::STATUS_SENT,
                'payment_status' => Invoice::PAYMENT_PENDING,
                'paid_ratio' => 0.4, // Fiado con abono parcial del 40%
                'issue_date' => $startOfMonth->copy()->addDays(3)->toDateString(),
                'items' => [
                    ['product_index' => 0, 'quantity' => 20],
                    ['product_index' => 5, 'quantity' => 10],
                    ['product_index' => 6, 'quantity' => 10],
                ],
            ],
            [
                'client_index' => 2,
                'status' => Invoice::STATUS_SENT,
                'payment_status' => Invoice::PAYMENT_PENDING,
                'paid_ratio' => 0.0, // Fiado sin abonos aún
                'issue_date' => $startOfMonth->copy()->addDays(5)->toDateString(),
                'items' => [
                    ['product_index' => 3, 'quantity' => 2], // 2 millares de ladrillo
                    ['product_index' => 0, 'quantity' => 30],
                ],
            ],
            [
                'client_index' => 3,
                'status' => Invoice::STATUS_PAID,
                'payment_status' => Invoice::PAYMENT_PAID,
                'paid_ratio' => 1.0,
                'issue_date' => $startOfMonth->copy()->addDays(7)->toDateString(),
                'items' => [
                    ['product_index' => 2, 'quantity' => 15],
                    ['product_index' => 8, 'quantity' => 4],
                ],
            ],
            [
                'client_index' => 4,
                'status' => Invoice::STATUS_DRAFT,
                'payment_status' => Invoice::PAYMENT_PENDING,
                'paid_ratio' => 0.0,
                'issue_date' => $startOfMonth->copy()->addDays(9)->toDateString(),
                'items' => [
                    ['product_index' => 9, 'quantity' => 2],
                    ['product_index' => 7, 'quantity' => 5],
                ],
            ],
            [
                'client_index' => 0,
                'status' => Invoice::STATUS_SENT,
                'payment_status' => Invoice::PAYMENT_PENDING,
                'paid_ratio' => 0.5, // Fiado con 50% abonado
                'issue_date' => $startOfMonth->copy()->addDays(11)->toDateString(),
                'items' => [
                    ['product_index' => 1, 'quantity' => 40],
                    ['product_index' => 5, 'quantity' => 20],
                ],
            ],
            [
                'client_index' => 1,
                'status' => Invoice::STATUS_DRAFT,
                'payment_status' => Invoice::PAYMENT_PENDING,
                'paid_ratio' => 0.0,
                'issue_date' => $startOfMonth->copy()->addDays(12)->toDateString(),
                'items' => [
                    ['product_index' => 4, 'quantity' => 6],
                    ['product_index' => 7, 'quantity' => 3],
                ],
            ],
            [
                'client_index' => 2,
                'status' => Invoice::STATUS_PAID,
                'payment_status' => Invoice::PAYMENT_PAID,
                'paid_ratio' => 1.0,
                'issue_date' => $startOfMonth->copy()->addDays(14)->toDateString(),
                'items' => [
                    ['product_index' => 0, 'quantity' => 25],
                ],
            ],
            [
                'client_index' => 3,
                'status' => Invoice::STATUS_PAID,
                'payment_status' => Invoice::PAYMENT_PAID,
                'paid_ratio' => 1.0,
                'issue_date' => $startOfMonth->copy()->subMonth()->addDays(10)->toDateString(),
                'items' => [
                    ['product_index' => 2, 'quantity' => 10],
                    ['product_index' => 6, 'quantity' => 15],
                ],
            ],
            [
                'client_index' => 4,
                'status' => Invoice::STATUS_DRAFT,
                'payment_status' => Invoice::PAYMENT_PENDING,
                'paid_ratio' => 0.25,
                'issue_date' => $startOfMonth->copy()->addDays(15)->toDateString(),
                'items' => [
                    ['product_index' => 3, 'quantity' => 1],
                    ['product_index' => 1, 'quantity' => 15],
                    ['product_index' => 8, 'quantity' => 2],
                ],
            ],
        ];

        foreach ($invoicesBlueprint as $index => $blueprint) {
            $preparedItems = [];
            $subtotal = 0.0;

            foreach ($blueprint['items'] as $item) {
                /** @var Product $product */
                $product = $products[$item['product_index']];
                $qty = (int) $item['quantity'];
                $price = round((float) $product->price, 2);
                $lineTotal = round($qty * $price, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => $lineTotal,
                ];
            }

            $taxTotal = round($subtotal * $taxRate, 2);
            $total = round($subtotal + $taxTotal, 2);
            $amountPaid = $blueprint['payment_status'] === Invoice::PAYMENT_PAID
                ? $total
                : round($total * (float) $blueprint['paid_ratio'], 2);

            $number = 'FAC-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

            /** @var Invoice $invoice */
            $invoice = $user->invoices()->create([
                'client_id' => $clients[$blueprint['client_index']]->id,
                'number' => $number,
                'issue_date' => $blueprint['issue_date'],
                'status' => $blueprint['status'],
                'payment_status' => $blueprint['payment_status'],
                'amount_paid' => $amountPaid,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
            ]);

            $invoice->items()->createMany($preparedItems);
        }
    }
}
