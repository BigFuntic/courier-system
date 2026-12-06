<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Панель диспетчера') — Метка</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@guest guest-page @endguest">
    @auth
        <header class="topbar">
            <div class="topbar-inner">
                <a class="brand" href="{{ route('orders.index') }}" aria-label="Метка, к заказам">
                    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a10 10 0 0 0-10 10c0 7.5 10 16 10 16s10-8.5 10-16A10 10 0 0 0 16 3Zm0 14a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"/></svg>
                    <span>Метка</span>
                </a>
                <nav class="main-nav" aria-label="Основная навигация">
                    <a @class(['active' => request()->routeIs('orders.*')]) href="{{ route('orders.index') }}">Заказы</a>
                    <a @class(['active' => request()->routeIs('couriers.*')]) href="{{ route('couriers.index') }}">Курьеры</a>
                </nav>
                <div class="account">
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-ghost" type="submit">Выйти</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main @class(['page-shell' => auth()->check()])>
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
