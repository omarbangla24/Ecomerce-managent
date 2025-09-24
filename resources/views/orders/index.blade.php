@extends('layouts.app')
@section('title', 'Orders')

@section('content')
<div class="space-y-4"
     x-data="bulkOrders({
        postUrl: '{{ route('orders.labels.print') }}',
        csrf: '{{ csrf_token() }}'
     })"
     x-cloak>

  <h1 class="text-2xl font-bold">Orders</h1>
<a href="{{ route('labels.index') }}" class="inline-flex items-center rounded border px-3 py-2">Manage Templates</a>

  {{-- Bulk toolbar --}}
  <div class="mb-3 flex gap-2">
    <button type="button"
            class="inline-flex items-center rounded border px-3 py-2"
            @click="openModal()"
            :disabled="selected.length===0">
      Print Labels
    </button>
    <span class="text-sm text-gray-500">Selected: <strong x-text="selected.length"></strong></span>
  </div>

  {{-- Filters (আপনার আগেরটাই রেখেছি) --}}
  <form method="GET" action="{{ route('orders.index') }}" class="grid gap-3 md:grid-cols-6">
    <select name="site_id" class="input">
      <option value="">All Sites</option>
      @foreach ($sites as $s)
        <option value="{{ $s->id }}" @selected(request('site_id') == $s->id)>{{ $s->name }}</option>
      @endforeach
    </select>
    <select name="status" class="input">
      @php $st = request('status'); @endphp
      <option value="">All Status</option>
      @foreach (['pending','processing','on-hold','completed','cancelled','refunded'] as $opt)
        <option value="{{ $opt }}" @selected($st === $opt)>{{ $opt }}</option>
      @endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" class="input" placeholder="From">
    <input type="date" name="to" value="{{ request('to') }}" class="input" placeholder="To">
    <input type="text" name="consignment_id" value="{{ request('consignment_id') }}" class="input" placeholder="Consignment ID">
    <div class="flex gap-2">
      <input type="text" name="q" value="{{ request('q') }}" class="input w-full" placeholder="Search (order#, phone, email)">
      <button class="inline-flex items-center rounded border px-3">Filter</button>
      @if (request()->query())
        <a href="{{ route('orders.index') }}" class="text-sm underline">Clear</a>
      @endif
    </div>
  </form>

  {{-- Orders table (checkbox গুলো এই scope-এর selected অ্যারে আপডেট করবে) --}}
  <div class="overflow-x-auto border rounded">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr>
          <th class="px-3 py-2">
            <input type="checkbox" @change="toggleAll($event)" x-ref="selectAll">
          </th>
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
              <input type="checkbox"
                     class="row-check"
                     data-id="{{ $o->id }}"
                     :checked="isSelected({{ $o->id }})"
                     @change="toggle({{ $o->id }}, $event.target.checked)">
            </td>
            <td class="px-3 py-2">
              <div class="font-medium">#{{ $o->number ?? ($o->remote_id ?? $o->id) }}</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">ID: {{ $o->id }}</div>
            </td>
            <td class="px-3 py-2">{{ $o->site?->name }}</td>
            <td class="px-3 py-2">
              <div>{{ $o->customer_name }}</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">
                {{ $o->customer_phone }} · {{ $o->customer_email }}
              </div>
            </td>
            <td class="px-3 py-2">{{ $o->status }}</td>
            <td class="px-3 py-2 text-right">{{ number_format((float) $o->total, 2) }}</td>
            <td class="px-3 py-2 text-xs">
              {{ $o->consignment_display ?? '—' }}<br>
              <span class="text-gray-500">{{ $o->tracking_display }}</span>
            </td>
            <td class="px-3 py-2">
              {{ optional($o->placed_at)->format('Y-m-d H:i') ?? '—' }}
            </td>

            {{-- Actions + Notes (আপনার আগের orderNotes ব্লক 그대로) --}}
            <td class="px-3 py-2">
              <a href="{{ route('orders.invoice',$o) }}" class="inline-flex items-center rounded border px-2 py-1">Invoice</a>

              <div class="mt-2 border rounded p-2"
                   x-data="orderNotes({
                     orderId: {{ $o->id }},
                     addUrl: '{{ route('orders.notes.add') }}',
                     listUrl: '{{ route('orders.notes.list', $o) }}',
                     baseUrl: '{{ url('/orders/notes') }}',
                     csrf: '{{ csrf_token() }}',
                     currentUserId: {{ auth()->id() ?? 'null' }}
                   })">
                <!-- (এখানে আপনার আগের orderNotes ইনপুট/লিস্ট/এডিট/ডিলিট UI অপরিবর্তিত রাখুন) -->
          <div class="mt-2 border rounded p-2"
     x-data="orderNotes({
       orderId: {{ $o->id }},
       addUrl: '{{ route('orders.notes.add') }}',
       listUrl: '{{ route('orders.notes.list', $o) }}',
       baseUrl: '{{ url('/orders/notes') }}',
       csrf: '{{ csrf_token() }}',
       currentUserId: {{ auth()->id() ?? 'null' }}
     })">
  <div class="flex gap-2 mb-2">
    <button type="button" class="inline-flex items-center rounded border px-2 py-1"
            :class="tab==='internal' ? 'bg-gray-100 dark:bg-gray-800' : ''"
            @click="switchTab('internal')">Internal Notes</button>
    <button type="button" class="inline-flex items-center rounded border px-2 py-1"
            :class="tab==='customer' ? 'bg-gray-100 dark:bg-gray-800' : ''"
            @click="switchTab('customer')">Order Notes</button>
  </div>

  <div class="flex gap-2 mb-2">
    <input x-model="text" class="input w-full" :placeholder="tab==='internal' ? 'Add internal note...' : 'Add order note (customer) ...'">
    <button class="btn-primary" @click="save()" :disabled="loading">Save</button>
  </div>

  <template x-if="notes.length===0">
    <div class="text-xs text-gray-500">No notes.</div>
  </template>

  <ul class="space-y-1 max-h-48 overflow-auto">
    <template x-for="n in notes" :key="n.id">
      <li class="text-xs border-b pb-2">
        <div x-show="editingId!==n.id">
          <div class="flex items-center gap-2">
            <span class="font-medium" x-text="n.user ?? 'System'"></span>
            <span class="text-gray-500" x-text="`· ${n.created}`"></span>
            <template x-if="n.updated && n.updated!==n.created">
              <span class="text-gray-400">(edited)</span>
            </template>
            <div class="ml-auto flex gap-1" x-show="!currentUserId || n.user_id===currentUserId">
              <button class="rounded border px-1.5 py-0.5" @click="startEdit(n)">Edit</button>
              <button class="rounded border px-1.5 py-0.5" @click="remove(n)">Delete</button>
            </div>
          </div>
          <div class="whitespace-pre-wrap mt-0.5" x-text="n.note"></div>
        </div>

        <div x-show="editingId===n.id">
          <textarea class="input w-full" rows="2" x-model="editingText"></textarea>
          <div class="mt-1 flex gap-1">
            <button class="btn-primary" @click="saveEdit()">Save</button>
            <button class="rounded border px-2 py-1" @click="cancelEdit()">Cancel</button>
          </div>
        </div>
      </li>
    </template>
  </ul>
