<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function history()
    {
        return view('customers.history');
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'q' => 'required|string|min:3'
        ]);
        $q = $data['q'];

        $orders = Order::query()
            ->where(function($w) use ($q){
                $w->where('customer_phone','like',"%{$q}%")
                  ->orWhere('customer_email','like',"%{$q}%")
                  ->orWhere('customer_name','like',"%{$q}%");
            })
            ->orderByDesc('placed_at')
            ->limit(200)
            ->get([
                'id','site_id','number','remote_id','status','total',
                'customer_name','customer_phone','customer_email','placed_at'
            ])->load('site:id,name');

        return response()->json($orders);
    }
}
