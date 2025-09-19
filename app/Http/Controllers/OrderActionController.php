<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderActionController extends Controller
{
    public function addNote(Request $request)
    {
        $data = $request->validate([
            'order_id' => ['required','exists:orders,id'],
            'note'     => ['required','string','max:1000'],
        ]);

        $order = Order::findOrFail($data['order_id']);
        $note  = $order->notes()->create([
            'user_id' => auth()->id(),
            'note'    => $data['note'],
        ]);

        $order->activities()->create([
            'user_id' => auth()->id(),
            'type'    => 'note_added',
            'meta'    => ['note_id' => $note->id],
        ]);

        return response()->json(['ok'=>true]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required','string','max:50'],
            'push_remote' => ['nullable','boolean'], // UI থেকে টিক দেয়া থাকলে Woo তে পুশ করবে
        ]);

        $old = $order->status;
        $order->update(['status' => $data['status']]);

        // activity
        $order->activities()->create([
            'user_id' => auth()->id(),
            'type'    => 'status_changed',
            'meta'    => ['from'=>$old, 'to'=>$data['status']],
        ]);

        // Woo push (remote_id numeric হলে)
        if ($request->boolean('push_remote') && is_numeric($order->remote_id)) {
            try {
                $svc = new \App\Services\WooOrderService($order->site); // নিচে দিচ্ছি
                $svc->updateOrderStatus((int)$order->remote_id, $data['status']);
            } catch (\Throwable $e) {
                return response()->json(['ok'=>false,'error'=>'remote_push_failed','message'=>$e->getMessage()], 500);
            }
        }

        return response()->json(['ok'=>true]);
    }
}
