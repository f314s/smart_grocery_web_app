@php
    use Illuminate\Support\Facades\Request;

    $navItems = [
        ['href' => '/', 'label' => 'Home'],
        ['href' => '/products', 'label' => 'Products'],
        ['href' => '/recipes/plan', 'label' => 'Recipe planner'],
        ['href' => '/quick-list', 'label' => 'Quick list'],
    ];
@endphp

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{ mobileOpen: false }"
    @keydown.escape.window="mobileOpen = false"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Smart Grocery List Maker') }}</title>

    {{-- Web fonts: pair a characterful display face with a neutral sans. --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link
        href="https://fonts.bunny.net/css?family=fraunces:400,500,600,700|inter:400,500,600,700|jetbrains-mono:400,600&display=swap"
        rel="stylesheet"
    />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>
<body class="min-h-screen flex flex-col font-sans antialiased">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-field focus:bg-primary focus:text-primary-content focus:shadow">
        Skip to main content
    </a>

    <header class="bg-base-100/95 backdrop-blur border-b border-base-content/10 sticky top-0 z-30">
        <div class="max-w-screen-xl mx-auto flex items-center gap-4 px-4 md:px-8 py-3">
            <x-app-brand />

            <nav
                id="primary-nav-panel"
                class="mobile-nav-panel hidden md:flex flex-1 items-center justify-center"
                aria-label="Primary"
                :class="{ 'flex': mobileOpen }"
                x-cloak
            >
                <ul class="flex flex-col md:flex-row items-stretch md:items-center gap-1 md:gap-2 w-full md:w-auto mt-4 md:mt-0">
                    @foreach ($navItems as $item)
                        @php
                            $isCurrent = Request::is(trim($item['href'], '/')) || ($item['href'] === '/' && Request::path() === '/');
                            $linkClass = 'touch-target inline-flex items-center justify-center px-3 py-2 md:py-1.5 rounded-field text-sm font-medium transition-colors focus:outline-none';
                            $activeClass = 'bg-primary/10 text-primary';
                            $idleClass = 'text-base-content/80 hover:bg-base-200 hover:text-base-content';
                        @endphp
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                @if ($isCurrent) aria-current="page" @endif
                                class="{{ $linkClass }} {{ $isCurrent ? $activeClass : $idleClass }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex-1 md:flex-none flex items-center justify-end gap-2">
                <x-theme-toggle />
                <button
                    type="button"
                    class="touch-target md:hidden inline-flex items-center justify-center rounded-field border border-base-content/15 bg-base-100 hover:bg-base-200 focus:outline-none"
                    aria-label="Toggle navigation"
                    :aria-expanded="mobileOpen.toString()"
                    aria-controls="primary-nav-panel"
                    @click="mobileOpen = !mobileOpen"
                >
                    <svg x-show="!mobileOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    <svg x-show="mobileOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        {{-- Backdrop for the mobile nav drawer. --}}
        <div
            class="md:hidden fixed inset-0 top-[57px] bg-neutral/40 z-20 transition-opacity"
            x-show="mobileOpen"
            x-cloak
            @click="mobileOpen = false"
        ></div>
    </header>

    <main id="main" class="flex-1 w-full max-w-screen-xl mx-auto px-4 md:px-8 py-8 md:py-14" tabindex="-1">
        {{ $slot }}
    </main>

    <footer class="bg-base-100 border-t border-base-content/10 mt-auto">
        <div class="max-w-screen-xl mx-auto px-4 md:px-8 py-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-sm text-base-content/70">
            <p>
                &copy; {{ date('Y') }} Smart Grocery List Maker.
                Released under the
                <a
                    href="https://opensource.org/licenses/MIT"
                    rel="license noopener"
                    target="_blank"
                    class="link link-hover underline decoration-dotted underline-offset-2"
                >MIT License</a>.
            </p>
            <p class="flex items-center gap-2">
                <span class="hidden md:inline">Made for the household ledger.</span>
                <a href="/" wire:navigate class="link link-hover">Home</a>
                <span aria-hidden="true">·</span>
                <a href="/products" wire:navigate class="link link-hover">Products</a>
            </p>
        </div>
    </footer>

    {{-- Tailwind v4 + Alpine: hide cloaked nodes before Alpine hydrates. --}}
    <style>[x-cloak]{display:none!important}</style>

    @livewireScripts
</body>
</html>