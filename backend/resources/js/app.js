import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const markerIcon = L.divIcon({
    className: '',
    html: '<span class="delivery-marker"></span>',
    iconSize: [30, 30],
    iconAnchor: [15, 28],
});

const courierIcon = L.divIcon({
    className: '',
    html: '<span class="courier-marker"></span>',
    iconSize: [24, 24],
    iconAnchor: [12, 12],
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
        const routeUrl = element.dataset.routeUrl;
        const routeStatus = document.querySelector('[data-route-status]');
        if (!routeUrl || !routeStatus) {
            return;
        }

        let courierMarker;
        let routeLine;
        let routeInitialized = false;

        const updateRoute = async () => {
            try {
                const response = await fetch(routeUrl, {
                    headers: { Accept: 'application/json' },
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'Маршрут временно недоступен.');
                }

                const courierPosition = [result.courier.latitude, result.courier.longitude];
                if (courierMarker) {
                    courierMarker.setLatLng(courierPosition);
                } else {
                    courierMarker = L.marker(courierPosition, {
                        icon: courierIcon,
                        keyboard: false,
                        title: result.courier.name,
                    }).addTo(map);
                }
                courierMarker.bindTooltip(result.courier.name);

                if (routeLine) {
                    routeLine.removeFrom(map);
                }
                const points = result.route.geometry.coordinates.map(([lng, lat]) => [lat, lng]);
                routeLine = L.polyline(points, {
                    color: '#157a73',
                    weight: 5,
                    opacity: 0.8,
                }).addTo(map);

                if (!routeInitialized) {
                    map.fitBounds(routeLine.getBounds(), { padding: [35, 35] });
                    routeInitialized = true;
                }

                const onlineStatus = result.courier.is_online ? 'на линии' : 'офлайн, последняя точка';
                routeStatus.textContent = `${result.courier.name} · ${onlineStatus} · ${result.route.distance_km.toFixed(2)} км · около ${result.route.duration_minutes.toFixed(1)} мин.`;
            } catch (error) {
                routeStatus.textContent = error instanceof Error
                    ? error.message
                    : 'Не удалось обновить маршрут.';
            }
        };

        updateRoute();
        setInterval(updateRoute, 15000);
        return;
    }

    const latitudeInput = document.getElementById('delivery-latitude');
    const longitudeInput = document.getElementById('delivery-longitude');
    const courierSelect = document.querySelector('[data-courier-select]');
    const nearestStatus = document.querySelector('[data-nearest-status]');
    const addressInput = document.getElementById('delivery-address');
    const addressStatus = document.querySelector('[data-address-status]');
    const geocodingUrl = element.dataset.geocodingUrl;
    const courierLayer = L.layerGroup().addTo(map);
    let nearestRequest = 0;
    let geocodingRequest = 0;
    let geocodingTimer;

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

            courierLayer.clearLayers();
            result.data.forEach((courier) => {
                const option = options.find((item) => Number(item.value) === courier.id);
                if (option) {
                    option.textContent = `${courier.name} — ${courier.distance_km.toFixed(2)} км`;
                    courierSelect.append(option);
                }

                L.marker([courier.latitude, courier.longitude], {
                    icon: courierIcon,
                    keyboard: false,
                    title: `${courier.name}, ${courier.distance_km.toFixed(2)} км`,
                }).addTo(courierLayer).bindTooltip(`${courier.name} · ${courier.distance_km.toFixed(2)} км`);
            });

            if (result.data.length) {
                map.fitBounds([
                    marker.getLatLng(),
                    ...result.data.map((courier) => [courier.latitude, courier.longitude]),
                ], { padding: [35, 35], maxZoom: 15 });
            }

            nearestStatus.textContent = result.data.length
                ? `Ближайший на линии: ${result.data[0].name}, ${result.data[0].distance_km.toFixed(2)} км. Список отсортирован по расстоянию.`
                : 'Сейчас нет курьеров на линии с известной геопозицией.';
        } catch {
            if (requestId === nearestRequest) {
                nearestStatus.textContent = 'Не удалось рассчитать расстояние. Курьера можно выбрать вручную.';
            }
        }
    };

    const updateAddress = (latitude, longitude) => {
        if (!addressInput || !addressStatus || !geocodingUrl) {
            return;
        }

        clearTimeout(geocodingTimer);
        const requestId = ++geocodingRequest;
        addressStatus.textContent = 'Определяем адрес…';

        geocodingTimer = setTimeout(async () => {
            const initialAddress = addressInput.value;

            try {
                const query = new URLSearchParams({
                    latitude: latitude.toFixed(7),
                    longitude: longitude.toFixed(7),
                });
                const response = await fetch(`${geocodingUrl}?${query}`, {
                    headers: { Accept: 'application/json' },
                });
                const result = await response.json();
                if (requestId !== geocodingRequest) {
                    return;
                }
                if (!response.ok) {
                    throw new Error(result.message || 'Не удалось определить адрес.');
                }

                if (addressInput.value === initialAddress) {
                    addressInput.value = result.address;
                    addressStatus.textContent = 'Адрес определён по выбранной точке. Его можно изменить.';
                } else {
                    addressStatus.textContent = 'Адрес, который вы начали вводить, сохранён.';
                }
            } catch (error) {
                if (requestId === geocodingRequest) {
                    addressStatus.textContent = error instanceof Error
                        ? error.message
                        : 'Не удалось определить адрес. Введите его вручную.';
                }
            }
        }, 450);
    };

    const setPosition = (position) => {
        marker.setLatLng(position);
        latitudeInput.value = position.lat.toFixed(7);
        longitudeInput.value = position.lng.toFixed(7);
        updateNearestCouriers();
        updateAddress(position.lat, position.lng);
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
            updateAddress(nextLatitude, nextLongitude);
        }
    };

    latitudeInput.addEventListener('change', updateFromInputs);
    longitudeInput.addEventListener('change', updateFromInputs);
    updateNearestCouriers();
});
