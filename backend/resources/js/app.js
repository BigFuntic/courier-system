import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const markerIcon = L.divIcon({
    className: '',
    html: '<span class="delivery-marker"></span>',
    iconSize: [30, 30],
    iconAnchor: [15, 28],
});

document.querySelectorAll('[data-delivery-map]').forEach((element) => {
    const latitude = Number.parseFloat(element.dataset.latitude);
    const longitude = Number.parseFloat(element.dataset.longitude);
    const readOnly = element.dataset.readonly === 'true';
    const initialPosition = [latitude, longitude];
    const map = L.map(element, { dragging: !L.Browser.mobile || !readOnly }).setView(initialPosition, 15);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    const marker = L.marker(initialPosition, {
        draggable: !readOnly,
        icon: markerIcon,
        keyboard: !readOnly,
        title: 'Место доставки',
    }).addTo(map);

    if (readOnly) {
        return;
    }

    const latitudeInput = document.getElementById('delivery-latitude');
    const longitudeInput = document.getElementById('delivery-longitude');
    const courierSelect = document.querySelector('[data-courier-select]');
    const nearestStatus = document.querySelector('[data-nearest-status]');
    let nearestRequest = 0;

    const updateNearestCouriers = async () => {
        if (!courierSelect || !nearestStatus) {
            return;
        }

        const requestId = ++nearestRequest;
        nearestStatus.textContent = 'Определяем ближайших курьеров…';

        try {
            const query = new URLSearchParams({
                latitude: latitudeInput.value,
                longitude: longitudeInput.value,
            });
            const response = await fetch(`${courierSelect.dataset.nearestUrl}?${query}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('Nearest couriers request failed');
            }

            const result = await response.json();
            if (requestId !== nearestRequest) {
                return;
            }

            const options = [...courierSelect.options].slice(1);
            options.forEach((option) => {
                option.dataset.originalLabel ??= option.textContent;
                option.textContent = option.dataset.originalLabel;
            });

            result.data.forEach((courier) => {
                const option = options.find((item) => Number(item.value) === courier.id);
                if (option) {
                    option.textContent = `${courier.name} — ${courier.distance_km.toFixed(2)} км`;
                    courierSelect.append(option);
                }
            });

            nearestStatus.textContent = result.data.length
                ? `Ближайший на линии: ${result.data[0].name}, ${result.data[0].distance_km.toFixed(2)} км. Список отсортирован по расстоянию.`
                : 'Сейчас нет курьеров на линии с известной геопозицией.';
        } catch {
            if (requestId === nearestRequest) {
                nearestStatus.textContent = 'Не удалось рассчитать расстояние. Курьера можно выбрать вручную.';
            }
        }
    };

    const setPosition = (position) => {
        marker.setLatLng(position);
        latitudeInput.value = position.lat.toFixed(7);
        longitudeInput.value = position.lng.toFixed(7);
        updateNearestCouriers();
    };

    marker.on('dragend', () => setPosition(marker.getLatLng()));
    map.on('click', (event) => setPosition(event.latlng));

    const updateFromInputs = () => {
        const nextLatitude = Number.parseFloat(latitudeInput.value);
        const nextLongitude = Number.parseFloat(longitudeInput.value);

        if (Number.isFinite(nextLatitude) && Number.isFinite(nextLongitude)
            && Math.abs(nextLatitude) <= 90 && Math.abs(nextLongitude) <= 180) {
            const position = [nextLatitude, nextLongitude];
            marker.setLatLng(position);
            map.panTo(position);
            updateNearestCouriers();
        }
    };

    latitudeInput.addEventListener('change', updateFromInputs);
    longitudeInput.addEventListener('change', updateFromInputs);
    updateNearestCouriers();
});
