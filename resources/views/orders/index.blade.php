@extends('layouts.app')
@section('title','Orders')

@section('content')
<div x-data="ordersIndex()" x-init="init()" class="space-y-4">
  {{-- Filters --}}
  <form method="GET" action="{{ route('orders.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3">
    <select name="site_id" class="input">
      <option value="">All Sites</option>
      @foreach($sites as $s)
        <option value="{{ $s->id }}" @selected(request('site_id')==$s->id)>{{ $s->name }}</option>
      @endforeach
    </select>

    <select name="status" class="input">
      <option value="">All Status</option>
      @foreach($statuses as $st)
        <option value="{{ $st }}" @selected(request('status')==$st)>{{ $st }}</option>
      @endforeach
    </select>

    <input type="date" name="from" value="{{ request('from') }}" class="input">
    <input type="date" name="to" value="{{ request('to') }}" class="input">
    <input type="text" name="consignment_id" value="{{ request('consignment_id') }}" placeholder="ConsignmentID" class="input">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search" class="input">

    <div class="md:col-span-6 flex gap-2">
      <button class="btn-primary">Filter</button>
      <a href="{{ route('orders.export.csv', request()->query()) }}" class="inline-flex items-center rounded border px-4 py-2">Export CSV</a>

      {{-- Bulk: Steadfast --}}
      <button type="button" class="inline-flex items-center rounded border px-4 py-2"
              @click="sendSelectedToCourier('steadfast')">Send to Steadfast</button>

      {{-- Print --}}
      <button type="button" class="inline-flex items-center rounded border px-4 py-2"
              @click="openPrint()">Print</button>

      {{-- Column menu --}}
      <div class="ml-auto relative" @click.outside="showCols=false">
        <button type="button" class="inline-flex items-center rounded border px-3 py-2" @click="showCols=!showCols">Columns</button>
        <div x-show="showCols" class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 border rounded shadow p-2 z-10">
          <template x-for="(label,key) in columns" :key="key">
            <label class="flex items-center gap-2 text-sm py-1">
              <input type="checkbox" :checked="visible[key]" @change="toggleCol(key)">
              <span x-text="label"></span>
            </label>
          </template>
        </div>
      </div>
    </div>
  </form>

  {{-- Table --}}
  <div class="overflow-x-auto border rounded">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr>
          <th class="px-3 py-2"><input type="checkbox" @change="toggleAll($event)"></th>
          <template x-for="(label,key) in columns" :key="key">
            <th class="px-3 py-2" x-show="visible[key]" x-text="label"></th>
          </template>
          <th class="px-3 py-2 text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        @foreach($orders as $o)
          <tr class="border-t">
            <td class="px-3 py-2">
              <input type="checkbox" value="{{ $o->id }}" x-model="selected">
            </td>

            {{-- ID --}}
            <td class="px-3 py-2" x-show="visible.id">{{ $o->id }}</td>

            {{-- Site --}}
            <td class="px-3 py-2" x-show="visible.site">{{ optional($o->site)->name }}</td>

            {{-- Number --}}
            <td class="px-3 py-2" x-show="visible.number">{{ $o->number ?? $o->remote_id }}</td>

            {{-- Status (inline dropdown) --}}
            <td class="px-3 py-2" x-show="visible.status">
              <select class="input"
                @change="updateStatus({{ $o->id }}, $event.target.value, $event.shiftKey)"
              >
                @foreach($statuses as $st)
                  <option value="{{ $st }}" @selected($o->status===$st)>{{ $st }}</option>
                @endforeach
              </select>
              <div class="text-xs text-gray-500 mt-1">Shift+Change ⇒ also push to Woo</div>
            </td>

            {{-- Total --}}
            <td class="px-3 py-2 text-right" x-show="visible.total">{{ number_format($o->total,2) }}</td>

            {{-- Customer --}}
            <td class="px-3 py-2" x-show="visible.customer_name">{{ $o->customer_name }}</td>
            <td class="px-3 py-2" x-show="visible.customer_phone">{{ $o->customer_phone }}</td>

            {{-- Consignment/Tracking --}}
            <td class="px-3 py-2" x-show="visible.consignment_id">{{ $o->consignment_id }}</td>
            <td class="px-3 py-2" x-show="visible.tracking_code">{{ $o->tracking_code }}</td>

            {{-- Placed --}}
            <td class="px-3 py-2" x-show="visible.placed_at">{{ optional($o->placed_at)->format('Y-m-d H:i') }}</td>

            {{-- Actions: inline note --}}
            <td class="px-3 py-2 text-right">
              <div class="flex items-center justify-end gap-2">
                <input type="text" placeholder="Add note & Enter"
                  class="input w-56"
                  @keydown.enter.prevent="addNote({{ $o->id }}, $event.target.value); $event.target.value='';"
                >
                <button type="button" class="inline-flex items-center rounded border px-2 py-1"
                  @click="sendSingleToCourier({{ $o->id }}, 'steadfast')">Send</button>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div>{{ $orders->links() }}</div>

  {{-- Hidden print form --}}
  <form id="printForm" method="POST" action="{{ route('orders.print') }}" target="_blank" class="hidden">
    @csrf
    <input type="hidden" name="selected_ids" id="print_selected_ids">
    <input type="hidden" name="cols" id="print_cols">
    <input type="hidden" name="select_all" id="print_select_all" value="0">
    {{-- pass current filters for select_all case --}}
    @foreach(request()->query() as $k=>$v)
      <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
  </form>
