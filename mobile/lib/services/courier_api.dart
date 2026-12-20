import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../models/auth_session.dart';
import '../models/courier_user.dart';
import '../models/delivery_order.dart';

abstract interface class CourierApi {
  Future<AuthSession> login({
    required String email,
    required String password,
    required String deviceName,
  });
  Future<List<DeliveryOrder>> fetchOrders(String token, {String? status});
  Future<DeliveryOrder> updateOrderStatus(
    String token, {
    required int orderId,
    required String status,
  });
  Future<void> updateLocation(
    String token, {
    required double latitude,
    required double longitude,
  });
  Future<void> logout(String token);
}

class ApiException implements Exception {
  const ApiException(this.message, [this.statusCode]);

  final String message;
  final int? statusCode;

  bool get isUnauthorized => statusCode == 401;
}

class ApiClient implements CourierApi {
  ApiClient({http.Client? httpClient, String? baseUrl})
    : _httpClient = httpClient ?? http.Client(),
      baseUrl =
          baseUrl ??
          const String.fromEnvironment(
            'API_BASE_URL',
            defaultValue: 'http://10.0.2.2:8000',
          );

  final http.Client _httpClient;
  final String baseUrl;

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
    required String deviceName,
  }) async {
    final response = await _send(
      () => _httpClient.post(
        _uri('/api/login'),
        headers: _headers(),
        body: jsonEncode({
          'email': email,
          'password': password,
          'device_name': deviceName,
        }),
      ),
    );
    final data = _decode(response);

    return AuthSession(
      token: data['token'] as String,
      user: CourierUser.fromJson(data['user'] as Map<String, dynamic>),
    );
  }

  @override
  Future<List<DeliveryOrder>> fetchOrders(
    String token, {
    String? status,
  }) async {
    final response = await _send(
      () => _httpClient.get(
        _uri('/api/orders', status == null ? null : {'status': status}),
        headers: _headers(token),
      ),
    );
    final data = _decode(response);

    return (data['data'] as List<dynamic>)
        .map((order) => DeliveryOrder.fromJson(order as Map<String, dynamic>))
        .toList();
  }

  @override
  Future<DeliveryOrder> updateOrderStatus(
    String token, {
    required int orderId,
    required String status,
  }) async {
    final response = await _send(
      () => _httpClient.patch(
        _uri('/api/orders/$orderId/status'),
        headers: _headers(token),
        body: jsonEncode({'status': status}),
      ),
    );
    final data = _decode(response);

    return DeliveryOrder.fromJson(data['data'] as Map<String, dynamic>);
  }

  @override
  Future<void> updateLocation(
    String token, {
    required double latitude,
    required double longitude,
  }) async {
    final response = await _send(
      () => _httpClient.post(
        _uri('/api/location'),
        headers: _headers(token),
        body: jsonEncode({'latitude': latitude, 'longitude': longitude}),
      ),
    );
    _decode(response);
  }

  @override
  Future<void> logout(String token) async {
    final response = await _send(
      () => _httpClient.post(_uri('/api/logout'), headers: _headers(token)),
    );
    _decode(response);
  }

  Uri _uri(String path, [Map<String, String>? query]) {
    return Uri.parse('$baseUrl$path').replace(queryParameters: query);
  }

  Map<String, String> _headers([String? token]) {
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
    };
  }

  Future<http.Response> _send(Future<http.Response> Function() request) async {
    try {
      return await request().timeout(const Duration(seconds: 12));
    } on http.ClientException {
      throw const ApiException(
        'Не удалось подключиться к серверу. Проверьте Laravel.',
      );
    } on TimeoutException {
      throw const ApiException('Сервер не отвечает. Попробуйте ещё раз.');
    }
  }

  Map<String, dynamic> _decode(http.Response response) {
    final data =
        jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return data;
    }

    final errors = data['errors'] as Map<String, dynamic>?;
    final firstError = errors?.values
        .expand((value) => value as List<dynamic>)
        .firstOrNull;

    throw ApiException(
      firstError as String? ?? data['message'] as String? ?? 'Ошибка сервера.',
      response.statusCode,
    );
  }
}