</div>

              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">No orders found.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-3">{{ $orders->withQueryString()->links() }}</div>

  {{-- Print Modal (এখন একই scope) --}}
  <div x-show="modalOpen"
       @keydown.escape.window="closeModal()"
       class="fixed inset-0 z-50 flex items-center justify-center p-4"
       style="background: rgba(0,0,0,.45)">
    <div class="bg-white dark:bg-gray-900 rounded shadow max-w-lg w-full p-4"
         @click.outside="closeModal()">
      <h3 class="font-semibold mb-2">Print Labels</h3>
      <p class="text-sm mb-3">Selected: <strong x-text="selected.length"></strong> orders</p>

      <form method="POST" :action="postUrl" target="_blank" @submit="afterSubmit()">
        @csrf

        {{-- এখানে JSON নয়, proper array পাঠাচ্ছি --}}
        <template x-for="id in selected" :key="id">
          <input type="hidden" name="order_ids[]" :value="id">
        </template>

        <div class="mb-2">
          <label class="label">Use Saved Template</label>
          <select name="template_id" class="input">
            <option value="">— None (customize below) —</option>
            @foreach(\App\Models\LabelTemplate::orderByDesc('is_default')->orderBy('name')->get() as $tpl)
              <option value="{{ $tpl->id }}">{{ $tpl->name }}{{ $tpl->is_default ? ' (default)' : '' }}</option>
            @endforeach
          </select>
        </div>

        <div class="mb-2">
          <label class="label">Size</label>
          <select name="size" class="input" x-model="size">
            <option value="">Default</option>
            <option value="4x6">4×6 in</option>
            <option value="a6">A6</option>
            <option value="custom">Custom (mm)</option>
          </select>
          <div class="flex gap-2 mt-2" x-show="size==='custom'">
            <input name="width_mm" class="input" type="number" min="30" max="300" placeholder="Width (mm)">
            <input name="height_mm" class="input" type="number" min="30" max="300" placeholder="Height (mm)">
          </div>
        </div>

        <fieldset class="mb-3">
          <legend class="label mb-1">Fields</legend>
          <div class="grid grid-cols-2 gap-2 text-sm">
            <template x-for="f in fields" :key="f">
              <label class="inline-flex items-center gap-2">
                <input type="checkbox" :name="`config[show][${f}]`" value="1" :checked="defaultShow.includes(f)">
                <span x-text="labelize(f)"></span>
              </label>
            </template>
          </div>
        </fieldset>

        <div class="flex justify-end gap-2">
          <button type="button" class="rounded border px-3 py-1" @click="closeModal()">Cancel</button>
          <button class="btn-primary" :disabled="selected.length===0">Open Print</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Quick Import (যেমন ছিল তেমন) --}}
  <div class="mt-6 p-3 border rounded">
    <h3 class="font-semibold mb-2">Quick Import (Woo → This DB)</h3>
    <div class="flex flex-wrap gap-2">
      @foreach ($sites as $s)
        <form method="POST" action="{{ route('sites.import.recent', $s) }}"
              onsubmit="return confirm('Import last 7 days from {{ $s->name }}?');">
          @csrf
          <button class="inline-flex items-center rounded border px-3 py-1">
            Import recent · {{ $s->name }}
          </button>
        </form>
      @endforeach
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function bulkOrders({postUrl, csrf}) {
  return {
    postUrl, csrf,
    selected: [],
    modalOpen: false,
    size: '',
    fields: ['logo','site','order_number','consignment','tracking','customer','phone','address','items','cod_amount','date','brand_line'],
    defaultShow: ['site','order_number','consignment','tracking','customer','phone','cod_amount','date'],

    openModal(){ if (this.selected.length===0) { alert('Select orders first'); return; } this.modalOpen = true; },
    closeModal(){ this.modalOpen = false; },
    afterSubmit(){ this.closeModal(); },

    isSelected(id){ return this.selected.includes(id); },
    toggle(id, on){
      const i = this.selected.indexOf(id);
      if (on && i === -1) this.selected.push(id);
      if (!on && i > -1) this.selected.splice(i,1);
    },
    toggleAll(e){
      const on = e.target.checked;
      this.selected = [];
      document.querySelectorAll('input.row-check[data-id]').forEach(cb=>{
        cb.checked = on;
        if (on) this.selected.push(Number(cb.dataset.id));
      });
    },
    labelize(f){ return f.replace('_',' ').replace(/\b\w/g, c=>c.toUpperCase()); }
  }
}

