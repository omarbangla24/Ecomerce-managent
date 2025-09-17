<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Laravel'))</title>
<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Vite assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])


<script>
  (function () {
    const KEY = 'theme';
    const mqDark = window.matchMedia('(prefers-color-scheme: dark)');
    const saved = localStorage.getItem(KEY);
    const isDark = saved ? saved === 'dark' : mqDark.matches;

    function apply(dark) {
      document.documentElement.classList.toggle('dark', dark);
      localStorage.setItem(KEY, dark ? 'dark' : 'light');
      const icon = document.getElementById('theme-toggle-icon');
      if (icon) icon.textContent = dark ? '🌙' : '☀️';
    }

    // Initial apply (before paint)
    apply(isDark);

    // Optional: live-sync with OS changes (only if user hasn't chosen manually)
    mqDark.addEventListener?.('change', (e) => {
      const manual = localStorage.getItem(KEY);
      if (!manual) apply(e.matches);
    });

    window.__toggleTheme = function () {
      apply(!document.documentElement.classList.contains('dark'));
    };
  })();
</script>

</head>
<body class="font-sans antialiased bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-gray-100">
    <div class="min-h-screen">
        @includeIf('partials.nav')

        <main class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8">
            {{-- Flash messages --}}
            @if (session('success'))
                <div class="mb-4 rounded bg-green-100 text-green-800 px-4 py-3">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Page content from children --}}
            @yield('content')
        </main>

        @includeIf('partials.footer')
    </div>

    @stack('scripts')
</body>
</html>
