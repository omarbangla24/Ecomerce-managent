@extends('layouts.app')

@section('title', 'Create Manual Order')

@section('content')
<div x-data="manualOrder()" x-init="init()" class="max-w-5xl">
  <h1 class="text-2xl font-bold mb-6">Create Manual Order</h1>

  <form method="POST" action="{{ route('orders.store') }}" class="space-y-6">
    @csrf

    {{-- Site select --}}
    <div>
      <label class="label">Site</label>
      <select name="site_id" x-model.number="siteId" @change="onSiteChange" class="input">
        <option value="">-- Select Site --</option>
        @foreach($sites as $s)
          <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->domain }})</option>
        @endforeach
      </select>
      @error('site_id') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Customer info --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="label">Customer Name</label>
        <input name="customer_name" x-model="customer.name" class="input">
      </div>
      <div>
        <label class="label">Phone</label>
        <input name="customer_phone" x-model="customer.phone" class="input">
      </div>
      <div>
        <label class="label">Email</label>
        <input name="customer_email" x-model="customer.email" class="input">
      </div>
      <div class="md:col-span-3">
        <label class="label">Shipping Address</label>
        <textarea name="shipping_address" x-model="customer.shipping" class="input"></textarea>
      </div>
    </div>

    {{-- Status --}}
    <div class="max-w-sm">
      <label class="label">Status</label>
      <select name="status" x-model="status" class="input">
        <option value="pending">pending</option>
        <option value="processing">processing</option>
        <option value="on-hold">on-hold</option>
        <option value="completed">completed</option>
        <option value="cancelled">cancelled</option>
      </select>
    </div>

    {{-- Product picker + items --}}
    <div class="border rounded p-4">
      <div class="flex items-center gap-3 mb-3">
        <input type="text" placeholder="Search product..."
               x-model.debounce.300ms="productSearch"
               @input="fetchProducts"
               class="input">
        <button type="button" class="btn-primary" @click="fetchProducts">Search</button>
      </div>

      <template x-if="products.length">
        <div class="max-h-64 overflow-auto border rounded mb-3">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800 sticky top-0">
              <tr>
                <th class="px-3 py-2 text-left">Name</th>
                <th class="px-3 py-2 text-left">SKU</th>
                <th class="px-3 py-2 text-right">Price</th>
                <th class="px-3 py-2 text-right">Add</th>
              </tr>
            </thead>
            <tbody>
              <template x-for="p in products" :key="p.id">
                <tr class="border-t">
                  <td class="px-3 py-2" x-text="p.name"></td>
                  <td class="px-3 py-2" x-text="p.sku ?? '-'"></td>
                  <td class="px-3 py-2 text-right" x-text="money(p.price)"></td>
                  <td class="px-3 py-2 text-right">
                    <button type="button" class="btn-primary"
                      @click="addItem(p)">Add</button>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </template>

      <h3 class="font-semibold mb-2">Items</h3>
      <template x-if="items.length === 0">
        <p class="text-sm text-gray-500">No items added.</p>
      </template>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50 dark:bg-gray-800">
            <tr>
              <th class="px-3 py-2 text-left">Product</th>
              <th class="px-3 py-2 text-right">Price</th>
              <th class="px-3 py-2 text-right">Qty</th>
              <th class="px-3 py-2 text-right">Total</th>
              <th class="px-3 py-2 text-right">Remove</th>
            </tr>
          </thead>
          <tbody>
            <template x-for="(it, idx) in items" :key="it.key">
              <tr class="border-t">
                <td class="px-3 py-2">
                  <input type="hidden" :name="`items[${idx}][site_product_id]`" :value="it.id">
                  <input type="text" class="input" :name="`items[${idx}][name]`" x-model="it.name">
                </td>
                <td class="px-3 py-2 text-right">
                  <input type="number" step="0.01" class="input text-right"
                         :name="`items[${idx}][price]`" x-model.number="it.price">
                </td>
                <td class="px-3 py-2 text-right">
                  <input type="number" min="1" class="input text-right"
                         :name="`items[${idx}][qty]`" x-model.number="it.qty">
                </td>
                <td class="px-3 py-2 text-right" x-text="money(it.price * it.qty)"></td>
                <td class="px-3 py-2 text-right">
                  <button type="button" class="text-red-600 hover:underline" @click="removeItem(idx)">Remove</button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="label">Delivery Charge</label>
          <input type="number" step="0.01" class="input" name="delivery_charge" x-model.number="deliveryCharge">
        </div>
        <div class="md:col-span-2 text-right space-y-1">
          <div>Subtotal: <strong x-text="money(subtotal())"></strong></div>
          <div>Total: <strong x-text="money(total())"></strong></div>
        </div>
      </div>
    </div>


    <!-- cached product হলে -->
<template x-if="it.id">
  <input type="hidden" :name="`items[${idx}][site_product_id]`" :value="it.id">
</template>

<!-- live product হলে -->
<template x-if="!it.id">
  <input type="hidden" :name="`items[${idx}][remote_id]`" :value="it.remote_id">
</template>

    {{-- Hidden address fields to submit --}}
    <input type="hidden" name="billing_address" :value="customer.shipping">
    <input type="hidden" name="shipping_address" :value="customer.shipping">

    <div>
      <button class="btn-primary">Save Order</button>
    </div>
  </form>
</div>

@push('scripts')
<script>
function manualOrder(){
  return {
    siteId: '',
    products: [],
    productSearch: '',
    deliveryCharge: 0,
    status: 'pending',
    customer: {name:'', phone:'', email:'', shipping:''},
    items: [],

    init(){},

    onSiteChange(){
      if(!this.siteId) return;
      // default delivery charge
      fetch(`{{ url('/sites') }}/${this.siteId}/shipping-charge`)
        .then(r=>r.json()).then(j=>{
          this.deliveryCharge = Number(j.default_delivery_charge ?? 0);
        });
      // load initial products (no search)
      this.fetchProducts();
    },

    fetchProducts(){
      if(!this.siteId) return;
      const q = this.productSearch ? `?search=${encodeURIComponent(this.productSearch)}` : '';
      fetch(`{{ url('/sites') }}/${this.siteId}/products${q}`)
        .then(r=>r.json()).then(j=> this.products = j);
    },

    addItem(p){
      this.items.push({
        key: crypto.randomUUID(),
        id: p.id,
        name: p.name,
        price: Number(p.price ?? 0),
        qty: 1,
      });
    },

    removeItem(idx){ this.items.splice(idx,1); },

    subtotal(){
      return this.items.reduce((s,i)=> s + (Number(i.price)*Number(i.qty)), 0);
    },

    total(){
      return this.subtotal() + Number(this.deliveryCharge ?? 0);
    },

    money(v){ return new Intl.NumberFormat('en-BD', {style:'currency', currency:'BDT'}).format(v||0); }
  }
}
</script>
@endpush
@endsection
