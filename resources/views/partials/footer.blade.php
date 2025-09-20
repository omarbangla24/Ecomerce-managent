<footer class="border-t border-gray-200 dark:border-gray-700 mt-10">
  <div class="max-w-6xl mx-auto px-4 py-6 text-sm text-gray-500">
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
      <p>&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
      <nav class="space-x-3">
        <a href="{{ url('/') }}" class="hover:underline">Home</a>
        <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
        <a href="{{ route('sites.index') }}" class="hover:underline">Sites</a>
      </nav>
    </div>
  </div>
</footer>
