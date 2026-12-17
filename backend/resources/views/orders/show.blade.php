@extends('layouts.app')

@section('title', 'Заказ № '.$order->id)

@section('content')
    <div class="page-heading compact-heading">
        <div><p class="section-kicker">Заказ № {{ $order->id }}</p><h1>{{ $order->delivery_address }}</h1></div>
        <a class="button button-primary" href="{{ route('orders.edit', $order) }}">Изменить заказ</a>
    </div>
    <div class="order-detail-layout">
        <section class="detail-sheet">
            <div class="detail-status"><span class="status-badge status-{{ str_replace('_', '-', $order->status->value) }}">{{ $order->status->label() }}</span><span>Создан {{ $order->created_at->format('d.m.Y в H:i') }}</span></div>
            <dl class="detail-list">
                <div><dt>Получатель</dt><dd>{{ $order->customer_name }}</dd></div>
                <div><dt>Телефон</dt><dd><a href="tel:{{ $order->customer_phone }}">{{ $order->customer_phone }}</a></dd></div>
                <div><dt>Курьер</dt><dd>{{ $order->courier?->name ?? 'Не назначен' }}</dd></div>
                <div><dt>Координаты</dt><dd>{{ $order->delivery_latitude }}, {{ $order->delivery_longitude }}</dd></div>
            </dl>
            <div class="history-block">
                <h2>История статусов</h2>
                <ol class="history-list">
                    @foreach ($order->statusHistory->sortByDesc('created_at') as $history)
                        <li><span class="history-dot"></span><div><strong>{{ $history->to_status->label() }}</strong><p>{{ $history->created_at->format('d.m.Y H:i') }} · {{ $history->changedBy?->name ?? 'Система' }}</p></div></li>
                    @endforeach
                </ol>
            </div>
            <form class="delete-order" method="POST" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('Удалить заказ и его историю?')">
                @csrf @method('DELETE')
                <button class="button button-danger" type="submit">Удалить заказ</button>
            </form>
        </section>
        <aside class="map-panel detail-map-panel">
            <div class="map-heading"><div><h2>Маршрут курьера</h2><p>Положение обновляется автоматически</p></div><span class="map-crosshair" aria-hidden="true">⌖</span></div>
            <div class="delivery-map" data-delivery-map data-readonly="true" data-latitude="{{ $order->delivery_latitude }}" data-longitude="{{ $order->delivery_longitude }}" data-route-url="{{ $order->courier ? route('orders.courier-route', $order) : '' }}" role="img" aria-label="Курьер и маршрут до точки доставки"></div>
            <p class="route-status" data-route-status aria-live="polite">{{ $order->courier ? 'Загружаем положение курьера и маршрут…' : 'Маршрут появится после назначения курьера.' }}</p>
            <p class="map-attribution">Картографические данные © OpenStreetMap contributors · Маршрут OSRM</p>
        </aside>
    </div>
@endsection
