<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\WooOrderService;
use Illuminate\Http\Request;

class SiteSyncController extends Controller
{
    public function importRecent(Request $request, Site $site)
    {
        $svc = new WooOrderService($site);
        $res = $svc->importRecent(7, 50, 3); // last 7 days, up to 150 orders
        return back()->with('success', "Imported {$res['imported']} orders from {$site->name}");
    }

    public function importOne(Request $request, Site $site)
    {
        $data = $request->validate(['remote_id'=>'required|integer']);
        $svc = new WooOrderService($site);
        $res = $svc->importOne((int)$data['remote_id']);
        return back()->with('success', $res['ok'] ? "Imported order {$data['remote_id']}" : "Failed: ".$res['error']);
    }
}
