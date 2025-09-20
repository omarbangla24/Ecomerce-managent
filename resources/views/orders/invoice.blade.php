<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Invoice #{{ $order->number ?? $order->id }}</title>
  <style>
    *{box-sizing:border-box} body{font-family:system-ui,Segoe UI,Roboto,Helvetica,Arial,sans-serif; margin:0; padding:24px;}
    .row{display:flex; gap:16px}
    .left{flex:1} .right{flex:1; text-align:right}
    h1,h2,h3{margin:.25rem 0}
    table{width:100%; border-collapse:collapse; margin-top:16px}
    th,td{border:1px solid #ddd; padding:8px; font-size:13px}
    th{background:#f6f6f6}
    .tot{width:40% ; margin-left:auto;}
    .muted{color:#666; font-size:12px}
    @media print{ .noprint{display:none} }
  </style>
</head>
<body>
  <div class="row">
    <div class="left">
      @if($order->site?->logo_url)
        <img src="{{ $order->site->logo_url }}" alt="Logo" style="max-height:60px">
      @endif
      <h2>{{ $order->site->company_name ?? $order->site?->name }}</h2>
      <div class="muted">
        {!! nl2br(e($order->site->company_address)) !!}<br>
        {{ $order->site->company_phone }}
      </div>
    </div>
    <div class="right">
      <h1>Invoice</h1>
      <div>Order #: <strong>{{ $order->number ?? $order->remote_id }}</strong></div>
      <div>Date: {{ optional($order->placed_at)->format('Y-m-d') }}</div>
      <div>Site: {{ $order->site?->name }}</div>
      <div>Status: {{ $order->status }}</div>
    </div>
  </div>

  <div class="row" style="margin-top:16px">
    <div class="left">
      <h3>Bill To</h3>
      <div>{{ $order->customer_name }}</div>
      <div>{{ $order->customer_phone }}</div>
      <div>{{ $order->customer_email }}</div>
    </div>
    <div class="right">
      <h3>Ship To</h3>
      <div style="white-space:pre-line">{{ $order->shipping_address }}</div>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>#</th><th>Item</th><th>SKU</th><th>Qty</th><th>Price</th><th>Total</th>
      </tr>
    </thead>
    <tbody>
      @foreach($order->items as $i=>$it)
      <tr>
        <td>{{ $i+1 }}</td>
        <td>{{ $it->name }}</td>
        <td>{{ $it->sku }}</td>
        <td>{{ $it->quantity }}</td>
        <td style="text-align:right">{{ number_format($it->price,2) }}</td>
        <td style="text-align:right">{{ number_format($it->total,2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <table class="tot">
    <tr><th style="text-align:left">Subtotal</th><td style="text-align:right">{{ number_format($order->subtotal,2) }}</td></tr>
    <tr><th style="text-align:left">Shipping</th><td style="text-align:right">{{ number_format($order->shipping_total,2) }}</td></tr>
    <tr><th style="text-align:left">Discount</th><td style="text-align:right">-{{ number_format($order->discount_total,2) }}</td></tr>
    <tr><th style="text-align:left">Tax</th><td style="text-align:right">{{ number_format($order->tax_total,2) }}</td></tr>
    <tr><th style="text-align:left">Grand Total</th><td style="text-align:right"><strong>{{ number_format($order->total,2) }}</strong></td></tr>
  </table>

  @if($order->site?->invoice_footer)
    <p class="muted" style="margin-top:16px">{{ $order->site->invoice_footer }}</p>
  @endif

  <div class="noprint" style="margin-top:16px">
    <button onclick="window.print()">Print</button>
  </div>
</body>
</html>
