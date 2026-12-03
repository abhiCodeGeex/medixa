import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/models.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// Who is logged in, their levels and teams, links to the website settings, and log out.
class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key, required this.session});

  final Session session;

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  late Future<MeInfo> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.session.api.me();
  }

  void _web(String path) => launchUrl(Uri.parse('${widget.session.server}$path'), mode: LaunchMode.externalApplication);

  Future<void> _logout() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Log out?'),
        content: const Text('You will need your password (and two-factor code) to log in again.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Log out')),
        ],
      ),
    );
    if (ok == true) await widget.session.logout();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Account')),
      body: FutureBuilder<MeInfo>(
        future: _future,
        builder: (context, snap) {
          final me = snap.data;
          return ListView(padding: const EdgeInsets.all(16), children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(me?.user.name ?? widget.session.userName ?? '',
                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: MxColors.navy)),
                  Text(me?.user.email ?? widget.session.userEmail ?? '', style: const TextStyle(color: MxColors.muted)),
                  const SizedBox(height: 10),
                  if (me != null)
                    Wrap(spacing: 6, runSpacing: 6, children: [
                      Pill('${me.participantCount} participant${me.participantCount == 1 ? '' : 's'}'),
                      for (final l in me.byLevel) Pill('${l.label}: ${l.participants}', color: MxColors.muted, background: const Color(0xFFEEF2F5)),
                      Pill(me.user.twoFactorEnabled ? 'Two-factor on' : 'Two-factor off',
                          color: me.user.twoFactorEnabled ? MxColors.blue : MxColors.warn,
                          background: me.user.twoFactorEnabled ? MxColors.soft : const Color(0xFFFEF3DC)),
                    ])
                  else if (snap.hasError)
                    Text('Could not load your details.', style: TextStyle(color: Colors.red.shade700))
                  else
                    const LinearProgressIndicator(),
                  if (me != null && me.organisations.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Text('Team: ${me.organisations.join(', ')}', style: const TextStyle(color: MxColors.muted)),
                  ],
                ]),
              ),
            ),
            const SizedBox(height: 14),
            Card(
              child: Column(children: [
                ListTile(leading: const Icon(Icons.settings_outlined), title: const Text('Account settings'), trailing: const Icon(Icons.open_in_new, size: 18), onTap: () => _web('/care/settings')),
                const Divider(height: 1),
                ListTile(leading: const Icon(Icons.shield_outlined), title: const Text('Two-factor authentication'), trailing: const Icon(Icons.open_in_new, size: 18), onTap: () => _web('/care/settings/two-factor')),
                const Divider(height: 1),
                ListTile(leading: const Icon(Icons.notifications_active_outlined), title: const Text('Alert preferences'), trailing: const Icon(Icons.open_in_new, size: 18), onTap: () => _web('/care/alerts')),
              ]),
            ),
            const SizedBox(height: 14),
            OutlinedButton.icon(
              onPressed: _logout,
              icon: const Icon(Icons.logout, color: MxColors.danger),
              label: const Text('Log out', style: TextStyle(color: MxColors.danger)),
            ),
            const SizedBox(height: 16),
            Text('Server: ${widget.session.server}', textAlign: TextAlign.center, style: const TextStyle(color: MxColors.muted, fontSize: 12)),
          ]);
        },
      ),
    );
  }
}

