import 'dart:convert';

import 'package:courier_mobile/services/route_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  test('parses OSRM route geometry, distance and duration', () async {
    final service = OsrmRouteService(
      baseUrl: 'https://router.test',
      httpClient: MockClient((request) async {
        expect(
          request.url.path,
          '/route/v1/driving/37.6173,55.7558;37.615,55.761',
        );
        expect(request.url.queryParameters['overview'], 'full');
        expect(request.url.queryParameters['geometries'], 'geojson');

        return http.Response(
          jsonEncode({
            'code': 'Ok',
            'routes': [
              {
                'distance': 1250.4,
                'duration': 340,
                'geometry': {
                  'coordinates': [
                    [37.6173, 55.7558],
                    [37.615, 55.761],
                  ],
                },
              },
            ],
          }),
          200,
        );
      }),
    );

    final route = await service.fetchRoute(
      startLatitude: 55.7558,
      startLongitude: 37.6173,
      endLatitude: 55.761,
      endLongitude: 37.615,
    );

    expect(route.distanceKm, closeTo(1.2504, 0.000001));
    expect(route.durationMinutes, closeTo(5.6667, 0.0001));
    expect(route.points, hasLength(2));
    expect(route.points.first.latitude, 55.7558);
    expect(route.points.first.longitude, 37.6173);
    expect(route.points.last.latitude, 55.761);
  });

  test('returns a readable error when OSRM cannot build a route', () async {
    final service = OsrmRouteService(
      baseUrl: 'https://router.test',
      httpClient: MockClient(
        (_) async => http.Response(jsonEncode({'code': 'NoRoute'}), 200),
      ),
    );

    expect(
      () => service.fetchRoute(
        startLatitude: 55.7558,
        startLongitude: 37.6173,
        endLatitude: 55.761,
        endLongitude: 37.615,
      ),
      throwsA(
        isA<RouteException>().having(
          (error) => error.message,
          'message',
          'Не удалось построить маршрут. Попробуйте ещё раз.',
        ),
      ),
    );
  });
}