// আপনার orderNotes() আগের মতোই রাখুন
function orderNotes({orderId, addUrl, listUrl, baseUrl, csrf, currentUserId}) {
  return {
    tab: 'internal',
    text: '',
    notes: [],
    loading: false,
    editingId: null,
    editingText: '',
    currentUserId: currentUserId,

    async init(){ this.fetchNotes(); },
    switchTab(t){ this.tab=t; this.fetchNotes(); },

    async fetchNotes(){
      try{
        const r = await fetch(`${listUrl}?type=${this.tab}`, {headers: {'Accept':'application/json'}});
        const j = await r.json();
        this.notes = j.ok ? j.notes : [];
      }catch(e){ console.error(e); this.notes=[]; }
    },

    async save(){
      const note = this.text.trim();
      if(!note) return;
      this.loading = true;
      try{
        const r = await fetch(addUrl, {
          method: 'POST',
          headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrf, 'Accept':'application/json'},
          body: JSON.stringify({order_id: orderId, type: this.tab, note})
        });
        const j = await r.json();
        if(j.ok){ this.notes.unshift(j.note); this.text = ''; } else { alert('Failed to save note'); }
      }catch(e){ alert('Network error'); }
      finally{ this.loading=false; }
    },

    startEdit(n){ this.editingId = n.id; this.editingText = n.note; },
    cancelEdit(){ this.editingId = null; this.editingText = ''; },

    async saveEdit(){
      const newText = this.editingText.trim();
      if(!newText) return;
      try{
        const r = await fetch(`${baseUrl}/${this.editingId}`, {
          method: 'PATCH',
          headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrf, 'Accept':'application/json'},
          body: JSON.stringify({note: newText})
        });
        if(r.status===403){ alert('You cannot edit this note.'); return; }
        const j = await r.json();
        if(j.ok){
          const idx = this.notes.findIndex(x=>x.id===this.editingId);
          if(idx>-1) this.notes[idx] = j.note;
          this.cancelEdit();
        }else{ alert('Failed to update note'); }
      }catch(e){ alert('Network error'); }
    },

    async remove(n){
      if(!confirm('Delete this note?')) return;
      try{
        const r = await fetch(`${baseUrl}/${n.id}`, {
          method: 'DELETE',
          headers: {'X-CSRF-TOKEN': csrf, 'Accept':'application/json'}
        });
        if(r.status===403){ alert('You cannot delete this note.'); return; }
        const j = await r.json();
        if(j.ok){ this.notes = this.notes.filter(x=>x.id!==n.id); }
        else{ alert('Failed to delete'); }
      }catch(e){ alert('Network error'); }
    }
  }
}
</script>
@endpush
