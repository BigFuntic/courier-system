import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../models/delivery_order.dart';
import '../services/courier_api.dart';
import '../services/location_service.dart';
import '../services/route_service.dart';

class OrderRouteScreen extends StatefulWidget {
  const OrderRouteScreen({
    super.key,
    required this.order,
    required this.api,
    required this.token,
    required this.locationService,
    required this.routeService,
    required this.onSessionExpired,
  });

  final DeliveryOrder order;
  final CourierApi api;
  final String token;
  final CourierLocationService locationService;
  final CourierRouteService routeService;
  final VoidCallback onSessionExpired;

  @override
  State<OrderRouteScreen> createState() => _OrderRouteScreenState();
}

class _OrderRouteScreenState extends State<OrderRouteScreen> {
  final _mapController = MapController();
  late DeliveryOrder _order = widget.order;
  DeliveryRoute? _route;
  CourierCoordinates? _courierPosition;
  bool _isLoading = true;
  bool _isMapReady = false;
  bool _isUpdatingStatus = false;
  String? _error;

  String? get _nextStatus => const {
    'assigned': 'accepted',
    'accepted': 'in_transit',
    'in_transit': 'delivered',
  }[_order.status];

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
        endLatitude: _order.latitude,
        endLongitude: _order.longitude,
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

  Future<void> _advanceStatus() async {
    final nextStatus = _nextStatus;
    if (nextStatus == null || _isUpdatingStatus) {
      return;
    }

    setState(() => _isUpdatingStatus = true);

    try {
      final updatedOrder = await widget.api.updateOrderStatus(
        widget.token,
        orderId: _order.id,
        status: nextStatus,
      );
      if (mounted) {
        setState(() => _order = updatedOrder);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Статус обновлён: ${_order.statusLabel}')),
        );
      }
    } on ApiException catch (error) {
      if (error.isUnauthorized) {
        widget.onSessionExpired();
        return;
      }
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) {
        setState(() => _isUpdatingStatus = false);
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
    final destination = LatLng(_order.latitude, _order.longitude);
    final courierPosition = _courierPosition;
    final nextStatus = _nextStatus;
    final nextStatusLabel = const {
      'accepted': 'Принять заказ',
      'in_transit': 'Начать доставку',
      'delivered': 'Отметить доставленным',
    }[nextStatus];

    return Scaffold(
      appBar: AppBar(
        title: Text('Маршрут · заказ № ${_order.id}'),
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
                        _order.statusLabel,
                        style: const TextStyle(
                          color: Color(0xFF9A6719),
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        _order.deliveryAddress,
                        style: const TextStyle(
                          fontSize: 19,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text('${_order.customerName} · ${_order.customerPhone}'),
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
                      if (nextStatusLabel != null) ...[
                        const SizedBox(height: 16),
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton.icon(
                            key: const Key('advance-order-status'),
                            onPressed: _isUpdatingStatus
                                ? null
                                : _advanceStatus,
                            icon: _isUpdatingStatus
                                ? const SizedBox(
                                    width: 18,
                                    height: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                    ),
                                  )
                                : const Icon(Icons.check_circle_outline),
                            label: Text(nextStatusLabel),
                          ),
                        ),
                      ] else if (_order.status == 'delivered') ...[
                        const SizedBox(height: 16),
                        const Text(
                          'Заказ доставлен',
                          style: TextStyle(
                            color: Color(0xFF286545),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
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
