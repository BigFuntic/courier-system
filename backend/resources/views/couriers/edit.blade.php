@extends('layouts.app')

@section('title', 'Изменить курьера')

@section('content')
    <div class="page-heading compact-heading">
        <div><p class="section-kicker">Команда</p><h1>{{ $courier->name }}</h1></div>
        <a class="text-link" href="{{ route('couriers.index') }}">Вернуться к списку</a>
    </div>
    <form class="form-panel narrow-panel" method="POST" action="{{ route('couriers.update', $courier) }}">
        @csrf @method('PUT')
        @include('couriers._form')
        <div class="form-actions"><button class="button button-primary" type="submit">Сохранить изменения</button></div>
    </form>
@endsection
