<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderNote;
use Illuminate\Http\Request;

class OrderActionController extends Controller
{

    // POST /orders/notes
    public function addNote(Request $r)
    {
        $data = $r->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'type'     => 'required|in:internal,customer',
            'note'     => 'required|string|max:2000',
        ]);

        $note = OrderNote::create([
            'order_id' => $data['order_id'],
            'user_id'  => $r->user()->id ?? null,
            'type'     => $data['type'],
            'note'     => $data['note'],
        ]);

        return response()->json([
            'ok'   => true,
            'note' => $this->toResource($note),
        ]);
    }

    // GET /orders/{order}/notes?type=...
    public function list(Order $order, Request $r)
    {
        $type = $r->get('type');
        $q = $order->notes();
        if (in_array($type, ['internal','customer'])) $q->where('type',$type);

        $notes = $q->latest()->take(50)->get()->map(fn($n) => $this->toResource($n));
        return response()->json(['ok'=>true, 'notes'=>$notes]);
    }

    // PATCH /orders/notes/{note}
    public function updateNote(Request $r, OrderNote $note)
    {
        // খুব সিম্পল অথরাইজেশন: কেবল লেখকই এডিট/ডিলিট করতে পারবে
        if ($note->user_id && $r->user() && $note->user_id !== $r->user()->id) {
            return response()->json(['ok'=>false, 'error'=>'forbidden'], 403);
        }

        $data = $r->validate(['note' => 'required|string|max:2000']);
        $note->update(['note' => $data['note']]);

        return response()->json(['ok'=>true, 'note'=>$this->toResource($note)]);
    }

    // DELETE /orders/notes/{note}
    public function deleteNote(Request $r, OrderNote $note)
    {
        if ($note->user_id && $r->user() && $note->user_id !== $r->user()->id) {
            return response()->json(['ok'=>false, 'error'=>'forbidden'], 403);
        }

        $note->delete();
        return response()->json(['ok'=>true]);
    }

    private function toResource(OrderNote $n): array
    {
        return [
            'id'      => $n->id,
            'order_id'=> $n->order_id,
            'type'    => $n->type,
            'note'    => $n->note,
            'user'    => $n->user?->name,
            'user_id' => $n->user_id,
            'created' => optional($n->created_at)->diffForHumans(),
            'updated' => optional($n->updated_at)->diffForHumans(),
        ];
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
