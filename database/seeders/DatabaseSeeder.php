<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info(__('Creating users...'));
        $this->call([
            UserSeeder::class,
        ]);
        $vendorUsers = User::factory()->vendor()->count(10)->create();
        $customers = User::factory()->customer()->count(200)->create();

        $this->command->info(__('Creating vendors...'));
        $vendors = collect();
        foreach ($vendorUsers as $vendorUser) {
            $vendors->push(Vendor::factory()->create([
                'user_id' => $vendorUser->id,
            ]));
        }

        $this->command->info(__('Creating categories...'));
        $categories = Category::factory()->count(8)->create();

        $this->command->info(__('Creating products...'));
        $products = collect();
        foreach ($vendors as $vendor) {
            $productsCount = fake()->numberBetween(25, 40);
            $vendorProducts = Product::factory()->count($productsCount)->create([
                'vendor_id' => $vendor->id,
                'category_id' => $categories->random()->id,
            ]);
            $products = $products->merge($vendorProducts);
        }

        $this->command->info(__('Creating coupons...'));
        Coupon::factory()->count(4)->active()->create();
        Coupon::factory()->count(2)->expired()->create();

        $coupons = Coupon::all();

        $this->command->info(__('Creating orders with items...'));
        $orders = collect();
        $vendorsWithNoOrders = $vendors->random(2);

        foreach ($vendors->whereNotIn('id', $vendorsWithNoOrders->pluck('id')) as $vendor) {
            $orderCount = fake()->numberBetween(150, 250);

            for ($i = 0; $i < $orderCount; $i++) {
                $customer = $customers->random();
                $vendorProducts = $products->where('vendor_id', $vendor->id);

                if ($vendorProducts->isEmpty()) {
                    continue;
                }

                $order = Order::factory()->create([
                    'customer_id' => $customer->id,
                    'vendor_id' => $vendor->id,
                    'coupon_id' => fake()->boolean(30) && $coupons->isNotEmpty() ? $coupons->random()->id : null,
                ]);

                $itemCount = fake()->numberBetween(1, 5);
                $orderSubtotal = 0;

                for ($j = 0; $j < $itemCount; $j++) {
                    $product = $vendorProducts->random();
                    $quantity = fake()->numberBetween(1, 3);
                    $unitPrice = $product->price_cents;
                    $lineTotal = $unitPrice * $quantity;

                    OrderItem::factory()->create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'unit_price_cents' => $unitPrice,
                        'quantity' => $quantity,
                        'line_total_cents' => $lineTotal,
                    ]);

                    $orderSubtotal += $lineTotal;
                }

                $discountCents = $order->coupon_id ? (int) ($orderSubtotal * 0.15) : 0;
                $platformFeeCents = (int) ($orderSubtotal * 0.10);
                $taxCents = (int) ($orderSubtotal * 0.08);
                $shippingCents = fake()->numberBetween(500, 2000);
                $totalCents = $orderSubtotal - $discountCents + $taxCents + $shippingCents;

                $order->update([
                    'subtotal_cents' => $orderSubtotal,
                    'discount_cents' => $discountCents,
                    'platform_fee_cents' => $platformFeeCents,
                    'tax_cents' => $taxCents,
                    'shipping_cents' => $shippingCents,
                    'total_cents' => $totalCents,
                ]);

                $orders->push($order);
            }
        }

        $this->command->info(__('Creating payouts...'));
        foreach ($vendors as $vendor) {
            $periodsCount = 6;

            for ($i = 0; $i < $periodsCount; $i++) {
                $periodStart = now()->subDays(90 - ($i * 14))->startOfDay();
                $periodEnd = (clone $periodStart)->addDays(13)->endOfDay();

                if ($i === $periodsCount - 1 && $vendorsWithNoOrders->contains($vendor)) {
                    continue;
                }

                $periodOrders = $orders
                    ->where('vendor_id', $vendor->id)
                    ->whereBetween('created_at', [$periodStart, $periodEnd]);

                $grossSales = $periodOrders->sum('subtotal_cents');
                $platformFees = $periodOrders->sum('platform_fee_cents');
                $refunds = $periodOrders->where('status', 'refunded')->sum('total_cents');
                $netPayout = $grossSales - $platformFees - $refunds;

                if ($grossSales > 0) {
                    Payout::factory()->create([
                        'vendor_id' => $vendor->id,
                        'period_start_date' => $periodStart,
                        'period_end_date' => $periodEnd,
                        'gross_sales_cents' => $grossSales,
                        'platform_fees_cents' => $platformFees,
                        'refunds_cents' => $refunds,
                        'net_payout_cents' => $netPayout,
                    ]);
                }
            }
        }

        $this->command->info(__('Creating tickets...'));
        for ($i = 0; $i < 200; $i++) {
            Ticket::factory()->create([
                'order_id' => $orders->isNotEmpty() && fake()->boolean(70) ? $orders->random()->id : null,
                'vendor_id' => fake()->boolean(60) ? $vendors->random()->id : null,
            ]);
        }

        $this->command->info(__('Database seeded successfully!'));
        $this->command->info(__('Created: :vendors_count vendors, :products_count products, :orders_count orders', ['vendors_count' => $vendors->count(), 'products_count' => $products->count(), 'orders_count' => $orders->count()]));
    }
}
