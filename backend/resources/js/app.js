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

    const setPosition = (position) => {
        marker.setLatLng(position);
        latitudeInput.value = position.lat.toFixed(7);
        longitudeInput.value = position.lng.toFixed(7);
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
        }
    };

    latitudeInput.addEventListener('change', updateFromInputs);
    longitudeInput.addEventListener('change', updateFromInputs);
});