</div>

@push('scripts')
<script>
function ordersIndex(){
  const COL_KEY='orders.visible.v1';
  return {
    showCols:false,
    columns: @json($columns),
    visible: {},
    selected: [],

    init(){
      const saved = localStorage.getItem(COL_KEY);
      this.visible = saved ? JSON.parse(saved) : Object.keys(this.columns).reduce((m,k)=> (m[k]=true,m),{});
    },
    toggleCol(k){
      this.visible[k] = !this.visible[k];
      localStorage.setItem(COL_KEY, JSON.stringify(this.visible));
    },
    toggleAll(ev){
      const check = ev.target.checked;
      const checkboxes = document.querySelectorAll('tbody input[type=checkbox][x-model="selected"]');
      // Alpine binds automatically; just set selected to all IDs on page
      if(check) {
        this.selected = Array.from(checkboxes).map(cb=>cb.value);
      } else {
        this.selected = [];
      }
    },
    async addNote(orderId, note){
      if(!note) return;
      const r = await fetch('{{ route('orders.notes.add') }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({order_id:orderId, note})
      });
      if(!r.ok){ alert('Note failed'); }
    },
    async updateStatus(orderId, status, pushRemote){
      const r = await fetch(`{{ url('/orders') }}/${orderId}/status`, {
        method:'PATCH',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({status, push_remote: !!pushRemote})
      });
      if(!r.ok){
        const j = await r.json().catch(()=>({}));
        alert('Status update failed: '+(j.message||''));
      }
    },
    async sendSelectedToCourier(slug){
      if(this.selected.length===0){ alert('No orders selected'); return; }
      const r = await fetch('{{ route('shipments.send') }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({courier_slug: slug, order_ids: this.selected.map(Number)})
      });
      if(!r.ok){ alert('Courier send failed'); return; }
      location.reload();
    },
    async sendSingleToCourier(orderId, slug){
      const r = await fetch(`{{ url('/shipments') }}/${orderId}/send`, {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({courier_slug: slug})
      });
      if(!r.ok){ alert('Courier send failed'); return; }
      location.reload();
    },
    openPrint(){
      const f = document.getElementById('printForm');
      document.getElementById('print_selected_ids').value = JSON.stringify(this.selected.map(Number));
      // current visible columns only
      const cols = Object.keys(this.columns).filter(k=>this.visible[k]).join(',');
      document.getElementById('print_cols').value = cols;
      f.submit();
    }
  }
}
</script>
@endpush
@endsection
