import 'package:courier_mobile/main.dart';
import 'package:courier_mobile/models/auth_session.dart';
import 'package:courier_mobile/models/courier_user.dart';
import 'package:courier_mobile/models/delivery_order.dart';
import 'package:courier_mobile/services/courier_api.dart';
import 'package:courier_mobile/services/location_service.dart';
import 'package:courier_mobile/services/route_service.dart';
import 'package:courier_mobile/services/session_store.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  testWidgets('shows courier login when no token is stored', (tester) async {
    await tester.pumpWidget(
      CourierApp(
        api: FakeCourierApi(),
        sessionStore: MemorySessionStore(),
        locationService: FakeLocationService(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Вход курьера'), findsOneWidget);
    expect(find.byKey(const Key('login-button')), findsOneWidget);
  });

  testWidgets('successful login saves token and displays assigned orders', (
    tester,
  ) async {
    final api = FakeCourierApi();
    final store = MemorySessionStore();
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(),
      ),
    );
    await tester.pumpAndSettle();

    await tester.enterText(find.byKey(const Key('password-field')), 'password');
    await tester.tap(find.byKey(const Key('login-button')));
    await tester.pumpAndSettle();

    expect(store.token, 'test-token');
    expect(api.lastDeviceName, 'Flutter courier');
    expect(find.text('Тверская улица, 10'), findsOneWidget);
    expect(find.text('Анна Смирнова'), findsOneWidget);
    expect(find.text('Назначен'), findsOneWidget);
  });

  testWidgets('failed login shows server message without saving token', (
    tester,
  ) async {
    final api = FakeCourierApi()
      ..loginError = const ApiException('Неверная почта или пароль.', 422);
    final store = MemorySessionStore();
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(),
      ),
    );
    await tester.pumpAndSettle();

    await tester.enterText(find.byKey(const Key('password-field')), 'wrong');
    await tester.tap(find.byKey(const Key('login-button')));
    await tester.pumpAndSettle();

    expect(find.text('Неверная почта или пароль.'), findsOneWidget);
    expect(store.token, isNull);
    expect(find.text('Вход курьера'), findsOneWidget);
  });

  testWidgets('stored token opens orders without login', (tester) async {
    final store = MemorySessionStore()..token = 'saved-token';
    final api = FakeCourierApi();
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Мои заказы'), findsOneWidget);
    expect(api.lastOrdersToken, 'saved-token');
    expect(find.text('Тверская улица, 10'), findsOneWidget);
    expect(api.lastLocationToken, isNull);
    expect(
      find.text('Включите GPS и разрешите доступ к геопозиции'),
      findsOneWidget,
    );
  });

  testWidgets('current location is sent to the server', (tester) async {
    final store = MemorySessionStore()..token = 'saved-token';
    final api = FakeCourierApi();
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(
          const CourierCoordinates(latitude: 55.7558, longitude: 37.6173),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(api.lastLocationToken, 'saved-token');
    expect(api.lastLatitude, 55.7558);
    expect(api.lastLongitude, 37.6173);
    expect(find.text('Геопозиция передана диспетчеру'), findsOneWidget);
  });

  testWidgets('order opens a map with route from courier to destination', (
    tester,
  ) async {
    final store = MemorySessionStore()..token = 'saved-token';
    final routeService = FakeRouteService();
    await tester.pumpWidget(
      CourierApp(
        api: FakeCourierApi(),
        sessionStore: store,
        locationService: FakeLocationService(
          const CourierCoordinates(latitude: 55.7558, longitude: 37.6173),
        ),
        routeService: routeService,
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Тверская улица, 10'));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('order-route-map')), findsOneWidget);
    expect(find.byType(FlutterMap), findsOneWidget);
    expect(find.text('1.25 км · около 5.7 мин.'), findsOneWidget);
    expect(routeService.startLatitude, 55.7558);
    expect(routeService.endLatitude, 55.761);
  });

  testWidgets('courier advances order through all delivery statuses', (
    tester,
  ) async {
    final store = MemorySessionStore()..token = 'saved-token';
    final api = FakeCourierApi();
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(
          const CourierCoordinates(latitude: 55.7558, longitude: 37.6173),
        ),
        routeService: FakeRouteService(),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Тверская улица, 10'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Принять заказ'));
    await tester.pumpAndSettle();

    expect(api.lastOrderId, 15);
    expect(api.lastStatus, 'accepted');
    expect(find.text('Начать доставку'), findsOneWidget);

    await tester.tap(find.text('Начать доставку'));
    await tester.pumpAndSettle();

    expect(api.lastStatus, 'in_transit');
    expect(find.text('Отметить доставленным'), findsOneWidget);

    await tester.tap(find.text('Отметить доставленным'));
    await tester.pumpAndSettle();

    expect(api.lastStatus, 'delivered');
    expect(find.text('Заказ доставлен'), findsOneWidget);
    expect(find.byKey(const Key('advance-order-status')), findsNothing);
  });

  testWidgets('new assigned order appears automatically with notification', (
    tester,
  ) async {
    final store = MemorySessionStore()..token = 'saved-token';
    final api = FakeCourierApi();
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(),
      ),
    );
    await tester.pumpAndSettle();

    api.orders.add(testOrder(id: 16));
    await tester.pump(const Duration(seconds: 21));
    await tester.pump();

    expect(api.ordersCalls, 2);
    expect(find.text('Новый заказ № 16: Тверская улица, 10'), findsOneWidget);
  });

  testWidgets('location is sent again after thirty seconds', (tester) async {
    final store = MemorySessionStore()..token = 'saved-token';
    final locationService = FakeLocationService(
      const CourierCoordinates(latitude: 55.7558, longitude: 37.6173),
    );
    await tester.pumpWidget(
      CourierApp(
        api: FakeCourierApi(),
        sessionStore: store,
        locationService: locationService,
      ),
    );
    await tester.pumpAndSettle();

    await tester.pump(const Duration(seconds: 31));
    await tester.pump();

    expect(locationService.calls, 2);
  });

  testWidgets('expired token is cleared and login is displayed', (
    tester,
  ) async {
    final store = MemorySessionStore()..token = 'expired-token';
    final api = FakeCourierApi()
      ..ordersError = const ApiException('Unauthenticated.', 401);
    await tester.pumpWidget(
      CourierApp(
        api: api,
        sessionStore: store,
        locationService: FakeLocationService(),
      ),
    );
    await tester.pumpAndSettle();

    expect(store.token, isNull);
    expect(find.text('Вход курьера'), findsOneWidget);
  });
}

