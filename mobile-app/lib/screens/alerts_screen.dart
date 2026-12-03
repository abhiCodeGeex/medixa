import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/models.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'participant_screen.dart';

/// The user's alerts: emergency views, "Alert carers", incident notes and (if switched on) scans.
class AlertsScreen extends StatefulWidget {
  const AlertsScreen({super.key, required this.session, required this.onUnreadChanged});

  final Session session;
  final ValueChanged<int> onUnreadChanged;

  @override
  State<AlertsScreen> createState() => _AlertsScreenState();
}

class _AlertsScreenState extends State<AlertsScreen> {
  late Future<AlertsPage> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<AlertsPage> _load() async {
    final page = await widget.session.api.alerts();
    widget.onUnreadChanged(page.unreadCount);
    return page;
  }

  Future<void> _refresh() async {
    final f = _load();
    setState(() => _future = f);
    await f;
  }

  Future<void> _open(AlertItem a) async {
    if (!a.read) {
      widget.session.api.markAlertRead(a.id).then((_) => _refresh()).catchError((_) {});
    }
    if (a.participantId != null) {
      await Navigator.of(context).push(MaterialPageRoute(
        builder: (_) => ParticipantScreen(session: widget.session, participantId: a.participantId!, title: 'Participant'),
      ));
    }
  }

  Future<void> _markAll() async {
    try {
      await widget.session.api.markAllAlertsRead();
      await _refresh();
    } catch (e) {
      if (mounted) showSnack(context, 'Could not mark alerts as read', error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Alerts'), actions: [
        TextButton(onPressed: _markAll, child: const Text('Mark all read')),
      ]),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<AlertsPage>(
          future: _future,
          builder: (context, snap) {
            if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
            if (snap.hasError) return ListView(children: [StateMessage.error(snap.error!, onRetry: _refresh)]);
            final alerts = snap.data!.alerts;
            if (alerts.isEmpty) {
              return ListView(children: const [
                StateMessage(icon: Icons.notifications_none, title: 'No alerts yet', message: 'Emergency views, "Alert carers" and incident notes show here.'),
              ]);
            }
            return ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              itemCount: alerts.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, i) => _AlertCard(alert: alerts[i], onTap: () => _open(alerts[i])),
            );
          },
        ),
      ),
    );
  }
}

class _AlertCard extends StatelessWidget {
  const _AlertCard({required this.alert, required this.onTap});

  final AlertItem alert;
  final VoidCallback onTap;

  IconData get _icon => switch (alert.type) {
        'emergency_alert' => Icons.sos,
        'emergency_view' => Icons.health_and_safety_outlined,
        'incident_note' => Icons.report_outlined,
        _ => Icons.qr_code_2,
      };

  @override
  Widget build(BuildContext context) {
    final urgent = alert.type == 'emergency_alert';
    return Card(
      color: alert.read ? Colors.white : const Color(0xFFF2F8FF),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            CircleAvatar(
              backgroundColor: urgent ? const Color(0xFFFDECEC) : MxColors.soft,
              child: Icon(_icon, color: urgent ? MxColors.danger : MxColors.blue),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(alert.title, style: TextStyle(fontWeight: alert.read ? FontWeight.w600 : FontWeight.w800, color: MxColors.navy)),
                if (alert.body.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(alert.body, style: const TextStyle(color: MxColors.navy)),
                ],
                const SizedBox(height: 4),
                Text(formatDateTime(alert.createdAt), style: const TextStyle(color: MxColors.muted, fontSize: 12)),
                if (alert.mapUrl != null && alert.mapUrl!.isNotEmpty)
                  TextButton.icon(
                    style: TextButton.styleFrom(padding: EdgeInsets.zero),
                    onPressed: () => launchUrl(Uri.parse(alert.mapUrl!), mode: LaunchMode.externalApplication),
                    icon: const Icon(Icons.place_outlined, size: 18),
                    label: const Text('Open location in Maps'),
                  ),
              ]),
            ),
            if (!alert.read) const Padding(padding: EdgeInsets.only(top: 4), child: CircleAvatar(radius: 5, backgroundColor: MxColors.blue)),
          ]),
        ),
      ),
    );
  }
}
