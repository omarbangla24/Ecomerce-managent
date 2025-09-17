@extends('layouts.app')

@section('title', 'Add Site')

@section('content')
  <h1 class="text-2xl font-bold mb-4">Add WooCommerce Site</h1>

  <form method="POST" action="{{ route('sites.store') }}" class="space-y-4 max-w-2xl">
    @csrf

    <div>
      <label class="label">Name</label>
      <input name="name" value="{{ old('name') }}" class="input" required>
      @error('name') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
      <label class="label">Domain (https://...)</label>
      <input name="domain" type="url" value="{{ old('domain') }}" class="input" required>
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

    <button type="submit" class="btn-primary">Save</button>
    <a href="{{ route('sites.index') }}" class="ml-2">Cancel</a>
  </form>
@endsection
