<nav class="bg-white/80 dark:bg-gray-800/80 backdrop-blur border-b border-gray-200 dark:border-gray-700">
  <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
    <a href="{{ route('dashboard') }}" class="font-semibold">
      {{ config('app.name', 'Laravel') }}
    </a>

    <div class="flex items-center gap-3">
      <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
      <a href="{{ route('sites.index') }}" class="hover:underline">Sites</a>

      <button
        type="button"
        class="inline-flex items-center justify-center w-9 h-9 rounded border border-gray-300/70 dark:border-gray-600/60
               hover:bg-gray-100 dark:hover:bg-gray-700"
        onclick="__toggleTheme()"
        aria-label="Toggle theme"
        title="Toggle theme"
      >
        <span id="theme-toggle-icon">☀️</span>
      </button>

      <form method="POST" action="{{ route('logout') }}" class="inline">
        @csrf
        <button type="submit" class="hover:underline">Logout</button>
      </form>
    </div>
  </div>
</nav>
