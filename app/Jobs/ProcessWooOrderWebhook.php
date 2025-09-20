<?php
// app/Jobs/ProcessWooOrderWebhook.php
namespace App\Jobs;

use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Site;
use App\Models\SiteProduct;
use App\Support\Geo\BdDistrict;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessWooOrderWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $siteId, public array $payload) {}

    public function handle(): void
    {
        $site = Site::find($this->siteId);
        if (!$site) throw new ModelNotFoundException('Site not found');

        $p = $this->payload;

        // Map Woo → local
        $remoteId  = (string)($p['id'] ?? '');
        $number    = $p['number'] ?? null;
        $status    = $p['status'] ?? 'pending';
        $total     = (float)($p['total'] ?? 0);
        $currency  = $p['currency'] ?? null;

        $billing   = $p['billing'] ?? [];
        $shipping  = $p['shipping'] ?? [];

        $customerName  = trim(($billing['first_name'] ?? '').' '.($billing['last_name'] ?? '')) ?: ($shipping['first_name'] ?? '');
        $customerPhone = $billing['phone'] ?? ($shipping['phone'] ?? null);
        $customerEmail = $billing['email'] ?? null;

        $shipAddress = trim(($shipping['address_1'] ?? '')."\n".($shipping['address_2'] ?? '')."\n".($shipping['city'] ?? '').' '.$shipping['postcode'] ?? '');
        $billAddress = trim(($billing['address_1'] ?? '')."\n".($billing['address_2'] ?? '')."\n".($billing['city'] ?? '').' '.$billing['postcode'] ?? '');

        $placedAt = $p['date_created_gmt'] ?? $p['date_created'] ?? null;
        $placedAt = $placedAt ? Carbon::parse($placedAt) : null;

        $district = BdDistrict::detect($shipAddress ?: $billAddress);

        // Upsert order
        $order = Order::updateOrCreate(
            ['site_id'=>$site->id, 'remote_id'=>$remoteId],
            [
                'number'          => $number,
                'status'          => $status,
                'currency'        => $currency,
                'customer_name'   => $customerName,
                'customer_phone'  => $customerPhone,
                'customer_email'  => $customerEmail,
                'shipping_address'=> $shipAddress ?: null,
                'billing_address' => $billAddress ?: null,
                'district'        => $district,
                'total'           => $total,
                'subtotal'        => (float)($p['total'] ?? 0) - (float)($p['shipping_total'] ?? 0) + (float)($p['discount_total'] ?? 0) - (float)($p['total_tax'] ?? 0), // rough
                'shipping_total'  => (float)($p['shipping_total'] ?? 0),
                'discount_total'  => (float)($p['discount_total'] ?? 0),
                'tax_total'       => (float)($p['total_tax'] ?? 0),
                'payment_method'  => $p['payment_method_title'] ?? null,
                'placed_at'       => $placedAt,
                'updated_remote_at'=> now(),
                'raw'             => $p,
            ]
        );

        // Items → simple strategy: delete & insert
        $order->items()->delete();
        foreach (($p['line_items'] ?? []) as $li) {
            $prodId = (string)($li['product_id'] ?? '');
            $name   = $li['name'] ?? 'N/A';
            $sku    = $li['sku'] ?? null;
            $qty    = (int)($li['quantity'] ?? 1);
            $price  = (float)($li['price'] ?? 0);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id'=> $prodId ?: null,
                'sku'      => $sku,
                'name'     => $name,
                'quantity' => $qty,
                'price'    => $price,
                'total'    => $qty * $price,
                'raw'      => $li,
            ]);

            // Cache product (best effort)
            if ($prodId) {
                SiteProduct::updateOrCreate(
                    ['site_id'=>$site->id, 'remote_id'=>$prodId],
                    ['name'=>$name, 'sku'=>$sku, 'price'=>$price]
                );
            }
        }

        // broadcast (only when created first time)
        if ($order->wasRecentlyCreated) {
            event(new OrderCreated($order));
            $order->activities()->create([
                'user_id'=>null, 'type'=>'import_webhook', 'meta'=>['source'=>'woo']
            ]);
        }
    }
}
