@extends('layouts.app')

@section('title', 'Sites')

@section('content')
  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">WooCommerce Sites</h1>
    <a href="{{ route('sites.create') }}" class="btn-primary">+ Add Site</a>
  </div>

  @if (session('success'))
    <div class="mb-4 rounded border border-green-200 bg-green-50 px-4 py-2 text-green-800 dark:bg-green-900/30 dark:text-green-200">
      {{ session('success') }}
    </div>
  @endif

  <div class="mb-4">
    <form method="GET" action="{{ route('sites.index') }}" class="flex gap-2 items-center">
      <input type="text" name="q" value="{{ request('q') }}" class="input" placeholder="Search name/domain...">
      <button class="inline-flex items-center rounded border px-3 py-2">Search</button>
      @if(request()->has('q') && request('q')!=='')
        <a href="{{ route('sites.index') }}" class="text-sm underline ml-2">Clear</a>
      @endif
    </form>
  </div>

  <div class="overflow-x-auto border rounded">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr>
          <th class="px-3 py-2 text-left">Name</th>
          <th class="px-3 py-2 text-left">Domain</th>
          <th class="px-3 py-2 text-left">Company</th>
          <th class="px-3 py-2 text-right">Default Charge</th>
          <th class="px-3 py-2 text-left">Webhook</th>
          <th class="px-3 py-2 text-left">API Key</th>
          <th class="px-3 py-2 text-left">Updated</th>
          <th class="px-3 py-2 text-left">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($sites as $s)
          <tr class="border-t">
            <td class="px-3 py-2">
              <div class="font-medium">{{ $s->name }}</div>
              @if($s->logo_url)
                <img src="{{ $s->logo_url }}" alt="logo" class="mt-1 h-6 w-auto">
              @endif
            </td>
            <td class="px-3 py-2">
              <a href="{{ $s->domain }}" target="_blank" class="underline">{{ $s->domain }}</a>
            </td>
            <td class="px-3 py-2">
              <div>{{ $s->company_name ?? '—' }}</div>
              @if($s->company_phone)
                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $s->company_phone }}</div>
              @endif
            </td>
            <td class="px-3 py-2 text-right">
              {{ number_format((float)$s->default_delivery_charge, 2) }}
            </td>
            <td class="px-3 py-2">
              @if($s->webhook_secret)
                <span class="inline-flex items-center rounded bg-emerald-100 px-2 py-0.5 text-emerald-700 text-xs dark:bg-emerald-900/30 dark:text-emerald-200">set</span>
                <div class="text-[11px] text-gray-500 mt-1 dark:text-gray-400">
                  {{ url('/api/webhooks/woocommerce/'.$s->id) }}
                </div>
              @else
                <span class="inline-flex items-center rounded bg-rose-100 px-2 py-0.5 text-rose-700 text-xs dark:bg-rose-900/30 dark:text-rose-200">not set</span>
              @endif
            </td>
            <td class="px-3 py-2">
              {{-- Consumer key masked (last 4) --}}
              @php
                $ck = (string) $s->consumer_key;
                $masked = strlen($ck) > 4 ? str_repeat('•', max(0, strlen($ck)-4)).substr($ck,-4) : $ck;
              @endphp
              <span class="font-mono">{{ $masked }}</span>
            </td>
            <td class="px-3 py-2">
              <span class="text-xs text-gray-500 dark:text-gray-400">{{ optional($s->updated_at)->diffForHumans() }}</span>
            </td>
            <td class="px-3 py-2">
              <div class="flex items-center gap-2">
                <a href="{{ route('sites.edit', $s) }}" class="inline-flex items-center rounded border px-2 py-1">Edit</a>

                <form method="POST" action="{{ route('sites.destroy', $s) }}"
                      onsubmit="return confirm('Delete this site?');" class="inline">
                  @csrf @method('DELETE')
                  <button class="inline-flex items-center rounded border px-2 py-1">Delete</button>
                </form>

                {{-- (ঐচ্ছিক) ভবিষ্যতে Test Connection এন্ডপয়েন্ট দিলে এখানে বাটন রাখবেন --}}
                {{-- <button type="button" class="inline-flex items-center rounded border px-2 py-1"
                        onclick="alert('TODO: implement /sites/{id}/test')">Test</button> --}}
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
              No sites found.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    {{ $sites->withQueryString()->links() }}
  </div>
@endsection
