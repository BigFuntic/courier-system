import 'package:material_ui/material_ui.dart';

import 'models/auth_session.dart';
import 'screens/login_screen.dart';
import 'screens/orders_screen.dart';
import 'services/courier_api.dart';
import 'services/location_service.dart';
import 'services/route_service.dart';
import 'services/session_store.dart';

void main() {
  runApp(const CourierApp());
}

class CourierApp extends StatefulWidget {
  const CourierApp({
    super.key,
    this.api,
    this.sessionStore,
    this.locationService,
    this.routeService,
  });

  final CourierApi? api;
  final SessionStore? sessionStore;
  final CourierLocationService? locationService;
  final CourierRouteService? routeService;

  @override
  State<CourierApp> createState() => _CourierAppState();
}

class _CourierAppState extends State<CourierApp> {
  late final CourierApi _api = widget.api ?? ApiClient();
  late final SessionStore _sessionStore =
      widget.sessionStore ?? const SecureSessionStore();
  String? _token;
  bool _isRestoring = true;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final token = await _sessionStore.readToken();
    if (mounted) {
      setState(() {
        _token = token;
        _isRestoring = false;
      });
    }
  }

  Future<void> _handleLogin(AuthSession session) async {
    await _sessionStore.saveToken(session.token);
    if (mounted) {
      setState(() => _token = session.token);
    }
  }

  Future<void> _handleLogout() async {
    await _sessionStore.clear();
    if (mounted) {
      setState(() => _token = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    const teal = Color(0xFF157A73);
    final colorScheme = ColorScheme.fromSeed(
      seedColor: teal,
      primary: teal,
      secondary: const Color(0xFFEDB654),
      surface: Colors.white,
    );

    return MaterialApp(
      title: 'Метка — курьер',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: colorScheme,
        scaffoldBackgroundColor: const Color(0xFFF2F5F2),
        appBarTheme: const AppBarTheme(
          backgroundColor: Color(0xFF12383D),
          foregroundColor: Colors.white,
        ),
        cardTheme: const CardThemeData(
          elevation: 0,
          color: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.all(Radius.circular(12)),
          ),
        ),
        inputDecorationTheme: const InputDecorationTheme(
          border: OutlineInputBorder(),
        ),
        filledButtonTheme: FilledButtonThemeData(
          style: FilledButton.styleFrom(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(8),
            ),
          ),
        ),
      ),
      home: _isRestoring
          ? const Scaffold(body: Center(child: CircularProgressIndicator()))
          : _token == null
          ? LoginScreen(api: _api, onLoggedIn: _handleLogin)
          : OrdersScreen(
              api: _api,
              token: _token!,
              onLogout: _handleLogout,
              onSessionExpired: _handleLogout,
              locationService: widget.locationService,
              routeService: widget.routeService,
            ),
    );
  }
}
