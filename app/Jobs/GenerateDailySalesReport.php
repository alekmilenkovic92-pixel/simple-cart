<?php

namespace App\Jobs;

use App\Mail\DailySalesReportMail;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class GenerateDailySalesReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        // "Today" in app timezone
        $start = now()->startOfDay();
        $end   = now()->endOfDay();

        // Load all PAID orders today with items+products
        $orders = Order::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$start, $end])
            ->with('items.product:id,name')
            ->get();

        // Aggregate per product
        $byProduct = [];

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $name = $item->product?->name ?? ('Product #' . $item->product_id);

                if (! isset($byProduct[$item->product_id])) {
                    $byProduct[$item->product_id] = [
                        'name' => $name,
                        'qty' => 0,
                        'revenue' => 0.0,
                    ];
                }

                $qty = (int) $item->quantity;
                $rev = $qty * (float) $item->unit_price;

                $byProduct[$item->product_id]['qty'] += $qty;
                $byProduct[$item->product_id]['revenue'] += $rev;
            }
        }

        // Convert to sorted lines
        $lines = array_values($byProduct);
        usort($lines, fn($a, $b) => $b['qty'] <=> $a['qty']);

        $totalQty = array_sum(array_map(fn($l) => (int)$l['qty'], $lines));
        $totalRevenue = array_sum(array_map(fn($l) => (float)$l['revenue'], $lines));

        $dateLabel = now()->toDateString();

        Mail::to(config('mail.admin_email'))
            ->send(new DailySalesReportMail($dateLabel, $lines, $totalQty, (float)$totalRevenue));
    }
}
