<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;

class SiteController extends Controller
{
   public function index(Request $r)
{
    $q = trim($r->get('q',''));
    $sites = \App\Models\Site::query()
        ->when($q !== '', fn($qq)=> $qq->where(function($w) use ($q){
            $w->where('name','like',"%$q%")->orWhere('domain','like',"%$q%");
        }))
        ->latest()->paginate(10);
    return view('sites.index', compact('sites'));
}

    public function create()
    {
        return view('sites.create');
    }
// ...
public function store(Request $request)
{
    $data = $request->validate([
        'name'                 => 'required|string|max:255',
        'domain'               => 'required|url|max:255',
        'consumer_key'         => 'required|string|max:255',
        'consumer_secret'      => 'required|string|max:255',

        'default_delivery_charge' => 'nullable|numeric|min:0',
        'webhook_secret'          => 'nullable|string|max:255',

        'company_name'        => 'nullable|string|max:255',
        'logo_url'            => 'nullable|url|max:255',
        'company_address'     => 'nullable|string',
        'company_phone'       => 'nullable|string|max:32',
        'invoice_footer'      => 'nullable|string|max:255',
    ]);

    // চাইলে domain নরমালাইজ করতে পারেন (trailing slash বাদ)
    $data['domain'] = rtrim($data['domain'], '/');

    Site::create($data);

    return redirect()->route('sites.index')->with('success', 'Site added successfully.');
}

public function update(Request $request, Site $site)
{
    $data = $request->validate([
        'name'                 => 'required|string|max:255',
        'domain'               => 'required|url|max:255|unique:sites,domain,' . $site->id,
        'consumer_key'         => 'required|string|max:255',
        'consumer_secret'      => 'required|string|max:255',

        'default_delivery_charge' => 'nullable|numeric|min:0',
        'webhook_secret'          => 'nullable|string|max:255',

        'company_name'        => 'nullable|string|max:255',
        'logo_url'            => 'nullable|url|max:255',
        'company_address'     => 'nullable|string',
        'company_phone'       => 'nullable|string|max:32',
        'invoice_footer'      => 'nullable|string|max:255',
    ]);

    $data['domain'] = rtrim($data['domain'], '/');

    $site->update($data);

    return redirect()->route('sites.index')->with('success', 'Site updated successfully.');
}


    public function edit(Site $site)
    {
        return view('sites.edit', compact('site'));
    }



    public function destroy(Site $site)
    {
        $site->delete();

        return redirect()->route('sites.index')
            ->with('success', 'Site deleted successfully.');
    }
}
