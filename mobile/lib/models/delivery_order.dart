class DeliveryOrder {
  const DeliveryOrder({
    required this.id,
    required this.customerName,
    required this.customerPhone,
    required this.deliveryAddress,
    required this.latitude,
    required this.longitude,
    required this.status,
    required this.statusLabel,
    required this.createdAt,
  });

  final int id;
  final String customerName;
  final String customerPhone;
  final String deliveryAddress;
  final double latitude;
  final double longitude;
  final String status;
  final String statusLabel;
  final DateTime createdAt;

  factory DeliveryOrder.fromJson(Map<String, dynamic> json) {
    return DeliveryOrder(
      id: json['id'] as int,
      customerName: json['customer_name'] as String,
      customerPhone: json['customer_phone'] as String,
      deliveryAddress: json['delivery_address'] as String,
      latitude: (json['delivery_latitude'] as num).toDouble(),
      longitude: (json['delivery_longitude'] as num).toDouble(),
      status: json['status'] as String,
      statusLabel: json['status_label'] as String,
      createdAt: DateTime.parse(json['created_at'] as String).toLocal(),
    );
  }
}
