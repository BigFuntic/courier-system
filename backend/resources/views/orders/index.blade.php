@extends('layouts.app')

@section('title', 'Заказы')

@section('content')
    <div class="page-heading">
        <div>
            <p class="section-kicker">Рабочая лента</p>
            <h1>Заказы</h1>
            <p>Адреса, получатели и назначенные курьеры.</p>
        </div>
        <a class="button button-primary" href="{{ route('orders.create') }}">Создать заказ</a>
    </div>

    <nav class="status-filter" aria-label="Фильтр по статусу">
        <a @class(['active' => ! request('status')]) href="{{ route('orders.index') }}">Все <span>{{ $statusCounts->sum() }}</span></a>
        @foreach (\App\OrderStatus::cases() as $status)
            <a @class(['active' => request('status') === $status->value]) href="{{ route('orders.index', ['status' => $status->value]) }}">{{ $status->label() }} <span>{{ $statusCounts[$status->value] ?? 0 }}</span></a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <div class="empty-state">
            <h2>{{ request('status') ? 'Заказов с таким статусом нет' : 'Создайте первый заказ' }}</h2>
            <p>{{ request('status') ? 'Выберите другой статус или вернитесь ко всем заказам.' : 'Укажите получателя и отметьте точку доставки на карте.' }}</p>
            <a class="button button-primary" href="{{ request('status') ? route('orders.index') : route('orders.create') }}">{{ request('status') ? 'Показать все заказы' : 'Создать заказ' }}</a>
        </div>
    @else
        <div class="data-table-wrap orders-table">
            <table class="data-table">
                <thead><tr><th>Заказ</th><th>Получатель</th><th>Курьер</th><th>Статус</th><th>Создан</th><th><span class="sr-only">Действия</span></th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td class="address-cell">
                                <a href="{{ route('orders.show', $order) }}"><span class="order-number">№ {{ $order->id }}</span><strong>{{ $order->delivery_address }}</strong></a>
                            </td>
                            <td><strong>{{ $order->customer_name }}</strong><span class="cell-secondary">{{ $order->customer_phone }}</span></td>
                            <td>{{ $order->courier?->name ?? 'Не назначен' }}</td>
                            <td><span class="status-badge status-{{ str_replace('_', '-', $order->status->value) }}">{{ $order->status->label() }}</span></td>
                            <td>{{ $order->created_at->format('d.m.Y') }}<span class="cell-secondary">{{ $order->created_at->format('H:i') }}</span></td>
                            <td class="row-actions"><a class="button button-small" href="{{ route('orders.edit', $order) }}">Изменить</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $orders->links() }}</div>
    @endif
@endsection
