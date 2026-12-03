import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// A participant's care notes, newest first. "Add note" shows only when the user's level may create.
class CareNotesScreen extends StatefulWidget {
  const CareNotesScreen({super.key, required this.session, required this.participantId, required this.participantName});

  final Session session;
  final int participantId;
  final String participantName;

  @override
  State<CareNotesScreen> createState() => _CareNotesScreenState();
}

class _CareNotesScreenState extends State<CareNotesScreen> {
  late Future<CareNotesPage> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.session.api.careNotes(widget.participantId);
  }

  Future<void> _refresh() async {
    final f = widget.session.api.careNotes(widget.participantId);
    setState(() => _future = f);
    await f;
  }

  Future<void> _add(CareNotesPage page) async {
    final added = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _AddNoteSheet(session: widget.session, participantId: widget.participantId, categories: page.categories),
    );
    if (added == true) {
      if (mounted) showSnack(context, 'Note saved');
      _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<CareNotesPage>(
      future: _future,
      builder: (context, snap) {
        final page = snap.data;
        return Scaffold(
          appBar: AppBar(title: Text('Care notes · ${widget.participantName}')),
          floatingActionButton: (page != null && page.canCreate)
              ? FloatingActionButton.extended(onPressed: () => _add(page), icon: const Icon(Icons.add), label: const Text('Add note'))
              : null,
          body: RefreshIndicator(
            onRefresh: _refresh,
            child: () {
              if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
              if (snap.hasError) return ListView(children: [StateMessage.error(snap.error!, onRetry: _refresh)]);
              if (page!.notes.isEmpty) {
                return ListView(children: const [StateMessage(icon: Icons.sticky_note_2_outlined, title: 'No notes yet')]);
              }
              return ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 96),
                itemCount: page.notes.length,
                separatorBuilder: (_, __) => const SizedBox(height: 10),
                itemBuilder: (context, i) => _NoteCard(note: page.notes[i]),
              );
            }(),
          ),
        );
      },
    );
  }
}

class _NoteCard extends StatelessWidget {
  const _NoteCard({required this.note});

  final CareNote note;

  @override
  Widget build(BuildContext context) {
    final incident = note.category == 'incident';
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(child: Text(note.author.isEmpty ? 'Unknown' : note.author, style: const TextStyle(fontWeight: FontWeight.w700, color: MxColors.navy))),
            Pill(note.categoryLabel,
                color: incident ? MxColors.danger : MxColors.blue,
                background: incident ? const Color(0xFFFDECEC) : MxColors.soft),
          ]),
          const SizedBox(height: 2),
          Text(formatDateTime(note.createdAt), style: const TextStyle(color: MxColors.muted, fontSize: 12)),
          const SizedBox(height: 8),
          Text(note.body, style: const TextStyle(fontSize: 15, color: MxColors.navy)),
        ]),
      ),
    );
  }
}

class _AddNoteSheet extends StatefulWidget {
  const _AddNoteSheet({required this.session, required this.participantId, required this.categories});

  final Session session;
  final int participantId;
  final Map<String, String> categories;

  @override
  State<_AddNoteSheet> createState() => _AddNoteSheetState();
}

class _AddNoteSheetState extends State<_AddNoteSheet> {
  final _body = TextEditingController();
  late String _category = widget.categories.keys.firstOrNull ?? 'general';
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _body.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_body.text.trim().isEmpty) {
      setState(() => _error = 'Write the note first.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.session.api.addCareNote(widget.participantId, category: _category, body: _body.text.trim());
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(context).viewInsets.bottom + 16),
      child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const Text('Add a note', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: MxColors.navy)),
        const SizedBox(height: 14),
        DropdownButtonFormField<String>(
          initialValue: _category,
          decoration: const InputDecoration(labelText: 'Category'),
          items: [for (final e in widget.categories.entries) DropdownMenuItem(value: e.key, child: Text(e.value))],
          onChanged: (v) => setState(() => _category = v ?? _category),
        ),
        if (_category == 'incident')
          const Padding(
            padding: EdgeInsets.only(top: 6),
            child: Text('Incident notes alert the participant\'s family and managers.', style: TextStyle(color: MxColors.warn, fontSize: 13)),
          ),
        const SizedBox(height: 12),
        TextField(
          controller: _body,
          minLines: 4,
          maxLines: 8,
          maxLength: 5000,
          decoration: const InputDecoration(labelText: 'Note', alignLabelWithHint: true),
        ),
        if (_error != null) Text(_error!, style: const TextStyle(color: MxColors.danger)),
        const SizedBox(height: 8),
        FilledButton(
          onPressed: _busy ? null : _save,
          child: _busy
              ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
              : const Text('Save note'),
        ),
      ]),
    );
  }
}
