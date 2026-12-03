import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../session.dart';
import 'account_screen.dart';
import 'alerts_screen.dart';
import 'participants_screen.dart';
import 'scan_screen.dart';

/// Bottom navigation: People, Scan, Alerts (with unread badge), Account.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.session});

  final Session session;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> with WidgetsBindingObserver {
  int _tab = 0;
  int _unread = 0;
  Timer? _poll;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _refreshUnread();
    // Until push notifications are connected (Firebase), check for new alerts every minute.
    _poll = Timer.periodic(const Duration(minutes: 1), (_) => _refreshUnread());
  }

  @override
  void dispose() {
    _poll?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _refreshUnread();
  }

  Future<void> _refreshUnread() async {
    try {
      final page = await widget.session.api.alerts(unreadOnly: true);
      if (mounted) setState(() => _unread = page.unreadCount);
    } catch (_) {
      // Offline: keep the last count.
    }
  }

  @override
  Widget build(BuildContext context) {
    final screens = [
      ParticipantsScreen(session: widget.session),
      ScanScreen(session: widget.session, active: _tab == 1),
      AlertsScreen(session: widget.session, onUnreadChanged: (n) => setState(() => _unread = n)),
      AccountScreen(session: widget.session),
    ];

    return Scaffold(
      body: IndexedStack(index: _tab, children: screens),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) {
          setState(() => _tab = i);
          if (i == 2) _refreshUnread();
        },
        destinations: [
          const NavigationDestination(icon: Icon(Icons.people_outline), selectedIcon: Icon(Icons.people), label: 'People'),
          const NavigationDestination(icon: Icon(Icons.qr_code_scanner), label: 'Scan'),
          NavigationDestination(
            icon: Badge(isLabelVisible: _unread > 0, label: Text(_unread > 99 ? '99+' : '$_unread'), child: const Icon(Icons.notifications_none)),
            selectedIcon: Badge(isLabelVisible: _unread > 0, label: Text(_unread > 99 ? '99+' : '$_unread'), child: const Icon(Icons.notifications)),
            label: 'Alerts',
          ),
          const NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person), label: 'Account'),
        ],
      ),
    );
  }
}
