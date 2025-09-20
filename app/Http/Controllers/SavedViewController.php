<?php
namespace App\Http\Controllers;

use App\Models\SavedView;
use Illuminate\Http\Request;

class SavedViewController extends Controller
{
    public function store(Request $req)
    {
        $data = $req->validate([
            'name'    => 'required|string|max:64',
            'context' => 'required|string|in:orders',
            'filters' => 'required|array',
            'columns' => 'required|array',
        ]);
        $data['user_id'] = auth()->id();
        SavedView::updateOrCreate(
            ['user_id'=>$data['user_id'], 'context'=>$data['context'], 'name'=>$data['name']],
            ['filters'=>$data['filters'], 'columns'=>$data['columns']]
        );
        return response()->json(['ok'=>true]);
    }

    public function list(Request $req)
    {
        $views = SavedView::where('user_id', auth()->id())
            ->where('context', $req->query('context','orders'))
            ->orderBy('name')->get(['id','name','filters','columns']);
        return response()->json($views);
    }
}
