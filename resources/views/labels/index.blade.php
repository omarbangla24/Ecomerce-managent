@extends('layouts.app')
@section('title','Label Templates')
@section('content')
<h1 class="text-2xl font-bold mb-4">Label Templates</h1>

@if(session('success'))
  <div class="mb-3 rounded border border-green-200 bg-green-50 px-3 py-2 text-green-800 dark:bg-green-900/30 dark:text-green-200">
    {{ session('success') }}
  </div>
@endif

<div class="grid md:grid-cols-2 gap-6">
  <div class="border rounded p-4">
    <h2 class="font-semibold mb-2">Create New</h2>
    {{-- Layout select --}}
<div class="mb-2" x-data>
  <label class="label">Layout</label>
  <div class="flex gap-4">
    <label class="inline-flex items-center gap-2">
      <input type="radio" name="layout" value="single" x-model="layout"> Single (4×6 / A6)
    </label>
    <label class="inline-flex items-center gap-2">
      <input type="radio" name="layout" value="grid" x-model="layout"> Grid (A4 multi-up)
    </label>
  </div>
</div>

{{-- GRID options --}}
<div x-show="layout==='grid'" class="grid grid-cols-2 gap-2 mb-2">
  <input class="input" type="number" name="grid[cols]" min="1" max="6" placeholder="Cols (e.g. 3)" value="3">
  <input class="input" type="number" name="grid[tile_w_mm]" min="20" max="100" placeholder="Tile width (mm)" value="65">
  <input class="input" type="number" name="grid[tile_h_mm]" min="10" max="60" placeholder="Tile height (mm)" value="18">
  <input class="input" type="number" name="grid[gap_mm]" min="0" max="10" placeholder="Gap (mm)" value="2">
  <select class="input" name="grid[source]">
    <option value="items">Per item</option>
    <option value="orders">Per order</option>
  </select>
  <label class="inline-flex items-center gap-2">
    <input type="checkbox" name="grid[show_border]" value="1" checked> Show borders
  </label>
</div>

    <form method="POST" action="{{ route('labels.store') }}" class="space-y-2">
      @csrf
      <div><label class="label">Name</label><input name="name" class="input" required></div>
      <div>
        <label class="label">Size</label>
        <select name="size" class="input" x-data="{s:'4x6'}" x-model="s">
          <option value="4x6">4×6 in</option>
          <option value="a6">A6</option>
          <option value="custom">Custom (mm)</option>
        </select>
        <div class="flex gap-2 mt-2" x-show="s==='custom'">
          <input name="width_mm"  class="input" type="number" min="30" max="300" placeholder="Width (mm)">
          <input name="height_mm" class="input" type="number" min="30" max="300" placeholder="Height (mm)">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-2">
        @php $fields=['logo','site','order_number','consignment','tracking','customer','phone','address','items','cod_amount','date','brand_line']; @endphp
        @foreach($fields as $f)
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="config[show][{{ $f }}]" value="1" {{ in_array($f,['site','order_number','consignment','tracking','customer','phone','cod_amount','date']) ? 'checked' : '' }}>
            {{ ucwords(str_replace('_',' ',$f)) }}
          </label>
        @endforeach
      </div>

      <div><label class="label">Brand line</label><input name="config[brand_line]" class="input" placeholder="e.g. Thank you for shopping!"></div>
      <div><label class="label">Logo URL</label><input name="config[logo_url]" class="input" placeholder="https://.../logo.png"></div>
      <div><label class="label">Font (px)</label><input name="config[font_base_px]" class="input" type="number" min="8" max="20" value="12"></div>
      <div>
        <label class="label">Alignment</label>
        <select name="config[alignment]" class="input">
          <option value="left">Left</option>
          <option value="center">Center</option>
        </select>
      </div>
      <label class="inline-flex items-center gap-2 mt-2">
        <input type="checkbox" name="is_default" value="1"> Set as default
      </label>
      <button class="btn-primary mt-2">Save</button>
    </form>
  </div>

  <div class="border rounded p-4 overflow-x-auto">
    <h2 class="font-semibold mb-2">Existing</h2>
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr><th class="px-3 py-2 text-left">Name</th><th class="px-3 py-2">Size</th><th class="px-3 py-2">Default</th><th class="px-3 py-2">Actions</th></tr>
      </thead>
      <tbody>
        @forelse($templates as $t)
          <tr class="border-t">
            <td class="px-3 py-2">{{ $t->name }}</td>
            <td class="px-3 py-2">{{ strtoupper($t->size) }}</td>
            <td class="px-3 py-2 text-center">{{ $t->is_default ? '✔' : '—' }}</td>
            <td class="px-3 py-2">
              {{-- Keep simple: you can add edit form or delete --}}
              <form method="POST" action="{{ route('labels.destroy',$t) }}" onsubmit="return confirm('Delete template?')" class="inline">
                @csrf @method('DELETE')
                <button class="rounded border px-2 py-1">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">No templates</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
