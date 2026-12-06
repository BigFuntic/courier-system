import 'package:material_ui/material_ui.dart';

import '../models/delivery_order.dart';
import '../services/courier_api.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({
    super.key,
    required this.api,
    required this.token,
    required this.onLogout,
    required this.onSessionExpired,
  });

  final CourierApi api;
  final String token;
  final VoidCallback onLogout;
  final VoidCallback onSessionExpired;

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  final _filters = <String, String>{
    '': 'Все',
    'assigned': 'Назначены',
    'accepted': 'Приняты',
    'in_transit': 'В пути',
    'delivered': 'Доставлены',
  };
  List<DeliveryOrder> _orders = [];
  bool _isLoading = true;
  String? _error;
  String _selectedStatus = '';

  @override
  void initState() {
    super.initState();
    _loadOrders();
  }

  Future<void> _loadOrders() async {
    setState(() {
      _isLoading = _orders.isEmpty;
      _error = null;
    });

    try {
      final orders = await widget.api.fetchOrders(
        widget.token,
        status: _selectedStatus.isEmpty ? null : _selectedStatus,
      );
      if (mounted) {
        setState(() {
          _orders = orders;
          _isLoading = false;
        });
      }
    } on ApiException catch (error) {
      if (error.isUnauthorized) {
        widget.onSessionExpired();
        return;
      }
      if (mounted) {
        setState(() {
          _error = error.message;
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _logout() async {
    try {
      await widget.api.logout(widget.token);
    } on ApiException {
      // Local logout must work without a network connection.
    } finally {
      widget.onLogout();
    }
  }

  void _showOrder(DeliveryOrder order) {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 0, 24, 28),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Заказ № ${order.id}',
                style: const TextStyle(
                  color: Color(0xFF157A73),
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 10),
              Text(
                order.deliveryAddress,
                style: Theme.of(context).textTheme.headlineSmall
                    ?.copyWith(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 22),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.person_outline),
                title: Text(order.customerName),
                subtitle: const Text('Получатель'),
              ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.phone_outlined),
                title: Text(order.customerPhone),
                subtitle: const Text('Телефон'),
              ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.location_on_outlined),
                title: Text(
                  '${order.latitude.toStringAsFixed(6)}, ${order.longitude.toStringAsFixed(6)}',
                ),
                subtitle: const Text('Координаты доставки'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Row(
          children: [
            Icon(Icons.location_on, color: Color(0xFFEDB654)),
            SizedBox(width: 7),
            Text('Метка'),
          ],
        ),
        actions: [
          IconButton(
            onPressed: _loadOrders,
            icon: const Icon(Icons.refresh),
            tooltip: 'Обновить заказы',
          ),
          IconButton(
            onPressed: _logout,
            icon: const Icon(Icons.logout),
            tooltip: 'Выйти',
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _loadOrders,
        child: CustomScrollView(
          key: const Key('orders-scroll'),
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 22, 20, 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Мои заказы',
                      style: Theme.of(context).textTheme.headlineMedium
                          ?.copyWith(
                            fontWeight: FontWeight.w600,
                            letterSpacing: -0.8,
                          ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      _orders.isEmpty
                          ? 'Загрузим назначенные доставки'
                          : 'Доставок в списке: ${_orders.length}',
                      style: const TextStyle(color: Color(0xFF61736E)),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      height: 40,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        itemCount: _filters.length,
                        separatorBuilder: (_, _) => const SizedBox(width: 8),
                        itemBuilder: (context, index) {
                          final entry = _filters.entries.elementAt(index);
                          return ChoiceChip(
                            label: Text(entry.value),
                            selected: _selectedStatus == entry.key,
                            onSelected: (_) {
                              setState(() => _selectedStatus = entry.key);
                              _loadOrders();
                            },
                          );
                        },
                      ),
                    ),
                  ],
                ),
              ),
            ),
            if (_isLoading)
              const SliverFillRemaining(
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_error != null)
              SliverFillRemaining(
                child: _ErrorView(message: _error!, onRetry: _loadOrders),
              )
            else if (_orders.isEmpty)
              const SliverFillRemaining(
                child: Center(
                  child: Padding(
                    padding: EdgeInsets.all(32),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.inventory_2_outlined,
                          size: 52,
                          color: Color(0xFF157A73),
                        ),
                        SizedBox(height: 16),
                        Text(
                          'Заказов пока нет',
                          style: TextStyle(
                            fontSize: 21,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        SizedBox(height: 8),
                        Text(
                          'Потяните вниз, чтобы проверить новые доставки.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: Color(0xFF61736E)),
                        ),
                      ],
                    ),
                  ),
                ),
              )
            else
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                sliver: SliverList.separated(
                  itemCount: _orders.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 12),
                  itemBuilder: (context, index) => _OrderCard(
                    order: _orders[index],
                    onTap: () => _showOrder(_orders[index]),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _OrderCard extends StatelessWidget {
  const _OrderCard({required this.order, required this.onTap});

  final DeliveryOrder order;
  final VoidCallback onTap;

  Color _statusColor() {
    return switch (order.status) {
      'delivered' => const Color(0xFF286545),
      'assigned' => const Color(0xFF9A6719),
      'in_transit' => const Color(0xFF505292),
      _ => const Color(0xFF157A73),
    };
  }

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      margin: EdgeInsets.zero,
      child: InkWell(
        onTap: onTap,
        child: IntrinsicHeight(
          child: Row(
            children: [
              Container(width: 5, color: _statusColor()),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              'Заказ № ${order.id}',
                              style: TextStyle(
                                color: _statusColor(),
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 9,
                              vertical: 5,
                            ),
                            decoration: BoxDecoration(
                              color: _statusColor().withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(5),
                            ),
                            child: Text(
                              order.statusLabel,
                              style: TextStyle(
                                color: _statusColor(),
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      Text(
                        order.deliveryAddress,
                        style: const TextStyle(
                          fontSize: 19,
                          fontWeight: FontWeight.w600,
                          height: 1.3,
                        ),
                      ),
                      const SizedBox(height: 18),
                      Row(
                        children: [
                          const Icon(
                            Icons.person_outline,
                            size: 19,
                            color: Color(0xFF61736E),
                          ),
                          const SizedBox(width: 8),
                          Expanded(child: Text(order.customerName)),
                        ],
                      ),
                      const SizedBox(height: 7),
                      Row(
                        children: [
                          const Icon(
                            Icons.phone_outlined,
                            size: 19,
                            color: Color(0xFF61736E),
                          ),
                          const SizedBox(width: 8),
                          Text(order.customerPhone),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ErrorView extends StatelessWidget {
  const _ErrorView({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              size: 52,
              color: Color(0xFFA43E3E),
            ),
            const SizedBox(height: 16),
            Text(message, textAlign: TextAlign.center),
            const SizedBox(height: 18),
            FilledButton(
              key: const Key('retry-button'),
              onPressed: onRetry,
              child: const Text('Повторить'),
            ),
          ],
        ),
      ),
    );
  }
}
