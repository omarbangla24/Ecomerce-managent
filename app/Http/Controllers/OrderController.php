<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Site;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $q = Order::query()->with('site');

        // Filters
        if ($siteId = $request->query('site_id'))       $q->where('site_id', $siteId);
        if ($status = $request->query('status'))        $q->where('status', $status);
        if ($cid = $request->query('consignment_id'))   $q->where('consignment_id', 'like', "%$cid%");
        if ($search = $request->query('search')) {
            $q->where(function($qq) use ($search){
                $qq->where('number', 'like', "%$search%")
                   ->orWhere('customer_name', 'like', "%$search%")
                   ->orWhere('customer_phone', 'like', "%$search%")
                   ->orWhere('customer_email', 'like', "%$search%");
            });
        }
        // Date range (placed_at)
        if ($from = $request->query('from')) $q->whereDate('placed_at', '>=', $from);
        if ($to   = $request->query('to'))   $q->whereDate('placed_at', '<=', $to);

        $orders = $q->orderByDesc('placed_at')->paginate(50)->withQueryString();

        // UI data
        $sites   = Site::orderBy('name')->get(['id','name']);
        $columns = $this->defaultColumns(); // server default; UI-তে localStorage এ টগল হবে
        $statuses = $this->statusOptions(); // Woo map (Phase-1/Service ধরে)

        return view('orders.index', compact('orders','sites','columns','statuses'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        // same filters
        $q = Order::query()->with('site');
        if ($siteId = $request->query('site_id'))       $q->where('site_id', $siteId);
        if ($status = $request->query('status'))        $q->where('status', $status);
        if ($cid = $request->query('consignment_id'))   $q->where('consignment_id', 'like', "%$cid%");
        if ($search = $request->query('search')) {
            $q->where(function($qq) use ($search){
                $qq->where('number', 'like', "%$search%")
                   ->orWhere('customer_name', 'like', "%$search%")
                   ->orWhere('customer_phone', 'like', "%$search%")
                   ->orWhere('customer_email', 'like', "%$search%");
            });
        }
        if ($from = $request->query('from')) $q->whereDate('placed_at', '>=', $from);
        if ($to   = $request->query('to'))   $q->whereDate('placed_at', '<=', $to);

        $cols = array_map('trim', explode(',', $request->query('cols', 'id,site,number,status,total,customer_name,customer_phone,placed_at')));

        $filename = 'orders-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function() use ($q, $cols) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $cols);
            $q->chunk(1000, function($rows) use ($out, $cols){
                foreach ($rows as $o) {
                    $map = [
                        'id'              => $o->id,
                        'site'            => optional($o->site)->name,
                        'remote_id'       => $o->remote_id,
                        'number'          => $o->number,
                        'status'          => $o->status,
                        'total'           => $o->total,
                        'customer_name'   => $o->customer_name,
                        'customer_phone'  => $o->customer_phone,
                        'customer_email'  => $o->customer_email,
                        'consignment_id'  => $o->consignment_id,
                        'tracking_code'   => $o->tracking_code,
                        'placed_at'       => optional($o->placed_at)->toDateTimeString(),
                    ];
                    fputcsv($out, array_map(fn($c)=>$map[$c]??'', $cols));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type'=>'text/csv']);
    }

    public function print(Request $request)
    {
        // selected_ids বা select_all + current filters
        $ids = $request->input('selected_ids', []);
        $cols = array_map('trim', explode(',', $request->input('cols', 'id,site,number,status,total,customer_name,customer_phone,placed_at')));

        $q = Order::query()->with('site');
        if ($request->boolean('select_all')) {
            // একই ফিল্টার অ্যাপ্লাই করুন (ফ্রন্ট থেকে hidden inputs এ পাঠানো থাকবে)
            if ($siteId = $request->input('site_id'))       $q->where('site_id', $siteId);
            if ($status = $request->input('status'))        $q->where('status', $status);
            if ($cid = $request->input('consignment_id'))   $q->where('consignment_id','like',"%$cid%");
            if ($search = $request->input('search')) {
                $q->where(function($qq) use ($search){
                    $qq->where('number','like',"%$search%")
                       ->orWhere('customer_name','like',"%$search%")
                       ->orWhere('customer_phone','like',"%$search%")
                       ->orWhere('customer_email','like',"%$search%");
                });
            }
            if ($from = $request->input('from')) $q->whereDate('placed_at','>=',$from);
            if ($to   = $request->input('to'))   $q->whereDate('placed_at','<=',$to);
            $orders = $q->limit(5000)->get(); // প্রিন্টে হার্ড লিমিট
        } else {
            $orders = Order::with('site')->whereIn('id', $ids)->get();
        }

        return view('orders.print', compact('orders','cols'));
    }

    protected function defaultColumns(): array
    {
        return [
            'id'             => 'ID',
            'site'           => 'Site',
            'number'         => 'Order#',
            'status'         => 'Status',
            'total'          => 'Total',
            'customer_name'  => 'Customer',
            'customer_phone' => 'Phone',
            'consignment_id' => 'ConsignmentID',
            'tracking_code'  => 'Tracking',
            'placed_at'      => 'Placed At',
        ];
    }

    protected function statusOptions(): array
    {
        // সাধারণ Woo statuses; চাইলে per-site configurable করুন
        return ['pending','processing','on-hold','completed','cancelled','refunded','failed'];
    }
}
