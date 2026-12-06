@extends('layouts.app')

@section('title', 'Новый заказ')

@section('content')
    <div class="page-heading compact-heading">
        <div><p class="section-kicker">Новая доставка</p><h1>Создать заказ</h1></div>
        <a class="text-link" href="{{ route('orders.index') }}">Вернуться к заказам</a>
    </div>
    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        @include('orders._form')
        <div class="form-actions order-submit"><button class="button button-primary" type="submit">Создать заказ</button></div>
    </form>
@endsection
