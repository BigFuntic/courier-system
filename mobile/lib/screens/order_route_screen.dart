import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../models/delivery_order.dart';
import '../services/location_service.dart';
import '../services/route_service.dart';

class OrderRouteScreen extends StatefulWidget {
  const OrderRouteScreen({
    super.key,
    required this.order,
    required this.locationService,
    required this.routeService,
  });

  final DeliveryOrder order;
  final CourierLocationService locationService;
  final CourierRouteService routeService;

  @override
  State<OrderRouteScreen> createState() => _OrderRouteScreenState();
}

class _OrderRouteScreenState extends State<OrderRouteScreen> {
  final _mapController = MapController();
  DeliveryRoute? _route;
  CourierCoordinates? _courierPosition;
  bool _isLoading = true;
  bool _isMapReady = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadRoute();
  }

  Future<void> _loadRoute() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final position = await widget.locationService.currentCoordinates();
      if (position == null) {
        throw const RouteException(
          'Включите GPS и разрешите доступ к геопозиции, затем повторите.',
        );
      }

      final route = await widget.routeService.fetchRoute(
        startLatitude: position.latitude,
        startLongitude: position.longitude,
        endLatitude: widget.order.latitude,
        endLongitude: widget.order.longitude,
      );
      if (mounted) {
        setState(() {
          _courierPosition = position;
          _route = route;
          _isLoading = false;
        });
        _fitRoute();
      }
    } on RouteException catch (error) {
      if (mounted) {
        setState(() {
          _error = error.message;
          _isLoading = false;
        });
      }
    }
  }

  void _fitRoute() {
    if (!_isMapReady || _route == null) {
      return;
    }

    _mapController.fitCamera(
      CameraFit.bounds(
        bounds: LatLngBounds.fromPoints(_route!.points),
        padding: const EdgeInsets.fromLTRB(50, 100, 50, 280),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final destination = LatLng(widget.order.latitude, widget.order.longitude);
    final courierPosition = _courierPosition;

    return Scaffold(
      appBar: AppBar(
        title: Text('Маршрут · заказ № ${widget.order.id}'),
        actions: [
          IconButton(
            onPressed: _isLoading ? null : _loadRoute,
            icon: const Icon(Icons.refresh),
            tooltip: 'Обновить маршрут',
          ),
        ],
      ),
      body: Stack(
        children: [
          Positioned.fill(
            child: FlutterMap(
              key: const Key('order-route-map'),
              mapController: _mapController,
              options: MapOptions(
                initialCenter: destination,
                initialZoom: 15,
                onMapReady: () {
                  _isMapReady = true;
                  _fitRoute();
                },
              ),
              children: [
                TileLayer(
                  urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                  userAgentPackageName: 'ru.courier.courier_mobile',
                ),
                if (_route != null)
                  PolylineLayer(
                    polylines: [
                      Polyline(
                        points: _route!.points,
                        color: const Color(0xFF157A73),
                        strokeWidth: 5,
                      ),
                    ],
                  ),
                MarkerLayer(
                  markers: [
                    Marker(
                      point: destination,
                      width: 48,
                      height: 48,
                      child: const Tooltip(
                        message: 'Место доставки',
                        child: Icon(
                          Icons.location_on,
                          size: 44,
                          color: Color(0xFF157A73),
                        ),
                      ),
                    ),
                    if (courierPosition != null)
                      Marker(
                        point: LatLng(
                          courierPosition.latitude,
                          courierPosition.longitude,
                        ),
                        width: 42,
                        height: 42,
                        child: Container(
                          decoration: const BoxDecoration(
                            shape: BoxShape.circle,
                            color: Color(0xFFEDB654),
                            boxShadow: [
                              BoxShadow(blurRadius: 5, color: Colors.black26),
                            ],
                          ),
                          child: const Icon(
                            Icons.navigation,
                            color: Color(0xFF12383D),
                          ),
                        ),
                      ),
                  ],
                ),
                SimpleAttributionLayer(
                  builder: (_) =>
                      const Text('© OpenStreetMap contributors · OSRM'),
                ),
              ],
            ),
          ),
          Positioned(
            left: 16,
            right: 16,
            bottom: 16,
            child: SafeArea(
              child: Card(
                child: Padding(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.order.deliveryAddress,
                        style: const TextStyle(
                          fontSize: 19,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        '${widget.order.customerName} · ${widget.order.customerPhone}',
                      ),
                      const SizedBox(height: 12),
                      if (_isLoading) ...[
                        const LinearProgressIndicator(),
                        const SizedBox(height: 12),
                        const Text('Определяем положение и строим маршрут…'),
                      ] else if (_error != null) ...[
                        Text(
                          _error!,
                          style: const TextStyle(color: Color(0xFFA43E3E)),
                        ),
                        const SizedBox(height: 10),
                        FilledButton.icon(
                          key: const Key('route-retry-button'),
                          onPressed: _loadRoute,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Повторить'),
                        ),
                      ] else if (_route != null)
                        Text(
                          '${_route!.distanceKm.toStringAsFixed(2)} км · около ${_route!.durationMinutes.toStringAsFixed(1)} мин.',
                          style: const TextStyle(
                            color: Color(0xFF157A73),
                            fontSize: 17,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
