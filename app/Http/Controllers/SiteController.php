<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function index()
    {
        $sites = Site::latest()->paginate(10);
        return view('sites.index', compact('sites'));
    }

    public function create()
    {
        return view('sites.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'domain'          => 'required|url|unique:sites,domain',
            'consumer_key'    => 'required|string',
            'consumer_secret' => 'required|string',
        ]);

        Site::create($data);

        return redirect()->route('sites.index')
            ->with('success', 'WooCommerce site added successfully.');
    }

    public function edit(Site $site)
    {
        return view('sites.edit', compact('site'));
    }

    public function update(Request $request, Site $site)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'domain'          => 'required|url|unique:sites,domain,' . $site->id,
            'consumer_key'    => 'required|string',
            'consumer_secret' => 'required|string',
        ]);

        $site->update($data);

        return redirect()->route('sites.index')
            ->with('success', 'Site updated successfully.');
    }

    public function destroy(Site $site)
    {
        $site->delete();

        return redirect()->route('sites.index')
            ->with('success', 'Site deleted successfully.');
    }
}