DeliveryOrder testOrder({
  int id = 15,
  String status = 'assigned',
  String statusLabel = 'Назначен',
}) {
  return DeliveryOrder(
    id: id,
    customerName: 'Анна Смирнова',
    customerPhone: '+79991234567',
    deliveryAddress: 'Тверская улица, 10',
    latitude: 55.761,
    longitude: 37.615,
    status: status,
    statusLabel: statusLabel,
    createdAt: DateTime(2026, 11, 16, 12),
  );
}

class FakeCourierApi implements CourierApi {
  ApiException? loginError;
  ApiException? ordersError;
  String? lastDeviceName;
  String? lastOrdersToken;
  String? lastLocationToken;
  double? lastLatitude;
  double? lastLongitude;
  int? lastOrderId;
  String? lastStatus;
  int ordersCalls = 0;
  List<DeliveryOrder> orders = [testOrder()];

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
    required String deviceName,
  }) async {
    lastDeviceName = deviceName;
    if (loginError != null) {
      throw loginError!;
    }

    return const AuthSession(
      token: 'test-token',
      user: CourierUser(
        id: 1,
        name: 'Иван Петров',
        email: 'courier1@courier.test',
      ),
    );
  }

  @override
  Future<List<DeliveryOrder>> fetchOrders(
    String token, {
    String? status,
  }) async {
    lastOrdersToken = token;
    ordersCalls++;
    if (ordersError != null) {
      throw ordersError!;
    }

    return List.of(orders);
  }

  @override
  Future<DeliveryOrder> updateOrderStatus(
    String token, {
    required int orderId,
    required String status,
  }) async {
    lastOrderId = orderId;
    lastStatus = status;
    final index = orders.indexWhere((order) => order.id == orderId);
    final oldOrder = orders[index];
    final updatedOrder = DeliveryOrder(
      id: oldOrder.id,
      customerName: oldOrder.customerName,
      customerPhone: oldOrder.customerPhone,
      deliveryAddress: oldOrder.deliveryAddress,
      latitude: oldOrder.latitude,
      longitude: oldOrder.longitude,
      status: status,
      statusLabel: switch (status) {
        'accepted' => 'Принят',
        'in_transit' => 'В пути',
        'delivered' => 'Доставлен',
        _ => oldOrder.statusLabel,
      },
      createdAt: oldOrder.createdAt,
    );
    orders[index] = updatedOrder;

    return updatedOrder;
  }

  @override
  Future<void> updateLocation(
    String token, {
    required double latitude,
    required double longitude,
  }) async {
    lastLocationToken = token;
    lastLatitude = latitude;
    lastLongitude = longitude;
  }

  @override
  Future<void> logout(String token) async {}
}

class FakeLocationService implements CourierLocationService {
  FakeLocationService([this.coordinates]);

  final CourierCoordinates? coordinates;
  int calls = 0;

  @override
  Future<CourierCoordinates?> currentCoordinates() async {
    calls++;
    return coordinates;
  }
}

class FakeRouteService implements CourierRouteService {
  double? startLatitude;
  double? endLatitude;

  @override
  Future<DeliveryRoute> fetchRoute({
    required double startLatitude,
    required double startLongitude,
    required double endLatitude,
    required double endLongitude,
  }) async {
    this.startLatitude = startLatitude;
    this.endLatitude = endLatitude;

    return DeliveryRoute(
      points: [
        LatLng(startLatitude, startLongitude),
        LatLng(endLatitude, endLongitude),
      ],
      distanceKm: 1.25,
      durationMinutes: 5.7,
    );
  }
}
