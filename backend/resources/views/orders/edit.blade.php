@extends('layouts.app')

@section('title', 'Изменить заказ')

@section('content')
    <div class="page-heading compact-heading">
        <div><p class="section-kicker">Заказ № {{ $order->id }}</p><h1>Изменить доставку</h1></div>
        <a class="text-link" href="{{ route('orders.show', $order) }}">Вернуться к заказу</a>
    </div>
    <form method="POST" action="{{ route('orders.update', $order) }}">
        @csrf @method('PUT')
        @include('orders._form')
        <div class="form-actions order-submit"><button class="button button-primary" type="submit">Сохранить изменения</button></div>
    </form>
@endsection
