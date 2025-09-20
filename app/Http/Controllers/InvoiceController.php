<?php
// app/Http/Controllers/InvoiceController.php
namespace App\Http\Controllers;

use App\Models\Order;

class InvoiceController extends Controller
{
    public function show(Order $order)
    {
        $order->load(['site','items']);
        return view('orders.invoice', compact('order'));
    }
}
