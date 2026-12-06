@extends('layouts.app')

@section('title', 'Новый курьер')

@section('content')
    <div class="page-heading compact-heading">
        <div><p class="section-kicker">Команда</p><h1>Новый курьер</h1></div>
        <a class="text-link" href="{{ route('couriers.index') }}">Вернуться к списку</a>
    </div>
    <form class="form-panel narrow-panel" method="POST" action="{{ route('couriers.store') }}">
        @csrf
        @include('couriers._form')
        <div class="form-actions"><button class="button button-primary" type="submit">Добавить курьера</button></div>
    </form>
@endsection
