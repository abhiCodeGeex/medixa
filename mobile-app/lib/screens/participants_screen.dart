import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'participant_screen.dart';

/// Everyone the user has a level on (directly or through their team), with search.
class ParticipantsScreen extends StatefulWidget {
  const ParticipantsScreen({super.key, required this.session});

  final Session session;

  @override
  State<ParticipantsScreen> createState() => _ParticipantsScreenState();
}

class _ParticipantsScreenState extends State<ParticipantsScreen> {
  final _search = TextEditingController();
  Timer? _debounce;
  late Future<List<ParticipantSummary>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<List<ParticipantSummary>> _load() => widget.session.api.participants(query: _search.text);

  Future<void> _refresh() async {
    final f = _load();
    setState(() => _future = f);
    await f;
  }

  void _onSearch(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), _refresh);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Participants')),
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: TextField(
            controller: _search,
            onChanged: _onSearch,
            textInputAction: TextInputAction.search,
            decoration: const InputDecoration(prefixIcon: Icon(Icons.search), hintText: 'Search by name'),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _refresh,
            child: FutureBuilder<List<ParticipantSummary>>(
              future: _future,
              builder: (context, snap) {
                if (snap.connectionState != ConnectionState.done) {
                  return const Center(child: CircularProgressIndicator());
                }
                if (snap.hasError) {
                  return ListView(children: [StateMessage.error(snap.error!, onRetry: _refresh)]);
                }
                final people = snap.data!;
                if (people.isEmpty) {
                  return ListView(children: [
                    StateMessage(
                      icon: Icons.people_outline,
                      title: _search.text.isEmpty ? 'No participants yet' : 'No matches',
                      message: _search.text.isEmpty
                          ? 'When someone gives you access to a participant, they appear here.'
                          : 'Try another name.',
                    ),
                  ]);
                }
                return ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                  itemCount: people.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (context, i) => _ParticipantTile(session: widget.session, p: people[i]),
                );
              },
            ),
          ),
        ),
      ]),
    );
  }
}

class _ParticipantTile extends StatelessWidget {
  const _ParticipantTile({required this.session, required this.p});

  final Session session;
  final ParticipantSummary p;

  @override
  Widget build(BuildContext context) {
    final needsAttention = p.status == 'needs_attention';
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => ParticipantScreen(session: session, participantId: p.id, title: p.name))),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(children: [
            ParticipantAvatar(api: session.api, initials: p.initials, photoUrl: p.photoUrl),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(p.name, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: MxColors.navy)),
                const SizedBox(height: 6),
                Wrap(spacing: 6, runSpacing: 4, children: [
                  Pill(p.statusLabel,
                      color: needsAttention ? MxColors.warn : MxColors.blue,
                      background: needsAttention ? const Color(0xFFFEF3DC) : MxColors.soft),
                  if (p.levelLabel.isNotEmpty) Pill(p.levelLabel, color: MxColors.muted, background: const Color(0xFFEEF2F5)),
                ]),
              ]),
            ),
            const Icon(Icons.chevron_right, color: MxColors.muted),
          ]),
        ),
      ),
    );
  }
}
