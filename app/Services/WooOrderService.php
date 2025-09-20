<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Site;
use App\Models\SiteProduct;
use App\Support\Geo\BdDistrict;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class WooOrderService
{
    public function __construct(public Site $site) {}

    protected function client()
    {
        $base = rtrim($this->site->domain, '/').'/wp-json/wc/v3';
        return Http::baseUrl($base)
            ->acceptJson()
            ->withBasicAuth($this->site->consumer_key, $this->site->consumer_secret)
            ->timeout(30);
    }

    /** Fetch recent orders and upsert into DB */
    public function importRecent(int $days = 7, int $perPage = 50, int $pages = 2): array
    {
        $after = Carbon::now()->subDays($days)->toIso8601String();
        $imported = 0;
        $errors = [];

        for ($page=1; $page<=$pages; $page++) {
            $res = $this->client()->get('orders', [
                'per_page' => $perPage,
                'page'     => $page,
                'orderby'  => 'date',
                'order'    => 'desc',
                'after'    => $after,
                'status'   => 'any',
            ]);

            if (!$res->ok()) {
                $errors[] = $res->status().' '.$res->body();
                break;
            }

            $list = $res->json();
            if (!is_array($list) || count($list)===0) break;

            foreach ($list as $p) {
                $this->upsert($p);
                $imported++;
            }
        }

        return ['imported'=>$imported, 'errors'=>$errors];
    }

    public function importOne(int $remoteId): array
    {
        $res = $this->client()->get("orders/{$remoteId}");
        if (!$res->ok()) {
            return ['ok'=>false, 'error'=>$res->status().' '.$res->body()];
        }
        $this->upsert($res->json());
        return ['ok'=>true];
    }

    /** Map Woo payload → local tables */
    protected function upsert(array $p): void
    {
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

        $shipAddress = trim(($shipping['address_1'] ?? '')."\n".($shipping['address_2'] ?? '')."\n".($shipping['city'] ?? '').' '.($shipping['postcode'] ?? ''));
        $billAddress = trim(($billing['address_1'] ?? '')."\n".($billing['address_2'] ?? '')."\n".($billing['city'] ?? '').' '.($billing['postcode'] ?? ''));

        $placedAt = $p['date_created_gmt'] ?? $p['date_created'] ?? null;
        $placedAt = $placedAt ? Carbon::parse($placedAt) : null;

        $district = BdDistrict::detect($shipAddress ?: $billAddress);

        $order = Order::updateOrCreate(
            ['site_id'=>$this->site->id, 'remote_id'=>$remoteId],
            [
                'number'           => $number,
                'status'           => $status,
                'currency'         => $currency,
                'customer_name'    => $customerName,
                'customer_phone'   => $customerPhone,
                'customer_email'   => $customerEmail,
                'shipping_address' => $shipAddress ?: null,
                'billing_address'  => $billAddress ?: null,
                'district'         => $district,
                'total'            => $total,
                'subtotal'         => (float)($p['total'] ?? 0) - (float)($p['shipping_total'] ?? 0) + (float)($p['discount_total'] ?? 0) - (float)($p['total_tax'] ?? 0),
                'shipping_total'   => (float)($p['shipping_total'] ?? 0),
                'discount_total'   => (float)($p['discount_total'] ?? 0),
                'tax_total'        => (float)($p['total_tax'] ?? 0),
                'payment_method'   => $p['payment_method_title'] ?? null,
                'placed_at'        => $placedAt,
                'updated_remote_at'=> now(),
                'raw'              => $p,
            ]
        );

        $order->items()->delete();
        foreach (($p['line_items'] ?? []) as $li) {
            $prodId = (string)($li['product_id'] ?? '');
            $name   = $li['name'] ?? 'N/A';
            $sku    = $li['sku'] ?? null;
            $qty    = (int)($li['quantity'] ?? 1);
            $price  = (float)($li['price'] ?? 0);

            OrderItem::create([
                'order_id'  => $order->id,
                'product_id'=> $prodId ?: null,
                'sku'       => $sku,
                'name'      => $name,
                'quantity'  => $qty,
                'price'     => $price,
                'total'     => $qty * $price,
                'raw'       => $li,
            ]);

            if ($prodId) {
                SiteProduct::updateOrCreate(
                    ['site_id'=>$this->site->id, 'remote_id'=>$prodId],
                    ['name'=>$name, 'sku'=>$sku, 'price'=>$price]
                );
            }
        }
    }

    /** (Used earlier) Update Woo status */
    public function updateOrderStatus(int $remoteId, string $to): void
    {
        $this->client()->put("orders/{$remoteId}", ['status'=>$to])->throw();
    }
}
