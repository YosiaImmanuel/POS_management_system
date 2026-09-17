<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Fase1DemoSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::first();
        $outlet = Outlet::first();
        $warehouse = Warehouse::first();

        if (!$org || !$outlet) {
            return;
        }

        // ─── 1. Payment Methods ─────────────────────────────────────────────
        PaymentMethod::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'CASH'],
            ['name' => 'Tunai (Cash)', 'is_cash' => true, 'requires_trace_number' => false, 'is_active' => true]
        );
        PaymentMethod::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'QRIS'],
            ['name' => 'QRIS Dinamis', 'is_cash' => false, 'requires_trace_number' => false, 'is_active' => true]
        );
        PaymentMethod::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'DEBIT_CARD'],
            ['name' => 'Kartu Debit EDC', 'is_cash' => false, 'requires_trace_number' => true, 'is_active' => true]
        );

        // ─── 2. Kategori Menu ───────────────────────────────────────────────
        $catMakanan = Category::firstOrCreate(
            ['organization_id' => $org->id, 'slug' => 'makanan-utama'],
            ['name' => 'Makanan Utama', 'code' => 'CAT-MKN', 'sort_order' => 1, 'is_active' => true]
        );

        $catMinuman = Category::firstOrCreate(
            ['organization_id' => $org->id, 'slug' => 'minuman-kopi'],
            ['name' => 'Minuman & Kopi', 'code' => 'CAT-MNM', 'sort_order' => 2, 'is_active' => true]
        );

        $catSnack = Category::firstOrCreate(
            ['organization_id' => $org->id, 'slug' => 'snack-cemilan'],
            ['name' => 'Snack & Cemilan', 'code' => 'CAT-SNK', 'sort_order' => 3, 'is_active' => true]
        );

        $catDessert = Category::firstOrCreate(
            ['organization_id' => $org->id, 'slug' => 'dessert'],
            ['name' => 'Dessert Manis', 'code' => 'CAT-DST', 'sort_order' => 4, 'is_active' => true]
        );

        // ─── 3. Modifier Groups & Options ────────────────────────────────────
        $modLevelPedas = ModifierGroup::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Level Pedas'],
            ['min_selection' => 1, 'max_selection' => 1, 'is_required' => true]
        );

        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modLevelPedas->id, 'name' => 'Level 0 - Tidak Pedas'],
            ['additional_price' => 0, 'additional_cost' => 0, 'is_default' => true, 'is_active' => true]
        );
        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modLevelPedas->id, 'name' => 'Level 1 - Sedang'],
            ['additional_price' => 0, 'additional_cost' => 0, 'is_default' => false, 'is_active' => true]
        );
        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modLevelPedas->id, 'name' => 'Level 2 - Pedas Gila'],
            ['additional_price' => 2000, 'additional_cost' => 500, 'is_default' => false, 'is_active' => true]
        );

        $modTopping = ModifierGroup::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Tambahan Topping'],
            ['min_selection' => 0, 'max_selection' => 3, 'is_required' => false]
        );

        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modTopping->id, 'name' => 'Telur Mata Sapi'],
            ['additional_price' => 5000, 'additional_cost' => 2500, 'is_default' => false, 'is_active' => true]
        );
        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modTopping->id, 'name' => 'Keju Melted'],
            ['additional_price' => 6000, 'additional_cost' => 3000, 'is_default' => false, 'is_active' => true]
        );

        $modSize = ModifierGroup::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'Ukuran Gelas'],
            ['min_selection' => 1, 'max_selection' => 1, 'is_required' => true]
        );

        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modSize->id, 'name' => 'Regular (16 oz)'],
            ['additional_price' => 0, 'additional_cost' => 0, 'is_default' => true, 'is_active' => true]
        );
        ModifierOption::firstOrCreate(
            ['modifier_group_id' => $modSize->id, 'name' => 'Large (22 oz)'],
            ['additional_price' => 5000, 'additional_cost' => 1500, 'is_default' => false, 'is_active' => true]
        );

        // ─── 4. Produk & Variasi ─────────────────────────────────────────────
        $demoProducts = [
            [
                'name' => 'Nasi Goreng Spesial Nusantara',
                'category_id' => $catMakanan->id,
                'sku' => 'MKN-NASGOR-01',
                'barcode' => '899123456001',
                'price' => 35000,
                'cost_price' => 18000,
                'description' => 'Nasi goreng dengan bumbu rempah pilihan, potongan ayam, sosis, dan acar segar.',
                'modifiers' => [$modLevelPedas->id, $modTopping->id],
            ],
            [
                'name' => 'Ayam Bakar Madu Pedas Manis',
                'category_id' => $catMakanan->id,
                'sku' => 'MKN-AYAMBKR-02',
                'barcode' => '899123456002',
                'price' => 42000,
                'cost_price' => 22000,
                'description' => 'Ayam pejantan bakar dengan olesan madu hutan dan sambal terasi khas.',
                'modifiers' => [$modLevelPedas->id],
            ],
            [
                'name' => 'Mie Goreng Seafood Komplit',
                'category_id' => $catMakanan->id,
                'sku' => 'MKN-MIESFD-03',
                'barcode' => '899123456003',
                'price' => 38000,
                'cost_price' => 20000,
                'description' => 'Mie kenyal ditumis dengan udang windu, cumi-cumi, dan bakso ikan.',
                'modifiers' => [$modLevelPedas->id, $modTopping->id],
            ],
            [
                'name' => 'Sate Ayam Madura (10 Tusuk)',
                'category_id' => $catMakanan->id,
                'sku' => 'MKN-SATE-04',
                'barcode' => '899123456004',
                'price' => 32000,
                'cost_price' => 17000,
                'description' => 'Sate daging ayam empuk dengan saus kacang gurih dan lontong.',
                'modifiers' => [$modLevelPedas->id],
            ],
            [
                'name' => 'Es Kopi Susu Gula Aren',
                'category_id' => $catMinuman->id,
                'sku' => 'MNM-KOPAREN-01',
                'barcode' => '899123456005',
                'price' => 22000,
                'cost_price' => 9000,
                'description' => 'Espresso Arabika premium dipadu susu segar dan gula aren organik.',
                'modifiers' => [$modSize->id],
            ],
            [
                'name' => 'Iced Lychee Tea Fresh',
                'category_id' => $catMinuman->id,
                'sku' => 'MNM-LYCHEE-02',
                'barcode' => '899123456006',
                'price' => 24000,
                'cost_price' => 8000,
                'description' => 'Teh hitam aromatik dengan sirup leci dan 2 buah leci utuh.',
                'modifiers' => [$modSize->id],
            ],
            [
                'name' => 'Matcha Latte Creamy',
                'category_id' => $catMinuman->id,
                'sku' => 'MNM-MATCHA-03',
                'barcode' => '899123456007',
                'price' => 28000,
                'cost_price' => 12000,
                'description' => 'Matcha Kyoto murni dengan steamed milk lembut.',
                'modifiers' => [$modSize->id],
            ],
            [
                'name' => 'French Fries Saus Tartar',
                'category_id' => $catSnack->id,
                'sku' => 'SNK-FRIES-01',
                'barcode' => '899123456008',
                'price' => 20000,
                'cost_price' => 8000,
                'description' => 'Kentang goreng renyah disajikan dengan saus tartar rumahan.',
                'modifiers' => [],
            ],
            [
                'name' => 'Pisang Goreng Karamel Keju',
                'category_id' => $catDessert->id,
                'sku' => 'DST-PISANG-01',
                'barcode' => '899123456009',
                'price' => 25000,
                'cost_price' => 9000,
                'description' => 'Pisang raja goreng krispi dengan taburan keju cheddar dan saus karamel.',
                'modifiers' => [],
            ],
        ];

        foreach ($demoProducts as $prodData) {
            $product = Product::firstOrCreate(
                ['organization_id' => $org->id, 'sku' => $prodData['sku']],
                [
                    'category_id' => $prodData['category_id'],
                    'name' => $prodData['name'],
                    'barcode' => $prodData['barcode'],
                    'type' => 'STANDARD',
                    'base_price' => $prodData['price'],
                    'base_cost' => $prodData['cost_price'],
                    'unit' => 'PORTION',
                    'description' => $prodData['description'],
                    'is_active' => true,
                ]
            );

            // Hubungkan modifiers
            if (!empty($prodData['modifiers'])) {
                $product->modifierGroups()->syncWithoutDetaching($prodData['modifiers']);
            }

            // Daftarkan ke Outlet Product
            OutletProduct::firstOrCreate(
                ['outlet_id' => $outlet->id, 'product_id' => $product->id],
                [
                    'custom_price' => $prodData['price'],
                    'is_available' => true,
                    'is_featured' => false,
                ]
            );

            // Stok di gudang
            if ($warehouse) {
                Stock::firstOrCreate(
                    ['warehouse_id' => $warehouse->id, 'product_id' => $product->id, 'variant_id' => null],
                    [
                        'quantity' => 100,
                        'reserved_quantity' => 0,
                        'min_stock_alert' => 10,
                    ]
                );
            }
        }

        // ─── 5. Pelanggan CRM Demo ───────────────────────────────────────────
        $demoCustomers = [
            ['code' => 'CUST-001', 'name' => 'Budi Pratama', 'phone' => '081299881122', 'email' => 'budi.pratama@gmail.com', 'gender' => 'MALE'],
            ['code' => 'CUST-002', 'name' => 'Dewi Anggraini', 'phone' => '081377665544', 'email' => 'dewi.ang@gmail.com', 'gender' => 'FEMALE'],
            ['code' => 'CUST-003', 'name' => 'Rian Setiawan', 'phone' => '085711223344', 'email' => 'rian.s@yahoo.com', 'gender' => 'MALE'],
        ];

        foreach ($demoCustomers as $cust) {
            Customer::firstOrCreate(
                ['organization_id' => $org->id, 'phone' => $cust['phone']],
                [
                    'customer_code' => $cust['code'],
                    'name' => $cust['name'],
                    'email' => $cust['email'],
                    'gender' => $cust['gender'],
                    'consent_data_privacy' => true,
                    'is_active' => true,
                ]
            );
        }
    }
}
