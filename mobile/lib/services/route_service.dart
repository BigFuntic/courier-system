import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';

class DeliveryRoute {
  const DeliveryRoute({
    required this.points,
    required this.distanceKm,
    required this.durationMinutes,
  });

  final List<LatLng> points;
  final double distanceKm;
  final double durationMinutes;
}

class RouteException implements Exception {
  const RouteException(this.message);

  final String message;
}

abstract interface class CourierRouteService {
  Future<DeliveryRoute> fetchRoute({
    required double startLatitude,
    required double startLongitude,
    required double endLatitude,
    required double endLongitude,
  });
}

class OsrmRouteService implements CourierRouteService {
  OsrmRouteService({
    http.Client? httpClient,
    this.baseUrl = 'https://router.project-osrm.org',
  }) : _httpClient = httpClient ?? http.Client();

  final http.Client _httpClient;
  final String baseUrl;

  @override
  Future<DeliveryRoute> fetchRoute({
    required double startLatitude,
    required double startLongitude,
    required double endLatitude,
    required double endLongitude,
  }) async {
    final uri = Uri.parse(
      '$baseUrl/route/v1/driving/$startLongitude,$startLatitude;$endLongitude,$endLatitude',
    ).replace(queryParameters: const {'overview': 'full', 'geometries': 'geojson'});

    try {
      final response = await _httpClient
          .get(uri)
          .timeout(const Duration(seconds: 12));
      final data =
          jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
      final routes = data['routes'] as List<dynamic>?;

      if (response.statusCode != 200 ||
          data['code'] != 'Ok' ||
          routes == null ||
          routes.isEmpty) {
        throw const RouteException(
          'Не удалось построить маршрут. Попробуйте ещё раз.',
        );
      }

      final route = routes.first as Map<String, dynamic>;
      final geometry = route['geometry'] as Map<String, dynamic>;
      final points = (geometry['coordinates'] as List<dynamic>).map((
        coordinate,
      ) {
        final point = coordinate as List<dynamic>;
        return LatLng(
          (point[1] as num).toDouble(),
          (point[0] as num).toDouble(),
        );
      }).toList();

      return DeliveryRoute(
        points: points,
        distanceKm: (route['distance'] as num).toDouble() / 1000,
        durationMinutes: (route['duration'] as num).toDouble() / 60,
      );
    } on RouteException {
      rethrow;
    } on TimeoutException {
      throw const RouteException(
        'Сервер маршрутов не отвечает. Попробуйте ещё раз.',
      );
    } on Object {
      throw const RouteException(
        'Маршрут недоступен. Проверьте подключение к интернету.',
      );
    }
  }
}
