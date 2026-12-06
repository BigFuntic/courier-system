@extends('layouts.app')

@section('title', 'Вход')

@section('content')
    <div class="login-layout">
        <section class="login-story">
            <a class="brand login-brand" href="{{ route('login') }}">
                <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a10 10 0 0 0-10 10c0 7.5 10 16 10 16s10-8.5 10-16A10 10 0 0 0 16 3Zm0 14a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"/></svg>
                <span>Метка</span>
            </a>
            <div class="login-story-copy">
                <p class="section-kicker">Панель диспетчера</p>
                <h1>Каждая доставка начинается с точной точки.</h1>
                <p>Создавайте заказы, назначайте курьеров и следите за статусами в одном рабочем пространстве.</p>
            </div>
            <div class="route-sketch" aria-hidden="true">
                <span class="route-dot"></span><span class="route-line"></span><span class="route-pin">⌖</span>
            </div>
        </section>
        <section class="login-panel">
            <form class="login-form" method="POST" action="{{ route('login.store') }}">
                @csrf
                <div>
                    <p class="section-kicker">С возвращением</p>
                    <h2>Войти в Метку</h2>
                    <p class="muted">Используйте учётную запись диспетчера.</p>
                </div>
                @error('email')
                    <div class="alert alert-error" role="alert">{{ $message }}</div>
                @enderror
                <label class="field">
                    <span>Почта</span>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="dispatcher@courier.test">
                </label>
                <label class="field">
                    <span>Пароль</span>
                    <input type="password" name="password" autocomplete="current-password" required placeholder="Ваш пароль">
                </label>
                <label class="checkbox-field">
                    <input type="checkbox" name="remember" value="1">
                    <span>Оставаться в системе</span>
                </label>
                <button class="button button-primary button-wide" type="submit">Войти в панель</button>
                <p class="login-hint">Демо: dispatcher@courier.test, пароль password</p>
            </form>
        </section>
    </div>
@endsection
