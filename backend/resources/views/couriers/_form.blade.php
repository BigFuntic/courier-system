@php($profile = isset($courier) ? $courier->courierProfile : null)
<div class="form-grid">
    <label class="field field-full"><span>Имя</span><input name="name" value="{{ old('name', $courier->name ?? '') }}" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="field field-full"><span>Почта для входа</span><input type="email" name="email" value="{{ old('email', $courier->email ?? '') }}" required>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="field"><span>{{ isset($courier) ? 'Новый пароль' : 'Пароль' }}</span><input type="password" name="password" autocomplete="new-password" {{ isset($courier) ? '' : 'required' }}>@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="field"><span>Повторите пароль</span><input type="password" name="password_confirmation" autocomplete="new-password" {{ isset($courier) ? '' : 'required' }}></label>
    @if(isset($courier))<p class="field-help field-full">Оставьте поля пароля пустыми, если менять его не нужно.</p>@endif
</div>
<div class="form-section">
    <h2>Доступность и геолокация</h2>
    <label class="checkbox-field"><input type="checkbox" name="is_online" value="1" @checked(old('is_online', $profile?->is_online ?? false))><span>Курьер на линии</span></label>
    <div class="form-grid">
        <label class="field"><span>Широта</span><input type="number" step="any" name="last_latitude" value="{{ old('last_latitude', $profile?->last_latitude) }}"></label>
        <label class="field"><span>Долгота</span><input type="number" step="any" name="last_longitude" value="{{ old('last_longitude', $profile?->last_longitude) }}"></label>
    </div>
</div>
