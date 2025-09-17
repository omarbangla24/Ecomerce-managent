@extends('layouts.app')

@section('title', 'Sites')

@section('content')
  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">Sites</h1>
    <a href="{{ route('sites.create') }}"
       class="inline-block bg-blue-600 text-white px-4 py-2 rounded">Add Site</a>
  </div>

  @if($sites->count())
    <div class="overflow-x-auto rounded border border-gray-200 dark:border-gray-700">
      <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th class="px-4 py-2 text-left">Name</th>
            <th class="px-4 py-2 text-left">Domain</th>
            <th class="px-4 py-2 text-left">Created</th>
            <th class="px-4 py-2 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          @foreach ($sites as $site)
            <tr>
              <td class="px-4 py-2">{{ $site->name }}</td>
              <td class="px-4 py-2">
                <a class="text-blue-600 hover:underline" href="{{ $site->domain }}" target="_blank" rel="noreferrer">
                  {{ $site->domain }}
                </a>
              </td>
              <td class="px-4 py-2">{{ $site->created_at->format('Y-m-d H:i') }}</td>
              <td class="px-4 py-2 text-right space-x-2">
                <a href="{{ route('sites.edit', $site) }}" class="text-indigo-600 hover:underline">Edit</a>
                <form action="{{ route('sites.destroy', $site) }}" method="POST" class="inline"
                      onsubmit="return confirm('Delete this site?')">
                  @csrf @method('DELETE')
                  <button class="text-red-600 hover:underline" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="mt-4">{{ $sites->links() }}</div>
  @else
    <p>No sites yet.</p>
  @endif
@endsection
