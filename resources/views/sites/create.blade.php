@extends('layouts.app')

@section('title', 'Add Site')

@section('content')
  <h1 class="text-2xl font-bold mb-4">Add WooCommerce Site</h1>

  <form method="POST" action="{{ route('sites.store') }}" class="space-y-8 max-w-3xl">
    @csrf

    {{-- Woo API --}}
    <section class="space-y-4">
      <h2 class="text-lg font-semibold">WooCommerce API</h2>

      <div>
        <label class="label">Name</label>
        <input name="name" value="{{ old('name') }}" class="input" required>
        @error('name') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Domain (https://...)</label>
        <input name="domain" type="url" placeholder="https://example.com" value="{{ old('domain') }}" class="input" required>
        @error('domain') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Consumer Key</label>
        <input name="consumer_key" value="{{ old('consumer_key') }}" class="input" required>
        @error('consumer_key') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Consumer Secret</label>
        <input name="consumer_secret" value="{{ old('consumer_secret') }}" class="input" required>
        @error('consumer_secret') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>
    </section>

    {{-- Defaults --}}
    <section class="space-y-4">
      <h2 class="text-lg font-semibold">Defaults</h2>

      <div>
        <label class="label">Default Delivery Charge (৳)</label>
        <input name="default_delivery_charge" type="number" step="0.01" min="0"
               value="{{ old('default_delivery_charge') }}" class="input">
        @error('default_delivery_charge') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>
    </section>

    {{-- Webhook --}}
    <section class="space-y-2">
      <h2 class="text-lg font-semibold">Webhook</h2>
      <div>
        <label class="label">Webhook Secret (optional)</label>
        <input name="webhook_secret" value="{{ old('webhook_secret') }}" class="input">
        @error('webhook_secret') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
        <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
          WooCommerce &rarr; Settings &rarr; Advanced &rarr; Webhooks এ একই secret সেট দিন।
          Delivery URL সেভ করার পর দেখুন: <code>/api/webhooks/woocommerce/{site_id}</code>
        </p>
      </div>
    </section>

    {{-- Branding / Invoice --}}
    <section class="space-y-4">
      <h2 class="text-lg font-semibold">Branding &amp; Invoice</h2>

      <div>
        <label class="label">Company Name</label>
        <input name="company_name" value="{{ old('company_name') }}" class="input">
        @error('company_name') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Logo URL</label>
        <input name="logo_url" type="url" placeholder="https://..." value="{{ old('logo_url') }}" class="input">
        @error('logo_url') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Company Phone</label>
        <input name="company_phone" value="{{ old('company_phone') }}" class="input">
        @error('company_phone') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Company Address</label>
        <textarea name="company_address" rows="3" class="input">{{ old('company_address') }}</textarea>
        @error('company_address') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div>
        <label class="label">Invoice Footer</label>
        <input name="invoice_footer" value="{{ old('invoice_footer') }}" class="input" placeholder="Thanks for your purchase!">
        @error('invoice_footer') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>
    </section>

    <div class="pt-2">
      <button type="submit" class="btn-primary">Save</button>
      <a href="{{ route('sites.index') }}" class="ml-2">Cancel</a>
    </div>
  </form>
@endsection
