<?php

namespace App\Http\Controllers;

use App\Models\LabelTemplate;
use App\Models\Order;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function index()
    {
        $templates = LabelTemplate::where(function($q){
            $q->whereNull('user_id')->orWhere('user_id', auth()->id());
        })->orderByDesc('is_default')->orderBy('name')->get();

        return view('labels.index', compact('templates'));
    }

    public function store(Request $r)
    {
        $data = $this->validateTemplate($r);
        $tpl = LabelTemplate::create($data + ['user_id'=>auth()->id()]);
        if ($tpl->is_default) {
            LabelTemplate::where('id','!=',$tpl->id)->update(['is_default'=>false]);
        }
        return back()->with('success','Template saved.');
    }

    public function update(Request $r, LabelTemplate $labelTemplate)
    {
        $this->authorizeOwner($labelTemplate);
        $data = $this->validateTemplate($r, updating:true);
        $labelTemplate->update($data);
        if ($data['is_default'] ?? false) {
            LabelTemplate::where('id','!=',$labelTemplate->id)->update(['is_default'=>false]);
        }
        return back()->with('success','Template updated.');
    }

    public function destroy(LabelTemplate $labelTemplate)
    {
        $this->authorizeOwner($labelTemplate);
        $labelTemplate->delete();
        return back()->with('success','Template deleted.');
    }
public function print(Request $r)
{
    $data = $r->validate([
        'order_ids'   => 'required|array|min:1',
        'order_ids.*' => 'integer|exists:orders,id',
        'template_id' => 'nullable|integer|exists:label_templates,id',
        'size'        => 'nullable|in:4x6,a6,custom',
        'width_mm'    => 'nullable|integer|min:30|max:300',
        'height_mm'   => 'nullable|integer|min:30|max:300',
        'config'      => 'nullable|array',

        // NEW: layout + grid
        'layout'            => 'nullable|in:single,grid',
        'grid'              => 'nullable|array',
        'grid.cols'         => 'nullable|integer|min:1|max:6',
        'grid.tile_w_mm'    => 'nullable|integer|min:20|max:100',
        'grid.tile_h_mm'    => 'nullable|integer|min:10|max:60',
        'grid.gap_mm'       => 'nullable|integer|min:0|max:10',
        'grid.show_border'  => 'nullable|boolean',
        'grid.source'       => 'nullable|in:items,orders',
    ]);

    $orders = \App\Models\Order::with(['site','items'])->whereIn('id',$data['order_ids'])->orderBy('id')->get();

    // base template
    $base = !empty($data['template_id'])
        ? \App\Models\LabelTemplate::findOrFail($data['template_id'])->effective()
        : \App\Models\LabelTemplate::defaults();

    $tpl = $base;

    // size override (single লেআউটের জন্য)
    if (!empty($data['size'])) {
        $tpl['size'] = $data['size'];
        if ($data['size'] === 'custom') {
            $tpl['width_mm']  = $data['width_mm']  ?? ($base['width_mm']  ?? 100);
            $tpl['height_mm'] = $data['height_mm'] ?? ($base['height_mm'] ?? 150);
        } else {
            $tpl['width_mm'] = $tpl['height_mm'] = null;
        }
    }

    // NEW: layout + grid override
    $cfg = $tpl['config'] ?? [];
    if (!empty($data['layout'])) $cfg['layout'] = $data['layout'];
    if (!empty($data['grid']) && is_array($data['grid'])) {
        $cfg['grid'] = array_replace($cfg['grid'] ?? [], $data['grid']);
    }

    // fields (show flags) normalize — আগের মতই
    $all = ['logo','site','order_number','consignment','tracking','customer','phone','address','items','cod_amount','date','brand_line'];
    if (isset($data['config']['show'])) {
        $show = array_fill_keys($all, false);
        foreach (array_keys($data['config']['show']) as $key) if (in_array($key,$all,true)) $show[$key] = true;
        $cfg['show'] = $show;
    }
    foreach (['brand_line','logo_url','alignment','font_base_px','gap_mm'] as $k) {
        if (isset($data['config'][$k])) $cfg[$k] = $data['config'][$k];
    }

    $tpl['config'] = $cfg;

    return view('labels.print', ['orders'=>$orders, 'tpl'=>$tpl]);
}



    protected function validateTemplate(Request $r, bool $updating=false): array
    {
        $v = $r->validate([
            'name'       => 'required|string|max:100',
            'size'       => 'required|in:4x6,a6,custom',
            'width_mm'   => 'nullable|integer|min:30|max:300',
            'height_mm'  => 'nullable|integer|min:30|max:300',
            'config'     => 'nullable|array',
            'is_default' => 'sometimes|boolean',
        ]);
        if ($v['size']==='custom') {
            $v['width_mm']  = $v['width_mm']  ?? 100;
            $v['height_mm'] = $v['height_mm'] ?? 150;
        } else {
            $v['width_mm'] = $v['height_mm'] = null;
        }
        $v['config'] = array_replace_recursive(LabelTemplate::defaults()['config'], $v['config'] ?? []);
        $v['is_default'] = (bool)($v['is_default'] ?? false);
        return $v;
    }

    protected function authorizeOwner(LabelTemplate $tpl): void
    {
        if ($tpl->user_id && $tpl->user_id !== auth()->id()) {
            abort(403);
        }
    }
}
