<?php
// app/Http/Controllers/OrderBulkController.php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\WooOrderService;
use Illuminate\Http\Request;

class OrderBulkController extends Controller
{
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'order_ids'   => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
            'status'      => 'required|string|max:50',
            'push_remote' => 'boolean'
        ]);

        $orders = Order::with('site')->whereIn('id', $data['order_ids'])->get();
        foreach ($orders as $o) {
            $old = $o->status;
            if ($old === $data['status']) continue;

            $o->update(['status'=>$data['status']]);
            $o->activities()->create([
                'user_id'=>auth()->id(),
                'type'=>'status_changed_bulk',
                'meta'=>['from'=>$old,'to'=>$data['status']]
            ]);

            if ($request->boolean('push_remote') && $o->isRemoteWoo()) {
                try {
                    (new WooOrderService($o->site))->updateOrderStatus((int)$o->remote_id, $data['status']);
                } catch (\Throwable $e) {
                    // ignore per-order but you may collect errors
                }
            }
        }

        return response()->json(['ok'=>true, 'updated'=>$orders->count()]);
    }
}
