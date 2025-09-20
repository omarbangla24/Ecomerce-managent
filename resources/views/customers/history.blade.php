@extends('layouts.app')
@section('title','Customer History')

@section('content')
<div x-data="custHist()" x-init="init()" class="max-w-5xl space-y-4">
  <h1 class="text-2xl font-bold">Customer History</h1>

  <input type="text" class="input" placeholder="Name / Phone / Email"
         x-model.debounce.300ms="q" @input="search">

  <template x-if="rows.length===0 && q.length>=3">
    <p class="text-sm text-gray-500">No results</p>
  </template>

  <div class="border rounded overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr>
          <th class="px-3 py-2">ID</th>
          <th class="px-3 py-2">Site</th>
          <th class="px-3 py-2">Order #</th>
          <th class="px-3 py-2">Status</th>
          <th class="px-3 py-2 text-right">Total</th>
          <th class="px-3 py-2">Customer</th>
          <th class="px-3 py-2">Phone</th>
          <th class="px-3 py-2">Email</th>
          <th class="px-3 py-2">Placed</th>
        </tr>
      </thead>
      <tbody>
        <template x-for="r in rows" :key="r.id">
          <tr class="border-t">
            <td class="px-3 py-2" x-text="r.id"></td>
            <td class="px-3 py-2" x-text="r.site?.name || ''"></td>
            <td class="px-3 py-2" x-text="r.number || r.remote_id"></td>
            <td class="px-3 py-2" x-text="r.status"></td>
            <td class="px-3 py-2 text-right" x-text="Number(r.total).toFixed(2)"></td>
            <td class="px-3 py-2" x-text="r.customer_name"></td>
            <td class="px-3 py-2" x-text="r.customer_phone"></td>
            <td class="px-3 py-2" x-text="r.customer_email"></td>
            <td class="px-3 py-2" x-text="r.placed_at"></td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</div>

@push('scripts')
<script>
function custHist(){
  return {
    q:'', rows:[],
    init(){},
    async search(){
      if(this.q.length<3){ this.rows=[]; return; }
      const r = await fetch('{{ route('customers.history.search') }}?q='+encodeURIComponent(this.q));
      if(r.ok){ this.rows = await r.json(); }
    }
  }
}
</script>
@endpush
@endsection
