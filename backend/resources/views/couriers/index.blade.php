@extends('layouts.app')

@section('title', 'Курьеры')

@section('content')
    <div class="page-heading">
        <div>
            <p class="section-kicker">Команда</p>
            <h1>Курьеры</h1>
            <p>Контакты, доступность и последние координаты.</p>
        </div>
        <a class="button button-primary" href="{{ route('couriers.create') }}">Добавить курьера</a>
    </div>

    @if ($couriers->isEmpty())
        <div class="empty-state">
            <h2>Добавьте первого курьера</h2>
            <p>После этого его можно будет выбрать при создании заказа.</p>
            <a class="button button-primary" href="{{ route('couriers.create') }}">Добавить курьера</a>
        </div>
    @else
        <div class="data-table-wrap">
            <table class="data-table">
                <thead><tr><th>Имя</th><th>Доступность</th><th>Заказы</th><th>Последняя точка</th><th><span class="sr-only">Действия</span></th></tr></thead>
                <tbody>
                    @foreach ($couriers as $courier)
                        <tr>
                            <td>
                                <strong>{{ $courier->name }}</strong>
                                <span class="cell-secondary">{{ $courier->email }}</span>
                            </td>
                            <td><span @class(['availability', 'online' => $courier->courierProfile?->is_online])>{{ $courier->courierProfile?->is_online ? 'На линии' : 'Не на линии' }}</span></td>
                            <td>{{ $courier->orders_count }}</td>
                            <td>
                                @if ($courier->courierProfile?->last_latitude)
                                    {{ number_format($courier->courierProfile->last_latitude, 5) }}, {{ number_format($courier->courierProfile->last_longitude, 5) }}
                                    <span class="cell-secondary">{{ $courier->courierProfile->last_location_at?->format('d.m.Y H:i') }}</span>
                                @else
                                    <span class="muted">Нет координат</span>
                                @endif
                            </td>
                            <td class="row-actions">
                                <a class="button button-small" href="{{ route('couriers.edit', $courier) }}">Изменить</a>
                                <form method="POST" action="{{ route('couriers.destroy', $courier) }}" onsubmit="return confirm('Удалить курьера?')">
                                    @csrf @method('DELETE')
                                    <button class="button button-small button-danger" type="submit">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
