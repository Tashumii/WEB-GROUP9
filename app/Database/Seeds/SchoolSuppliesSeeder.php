<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeds example school-supplies data for the `ruzzel672` account.
 * Creates/finds a business, makes the user an active owner, and adds
 * example products, services, and a few sales. Non-destructive (additive).
 */
class SchoolSuppliesSeeder extends Seeder
{
    private const USERNAME       = 'ruzzel672';
    private const BUSINESS_NAME  = 'All School Supplies Examples';

    public function run()
    {
        $user = $this->db->table('users')->where('username', self::USERNAME)->get()->getRowArray();
        if (! $user) {
            throw new \RuntimeException('User not found: ' . self::USERNAME);
        }
        $userId = (int) $user['id'];

        // Find or create the business (exact name match).
        $business = $this->db->table('businesses')->where('name', self::BUSINESS_NAME)->get()->getRowArray();
        if ($business) {
            $businessId = (int) $business['id'];
        } else {
            $this->db->table('businesses')->insert(['name' => self::BUSINESS_NAME]);
            $businessId = (int) $this->db->insertID();
        }

        // Ensure active owner membership.
        $membership = $this->db->table('memberships')
            ->where('user_id', $userId)->where('business_id', $businessId)->get()->getRowArray();
        if ($membership) {
            $this->db->table('memberships')->where('id', (int) $membership['id'])
                ->update(['role' => 'owner', 'is_active' => 1]);
        } else {
            $this->db->table('memberships')->insert([
                'user_id' => $userId,
                'business_id' => $businessId,
                'role' => 'owner',
                'is_active' => 1,
                'created_by' => $userId,
            ]);
        }

        // Example school-supplies products (additive).
        $products = [
            ['name' => 'Pencil Set (12 pcs)', 'category' => 'Writing', 'price' => 45.00, 'stock_qty' => 120],
            ['name' => 'Ballpoint Pen (Blue)', 'category' => 'Writing', 'price' => 15.00, 'stock_qty' => 200],
            ['name' => 'Mechanical Pencil', 'category' => 'Writing', 'price' => 60.00, 'stock_qty' => 80],
            ['name' => 'Crayola Crayons (24 colors)', 'category' => 'Art', 'price' => 85.00, 'stock_qty' => 60],
            ['name' => 'Watercolor Set', 'category' => 'Art', 'price' => 120.00, 'stock_qty' => 45],
            ['name' => 'Sketchbook A5', 'category' => 'Art', 'price' => 95.00, 'stock_qty' => 70],
            ['name' => 'Notebook (Ruled)', 'category' => 'Paper', 'price' => 55.00, 'stock_qty' => 150],
            ['name' => 'Bond Paper A4 (ream)', 'category' => 'Paper', 'price' => 220.00, 'stock_qty' => 40],
            ['name' => 'Sticky Notes', 'category' => 'Paper', 'price' => 35.00, 'stock_qty' => 100],
            ['name' => 'Scissors', 'category' => 'Tools', 'price' => 75.00, 'stock_qty' => 55],
            ['name' => 'Glue Stick', 'category' => 'Tools', 'price' => 30.00, 'stock_qty' => 130],
            ['name' => 'Ruler 30cm', 'category' => 'Tools', 'price' => 25.00, 'stock_qty' => 100],
            ['name' => 'School Bag', 'category' => 'Bags', 'price' => 350.00, 'stock_qty' => 30],
            ['name' => 'Pencil Case', 'category' => 'Bags', 'price' => 110.00, 'stock_qty' => 60],
            ['name' => 'Binder Folder', 'category' => 'Organization', 'price' => 70.00, 'stock_qty' => 75],
            ['name' => 'Index Cards', 'category' => 'Paper', 'price' => 40.00, 'stock_qty' => 90],
        ];

        $insertedProductIds = [];
        foreach ($products as $p) {
            // skip if an identical name already exists in this business
            $exists = $this->db->table('products')
                ->where('business_id', $businessId)->where('name', $p['name'])->get()->getRowArray();
            if ($exists) {
                $insertedProductIds[] = (int) $exists['id'];
                continue;
            }
            $this->db->table('products')->insert([
                'business_id' => $businessId,
                'name' => $p['name'],
                'category' => $p['category'],
                'price' => $p['price'],
                'stock_qty' => $p['stock_qty'],
                'status' => 'active',
            ]);
            $insertedProductIds[] = (int) $this->db->insertID();
        }

        // Example services.
        $services = [
            ['name' => 'School Supplies Packing', 'charged_per' => 'Order', 'price' => 100.00, 'description' => 'Pack a starter kit for one student.'],
            ['name' => 'Lamination', 'charged_per' => 'Page', 'price' => 20.00, 'description' => 'Laminate documents or photos.'],
            ['name' => 'Bulk Order Delivery', 'charged_per' => 'Order', 'price' => 150.00, 'description' => 'Local delivery for school supply orders.'],
        ];
        $insertedServiceIds = [];
        foreach ($services as $s) {
            $exists = $this->db->table('services')
                ->where('business_id', $businessId)->where('name', $s['name'])->get()->getRowArray();
            if ($exists) {
                $insertedServiceIds[] = (int) $exists['id'];
                continue;
            }
            $this->db->table('services')->insert([
                'business_id' => $businessId,
                'name' => $s['name'],
                'charged_per' => $s['charged_per'],
                'price' => $s['price'],
                'description' => $s['description'],
                'status' => 'active',
            ]);
            $insertedServiceIds[] = (int) $this->db->insertID();
        }

        // A few example sales (only if this business has no sales yet).
        $existingSales = $this->db->table('sales')->where('business_id', $businessId)->countAllResults();
        if ($existingSales === 0) {
            $now = date('Y-m-d H:i:s');
            $productSales = [
                // [productIndex, quantity]
                [0, 2], [1, 5], [4, 1], [7, 1], [9, 3], [12, 1], [2, 1], [10, 4], [14, 2],
            ];
            $productMap = array_values($insertedProductIds);
            foreach ($productSales as $idx => [$pIndex, $qty]) {
                $pid = $productMap[$pIndex] ?? null;
                if (! $pid) {
                    continue;
                }
                $product = $this->db->table('products')->where('id', $pid)->get()->getRowArray();
                if (! $product) {
                    continue;
                }
                $unit = (float) $product['price'];
                // avoid insufficient stock in seed
                $qty = min($qty, (int) $product['stock_qty']);
                $total = round($qty * $unit, 2);
                $this->db->table('sales')->insert([
                    'business_id' => $businessId,
                    'recorded_by' => $userId,
                    'item_type' => 'product',
                    'item_id' => $pid,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'total' => $total,
                    'sold_at' => date('Y-m-d H:i:s', strtotime($now . " -{$idx} day")),
                ]);
                // reduce stock accordingly
                $this->db->table('products')->where('id', $pid)->set('stock_qty', 'stock_qty - ' . (int) $qty, false)->update();
            }
            // one service sale
            if (! empty($insertedServiceIds[1])) {
                $service = $this->db->table('services')->where('id', $insertedServiceIds[1])->get()->getRowArray();
                if ($service) {
                    $qty = 3;
                    $unit = (float) $service['price'];
                    $this->db->table('sales')->insert([
                        'business_id' => $businessId,
                        'recorded_by' => $userId,
                        'item_type' => 'service',
                        'item_id' => (int) $service['id'],
                        'quantity' => $qty,
                        'unit_price' => $unit,
                        'total' => round($qty * $unit, 2),
                        'sold_at' => $now,
                    ]);
                }
            }
        }
    }
}
