<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Site;
use App\Models\SiteProduct;
use App\Services\WooCommerceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManualOrderController extends Controller
{
    public function create()
    {
        return view('orders.create', [
            'sites' => Site::orderBy('name')->get(),
        ]);
    }

  public function siteProducts(Site $site, Request $request)
{
    // 1) Cached products (super fast)
    $q = \App\Models\SiteProduct::where('site_id', $site->id);

    if ($s = $request->query('search')) {
        $q->where(function($qq) use ($s){
            $qq->where('name', 'like', "%{$s}%")
               ->orWhere('sku', 'like', "%{$s}%");
        });
    }

    $rows = $q->select('id','remote_id','name','sku','price')
              ->orderBy('name')
              ->limit(200)
              ->get();

    if ($rows->isNotEmpty()) {
        return response()->json($rows);
    }

    // 2) Fallback: cache ফাঁকা হলে Woo থেকে ১ পেজ লাইভ এনে দিন
    try {
        $svc  = new \App\Services\WooCommerceService($site);
        $live = collect($svc->listProducts(1, 50, $request->query('search')))
            ->map(function($p){
                return [
                    'id'        => null, // null => live (cache নয়)
                    'remote_id' => (string)($p['id'] ?? ''),
                    'name'      => $p['name'] ?? 'N/A',
                    'sku'       => $p['sku'] ?? null,
                    'price'     => (float)($p['price'] ?? 0),
                ];
            });
        return response()->json($live);
    } catch (\Throwable $e) {
        // Debug help: 4xx/5xx হলে কারণ দেখুন
        return response()->json([
            'error' => 'live_fetch_failed',
            'message' => $e->getMessage(),
        ], 500);
    }
}


    public function siteShipping(Site $site)
    {
        $svc = new WooCommerceService($site);
        return response()->json([
            'default_delivery_charge' => $svc->defaultDeliveryCharge(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'site_id'          => ['required', Rule::exists('sites','id')],
            'customer_name'    => 'nullable|string|max:255',
            'customer_phone'   => 'nullable|string|max:32',
            'customer_email'   => 'nullable|email|max:255',
            'shipping_address' => 'nullable|string',
            'billing_address'  => 'nullable|string',
            'delivery_charge'  => 'required|numeric|min:0',
            'status'           => 'required|string|max:50', // pending/on-hold/processing ইত্যাদি
            'items'            => 'required|array|min:1',
            'items.*.site_product_id' => ['required', Rule::exists('site_products','id')],
            'items.*.name'     => 'required|string',
            'items.*.price'    => 'required|numeric|min:0',
            'items.*.qty'      => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($data) {
            $subtotal = 0;
            foreach ($data['items'] as $it) {
                $subtotal += ($it['price'] * $it['qty']);
            }
            $total = $subtotal + $data['delivery_charge'];

            $order = Order::create([
                'site_id'         => $data['site_id'],
                'remote_id'       => 'manual-'.uniqid(),  // লোকাল ম্যানুয়াল অর্ডার; চাইলে Woo-তেও push করতে পারবেন পরের ফেজে
                'number'          => null,
                'status'          => $data['status'],
                'currency'        => 'BDT',
                'customer_name'   => $data['customer_name'] ?? null,
                'customer_phone'  => $data['customer_phone'] ?? null,
                'customer_email'  => $data['customer_email'] ?? null,
                'shipping_address'=> $data['shipping_address'] ?? null,
                'billing_address' => $data['billing_address'] ?? null,
                'subtotal'        => $subtotal,
                'shipping_total'  => $data['delivery_charge'],
                'discount_total'  => 0,
                'tax_total'       => 0,
                'total'           => $total,
                'placed_at'       => now(),
                'raw'             => null,
            ]);

            foreach ($data['items'] as $it) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => (string) $it['site_product_id'],
                    'sku'        => null,
                    'name'       => $it['name'],
                    'quantity'   => $it['qty'],
                    'price'      => $it['price'],
                    'total'      => $it['price'] * $it['qty'],
                    'raw'        => null,
                ]);
            }

            // activity log
            $order->activities()->create([
                'user_id' => auth()->id(),
                'type'    => 'manual_created',
                'meta'    => ['via' => 'ui'],
            ]);

            return redirect()
                ->route('sites.index') // চাইলে order show পেজে নিন
                ->with('success', 'Manual order created under selected site.');
        });
        event(new \App\Events\OrderCreated($order));
$district = \App\Support\Geo\BdDistrict::detect($data['shipping_address'] ?? null);
$order = Order::create([
  // ...
  'district' => $district,
  // ...
]);

    }
}
