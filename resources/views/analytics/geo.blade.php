@extends('layouts.app')
@section('title','Geo Analytics')

@section('content')
<div class="space-y-4">
  <h1 class="text-2xl font-bold">Orders by District</h1>
  <div id="map" style="height: 540px; border-radius: 12px; overflow: hidden;"></div>
</div>

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(async function(){
  const data = await (await fetch('{{ route('analytics.geo.data') }}')).json();

  // TODO: bd-districts GeoJSON ফাইলটি public/geo/bd-districts.json হিসেবে রাখুন
  const geo = await (await fetch('/geo/bd-districts.json')).json();

  const index = {};
  data.forEach(r => index[(r.district||'').toLowerCase()] = r);

  const map = L.map('map').setView([23.7, 90.4], 6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 12 }).addTo(map);

  function style(f){
    const name = (f.properties.name || '').toLowerCase();
    const m = index[name];
    const c = m ? m.c : 0;
    // simple color scale
    const color = c>500?'#08306b':c>200?'#2171b5':c>100?'#4292c6':c>50?'#6baed6':c>20?'#9ecae1':c>0?'#c6dbef':'#f7fbff';
    return { fillColor: color, weight:1, opacity:1, color:'#fff', dashArray:'', fillOpacity:0.9 };
  }

  function onEachFeature(feature, layer){
    const name = feature.properties.name;
    const m = index[(name||'').toLowerCase()];
    layer.bindPopup(`<strong>${name}</strong><br>Orders: ${m?m.c:0}<br>Amount: ৳${m?Number(m.amt).toFixed(2):'0.00'}`);
  }

  L.geoJSON(geo, {style, onEachFeature}).addTo(map);
})();
</script>
@endpush
@endsection
