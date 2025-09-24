@php
  $cfg  = $tpl['config'] ?? [];
  $font = (int)($cfg['font_base_px'] ?? 12);
  $layout = $cfg['layout'] ?? 'single';

  // page size
  if (($tpl['size'] ?? '4x6')==='4x6')      $pageSize = '4in 6in';
  elseif(($tpl['size'] ?? '')==='a6')       $pageSize = '105mm 148mm';
  elseif(($tpl['size'] ?? '')==='custom')   $pageSize = ($tpl['width_mm'] ?? 100).'mm '.($tpl['height_mm'] ?? 150).'mm';
  else /* fallback */                       $pageSize = 'A4';

  // GRID config
  $g = $cfg['grid'] ?? [];
  $gCols = $g['cols'] ?? 3;
  $gW    = $g['tile_w_mm'] ?? 65;
  $gH    = $g['tile_h_mm'] ?? 18;
  $gGap  = $g['gap_mm'] ?? 2;
  $gBorder = $g['show_border'] ?? true;
  $source = $g['source'] ?? 'items';

  // simple color maps (আপনি চাইলে বাড়িয়ে নেবেন)
  function color_hex($name){
      $map = ['Black'=>'#000000','Ash'=>'#B2BEB5','Blue'=>'#1E3A8A','Navy'=>'#001F3F','White'=>'#FFFFFF','Red'=>'#B91C1C'];
      return $map[$name] ?? '#333333';
  }
  function text_on($hex){ return '#FFFFFF'; } // সিম্পল—ডার্ক ব্যাকগ্রাউন্ডে সাদা লেখা
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Labels</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  @page { size: {{ $layout==='grid' ? 'A4' : $pageSize }}; margin: {{ $layout==='grid' ? '5mm' : '0' }}; }
  html, body { margin:0; padding:0; }
  body { font-family: ui-sans-serif,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial; font-size: {{ $font }}px; }

  /* SINGLE (4x6) — আপনার আগের স্টাইল ইয়থা-কপি */
  .sheet { page-break-after: always; display:flex; align-items:stretch; justify-content:stretch; width:100%; height:100%; }
  .label { box-sizing: border-box; padding: 8mm; width: 100%; height: 100%; display:flex; flex-direction:column; gap: {{ (int)($cfg['gap_mm'] ?? 3) }}mm; border: 1px dashed #ddd; }
  .row { display:flex; align-items:flex-start; justify-content:space-between; gap: 6px; }
  .muted { color:#666; font-size: {{ max(10,$font-2) }}px; }
  .bold { font-weight: 700; }
  .big  { font-size: {{ max(14,$font+2) }}px; line-height: 1.2; }
  .center { text-align:center; }
  .items { font-size: {{ max(10,$font-2) }}px; }
  .divider { border-top: 1px dashed #aaa; margin: 2mm 0; }
  .addr { white-space: pre-wrap; }

  /* GRID (A4 multi-up) */
  .sheet-grid{
    display:grid;
    grid-template-columns: repeat({{ $gCols }}, {{ $gW }}mm);
    grid-auto-rows: {{ $gH }}mm;
    gap: {{ $gGap }}mm;
    page-break-after: always;
  }
  .tile{
    box-sizing:border-box;
    padding: 1.5mm;
    border: {{ $gBorder ? '1px solid #999' : 'none' }};
    display:flex; flex-direction:column; justify-content:center;
  }
  .sku{ font-weight:600; line-height:1.15; }
  .small{ font-size: {{ max(9,$font-1) }}px; line-height:1.3; }
  .badge{
    display:inline-block; padding: 0 2mm; border-radius:2px;
    line-height:1.3; margin-right: 1mm;
  }
  @media print { .noprint{ display:none; } }
</style>
</head>
<body>

<div class="noprint" style="padding:8px; background:#f6f6f6; border-bottom:1px solid #ddd">
  <button onclick="window.print()">Print</button>
</div>

@if($layout==='grid')
  {{-- GRID: প্রতি আইটেম/অর্ডার টাইল --}}
  <section class="sheet-grid">
    @foreach($orders as $o)
      @if($source==='items')
        @foreach($o->items as $it)
          @php
            $sku  = $it->sku ?? $it->remote_id ?? $it->name ?? ($o->number ?? $o->id);
            $lot  = $it->meta['lot']    ?? $it->attributes['lot']    ?? null;
            $size = $it->meta['size']   ?? $it->attributes['size']   ?? null;
            $carat= $it->meta['carat']  ?? $it->attributes['carat']  ?? null; // "9k" এর মত
            $color= $it->meta['color']  ?? $it->attributes['color']  ?? null;
            $bg   = $color ? color_hex($color) : null;
            $fg   = $color ? text_on($bg) : null;
          @endphp
          <div class="tile">
            <div class="sku">{{ $sku }}</div>
            @if($carat)<div class="small">{{ $carat }}</div>@endif
            @if($lot)<div class="small">{{ $lot }}</div>@endif
            <div class="small">
              @if($color)
                <span class="badge" style="background: {{ $bg }}; color: {{ $fg }}">{{ $color }}</span>
              @endif
              @if($size)<span>{{ $size }}</span>@endif
            </div>
          </div>
        @endforeach
      @else
        {{-- প্রতিটি অর্ডার থেকে ১টি টাইল --}}
        <div class="tile">
          <div class="sku">#{{ $o->number ?? $o->remote_id ?? $o->id }}</div>
          <div class="small">{{ $o->customer_name }}</div>
        </div>
      @endif
    @endforeach
  </section>
@else
  {{-- SINGLE (আগের 4x6/A6 লেআউট) --}}
  @foreach($orders as $o)
    <section class="sheet">
      <div class="label">
        {{-- ... আগের single লেআউটের কনটেন্ট অপরিবর্তিত রাখুন ... --}}
      </div>
    </section>
  @endforeach
@endif

</body>
</html>
