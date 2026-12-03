import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/models.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'care_notes_screen.dart';

/// A participant's profile: only the sections the user's level may view, in template order.
/// Editing happens on the website (the API only reads sections), so edit rights open the web page.
class ParticipantScreen extends StatefulWidget {
  const ParticipantScreen({super.key, required this.session, required this.participantId, required this.title});

  final Session session;
  final int participantId;
  final String title;

  @override
  State<ParticipantScreen> createState() => _ParticipantScreenState();
}

class _ParticipantScreenState extends State<ParticipantScreen> {
  late Future<ParticipantDetail> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.session.api.participant(widget.participantId);
  }

  Future<void> _refresh() async {
    final f = widget.session.api.participant(widget.participantId);
    setState(() => _future = f);
    await f;
  }

  void _openWeb(String url) => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.title)),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<ParticipantDetail>(
          future: _future,
          builder: (context, snap) {
            if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
            if (snap.hasError) return ListView(children: [StateMessage.error(snap.error!, onRetry: _refresh)]);
            final d = snap.data!;
            final canEditSomething = d.sections.any((s) => !s.records && (s.actions.contains('edit') || s.actions.contains('create')));

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
              children: [
                _Header(session: widget.session, d: d),
                if (canEditSomething && d.webUrl.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  OutlinedButton.icon(
                    onPressed: () => _openWeb(d.webUrl),
                    icon: const Icon(Icons.edit_outlined),
                    label: const Text('Edit on the website'),
                  ),
                ],
                const SizedBox(height: 14),
                if (d.sections.isEmpty)
                  const StateMessage(icon: Icons.lock_outline, title: 'Nothing to show', message: 'Your access level does not include any sections of this profile.'),
                for (final s in d.sections) ...[
                  _SectionCard(session: widget.session, participant: d, section: s, onOpenFile: _openWeb),
                  const SizedBox(height: 12),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header({required this.session, required this.d});

  final Session session;
  final ParticipantDetail d;

  @override
  Widget build(BuildContext context) {
    final p = d.summary;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(children: [
          ParticipantAvatar(api: session.api, initials: p.initials, photoUrl: p.photoUrl, size: 64),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(p.name, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: MxColors.navy)),
              if (d.dateOfBirth != null) Text('Born ${formatDate(d.dateOfBirth)}', style: const TextStyle(color: MxColors.muted)),
              const SizedBox(height: 6),
              Wrap(spacing: 6, runSpacing: 4, children: [
                Pill(p.statusLabel),
                if (p.levelLabel.isNotEmpty) Pill('Your level: ${p.levelLabel}', color: MxColors.muted, background: const Color(0xFFEEF2F5)),
                if (!p.idActive) const Pill('ID deactivated', color: MxColors.warn, background: Color(0xFFFEF3DC)),
              ]),
            ]),
          ),
        ]),
      ),
    );
  }
}

class _SectionCard extends StatelessWidget {
  const _SectionCard({required this.session, required this.participant, required this.section, required this.onOpenFile});

  final Session session;
  final ParticipantDetail participant;
  final Section section;
  final void Function(String url) onOpenFile;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(child: Text(section.label, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: MxColors.navy))),
            if (section.emergency) const Pill('Emergency', color: MxColors.warn, background: Color(0xFFFEF3DC)),
          ]),
          const SizedBox(height: 6),
          if (section.records)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: OutlinedButton.icon(
                icon: const Icon(Icons.sticky_note_2_outlined),
                label: Text('Open ${section.label.toLowerCase()}'),
                onPressed: () => Navigator.of(context).push(MaterialPageRoute(
                  builder: (_) => CareNotesScreen(session: session, participantId: participant.summary.id, participantName: participant.summary.name),
                )),
              ),
            )
          else
            for (final f in section.fields) _FieldRow(field: f, onOpenFile: onOpenFile),
        ]),
      ),
    );
  }
}

class _FieldRow extends StatelessWidget {
  const _FieldRow({required this.field, required this.onOpenFile});

  final SectionField field;
  final void Function(String url) onOpenFile;

  @override
  Widget build(BuildContext context) {
    final empty = field.display.isEmpty;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(vertical: 9),
      decoration: const BoxDecoration(border: Border(top: BorderSide(color: Color(0xFFEEF3F7)))),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(field.label, style: const TextStyle(color: MxColors.muted, fontSize: 13)),
        const SizedBox(height: 2),
        if (field.files.isNotEmpty)
          for (final file in field.files)
            InkWell(
              onTap: () => onOpenFile(file.downloadUrl),
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 3),
                child: Row(children: [
                  const Icon(Icons.description_outlined, size: 18, color: MxColors.blue),
                  const SizedBox(width: 6),
                  Expanded(child: Text(file.name, style: const TextStyle(color: MxColors.blue, fontWeight: FontWeight.w600))),
                ]),
              ),
            )
        else
          Text(empty ? '—' : field.display,
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w500, color: empty ? MxColors.muted : MxColors.navy)),
      ]),
    );
  }
}
