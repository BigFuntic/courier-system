@php
    $latitude = old('delivery_latitude', $order->delivery_latitude ?? 55.751244);
    $longitude = old('delivery_longitude', $order->delivery_longitude ?? 37.618423);
@endphp
<div class="order-form-layout">
    <section class="form-panel order-fields">
        <div class="form-section-title"><span>1</span><div><h2>Получатель</h2><p>Кому и куда привезти заказ.</p></div></div>
        <div class="form-grid">
            <label class="field field-full"><span>Имя получателя</span><input name="customer_name" value="{{ old('customer_name', $order->customer_name ?? '') }}" required placeholder="Например, Анна Смирнова">@error('customer_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field field-full"><span>Телефон</span><input type="tel" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone ?? '') }}" required placeholder="+7 999 123-45-67">@error('customer_phone')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field field-full"><span>Адрес доставки</span><textarea id="delivery-address" name="delivery_address" rows="3" required placeholder="Выберите точку на карте или введите адрес вручную">{{ old('delivery_address', $order->delivery_address ?? '') }}</textarea><small class="field-help" data-address-status aria-live="polite">Адрес подставится после выбора точки на карте.</small>@error('delivery_address')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field field-full"><span>Курьер</span><select name="courier_id" data-courier-select data-nearest-url="{{ route('couriers.nearest') }}"><option value="">Назначить позже</option>@foreach ($couriers as $courier)<option value="{{ $courier->id }}" @selected((string) old('courier_id', $order->courier_id ?? '') === (string) $courier->id)>{{ $courier->name }}{{ $courier->courierProfile?->is_online ? ' — на линии' : '' }}</option>@endforeach</select><small class="field-help" data-nearest-status aria-live="polite">Определяем ближайших курьеров…</small>@error('courier_id')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="form-section-title coordinates-title"><span>2</span><div><h2>Точка на карте</h2><p>Нажмите на карту или передвиньте метку.</p></div></div>
        <div class="form-grid">
            <label class="field"><span>Широта</span><input id="delivery-latitude" type="number" step="any" name="delivery_latitude" value="{{ $latitude }}" required>@error('delivery_latitude')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field"><span>Долгота</span><input id="delivery-longitude" type="number" step="any" name="delivery_longitude" value="{{ $longitude }}" required>@error('delivery_longitude')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
    </section>
    <aside class="map-panel">
        <div class="map-heading"><div><h2>Место доставки</h2><p>Янтарные точки — курьеры на линии</p></div><span class="map-crosshair" aria-hidden="true">⌖</span></div>
        <div class="delivery-map" data-delivery-map data-latitude="{{ $latitude }}" data-longitude="{{ $longitude }}" data-geocoding-url="{{ route('geocoding.reverse') }}" role="application" aria-label="Выбор точки доставки на карте"></div>
        <p class="map-attribution">Картографические данные © OpenStreetMap contributors</p>
    </aside>
</div>
