@extends('layouts.app')

@section('title', 'Edit Site')

@section('content')
  <h1 class="text-2xl font-bold mb-4">Edit Site</h1>

  <form method="POST" action="{{ route('sites.update', $site) }}" class="space-y-4 max-w-2xl">
    @csrf @method('PUT')

    <div>
      <label class="block font-medium mb-1">Name</label>
      <input name="name" value="{{ old('name', $site->name) }}" class="w-full border rounded px-3 py-2" required>
      @error('name') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
      <label class="block font-medium mb-1">Domain (https://...)</label>
      <input name="domain" type="url" value="{{ old('domain', $site->domain) }}" class="w-full border rounded px-3 py-2" required>
      @error('domain') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
      <label class="block font-medium mb-1">Consumer Key</label>
      <input name="consumer_key" value="{{ old('consumer_key', $site->consumer_key) }}" class="w-full border rounded px-3 py-2" required>
      @error('consumer_key') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
      <label class="block font-medium mb-1">Consumer Secret</label>
      <input name="consumer_secret" value="{{ old('consumer_secret', $site->consumer_secret) }}" class="w-full border rounded px-3 py-2" required>
      @error('consumer_secret') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Update</button>
    <a href="{{ route('sites.index') }}" class="ml-2">Cancel</a>
  </form>
@endsection
