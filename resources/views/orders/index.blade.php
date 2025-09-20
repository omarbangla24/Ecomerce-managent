@extends('layouts.app')

@section('title','Orders')

@section('content')
<div class="space-y-4" x-data="{ selected: [] }">
  <h1 class="text-2xl font-bold">Orders</h1>

  {{-- Filters --}}
  <form method="GET" action="{{ route('orders.index') }}" class="grid gap-3 md:grid-cols-6">
    <select name="site_id" class="input">
      <option value="">All Sites</option>
      @foreach($sites as $s)
        <option value="{{ $s->id }}" @selected(request('site_id')==$s->id)>{{ $s->name }}</option>
      @endforeach
    </select>
    <select name="status" class="input">
      @php $st = request('status'); @endphp
      <option value="">All Status</option>
      @foreach(['pending','processing','on-hold','completed','cancelled','refunded'] as $opt)
        <option value="{{ $opt }}" @selected($st===$opt)>{{ $opt }}</option>
      @endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" class="input" placeholder="From">
    <input type="date" name="to"   value="{{ request('to')   }}" class="input" placeholder="To">
    <input type="text" name="consignment_id" value="{{ request('consignment_id') }}" class="input" placeholder="Consignment ID">
    <div class="flex gap-2">
      <input type="text" name="q" value="{{ request('q') }}" class="input w-full" placeholder="Search (order#, phone, email)">
      <button class="inline-flex items-center rounded border px-3">Filter</button>
      @if(request()->query())
        <a href="{{ route('orders.index') }}" class="text-sm underline">Clear</a>
      @endif
    </div>
  </form>

  {{-- Table --}}
  <div class="overflow-x-auto border rounded">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr>
          <th class="px-3 py-2"><input type="checkbox" @change="selected = $event.target.checked ? Array.from(document.querySelectorAll('input[name=oid]:checked, input[name=oid]')).map(x=>Number(x.value)) : []"></th>
          <th class="px-3 py-2 text-left">Order</th>
          <th class="px-3 py-2 text-left">Site</th>
          <th class="px-3 py-2 text-left">Customer</th>
          <th class="px-3 py-2 text-left">Status</th>
          <th class="px-3 py-2 text-right">Total</th>
          <th class="px-3 py-2 text-left">Consignment</th>
          <th class="px-3 py-2 text-left">Placed</th>
          <th class="px-3 py-2 text-left">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $o)
          <tr class="border-t">
            <td class="px-3 py-2">
              <input type="checkbox" name="oid" value="{{ $o->id }}" @change="($event.target.checked)?selected.push({{ $o->id }}):selected=selected.filter(i=>i!=={{ $o->id }})">
            </td>
            <td class="px-3 py-2">
              <div class="font-medium">#{{ $o->number ?? $o->remote_id ?? $o->id }}</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">ID: {{ $o->id }}</div>
            </td>
            <td class="px-3 py-2">{{ $o->site?->name }}</td>
            <td class="px-3 py-2">
              <div>{{ $o->customer_name }}</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">{{ $o->customer_phone }} · {{ $o->customer_email }}</div>
            </td>
            <td class="px-3 py-2">{{ $o->status }}</td>
            <td class="px-3 py-2 text-right">{{ number_format((float)$o->total,2) }}</td>
            <td class="px-3 py-2 text-xs">
              {{ $o->consignment_id ?? '—' }}<br>
              <span class="text-gray-500">{{ $o->tracking_code }}</span>
            </td>
            <td class="px-3 py-2">
              {{ optional($o->placed_at)->format('Y-m-d H:i') ?? '—' }}
            </td>
            <td class="px-3 py-2">
              <a href="{{ route('orders.invoice',$o) }}" class="inline-flex items-center rounded border px-2 py-1">Invoice</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">No orders found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-3">{{ $orders->withQueryString()->links() }}</div>

  {{-- Quick import buttons per site (optional small helper) --}}
  <div class="mt-6 p-3 border rounded">
    <h3 class="font-semibold mb-2">Quick Import (Woo → This DB)</h3>
    <div class="flex flex-wrap gap-2">
      @foreach($sites as $s)
        <form method="POST" action="{{ route('sites.import.recent',$s) }}" onsubmit="return confirm('Import last 7 days from {{ $s->name }}?');">
          @csrf
          <button class="inline-flex items-center rounded border px-3 py-1">Import recent · {{ $s->name }}</button>
        </form>
      @endforeach
    </div>
  </div>
</div>
@endsection
