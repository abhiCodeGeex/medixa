/// Data returned by the Medixa API (see docs/api.md). Unknown or missing fields fall back safely.
library;

String _s(dynamic v) => v == null ? '' : '$v';
DateTime? _date(dynamic v) => v == null ? null : DateTime.tryParse('$v')?.toLocal();

class AppUser {
  AppUser({required this.id, required this.name, required this.email, required this.twoFactorEnabled});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
        id: j['id'] as int,
        name: _s(j['name']),
        email: _s(j['email']),
        twoFactorEnabled: j['two_factor_enabled'] == true,
      );

  final int id;
  final String name;
  final String email;
  final bool twoFactorEnabled;
}

class LevelCount {
  LevelCount({required this.level, required this.label, required this.participants});
  final int level;
  final String label;
  final int participants;
}

class MeInfo {
  MeInfo({required this.user, required this.participantCount, required this.highestLevel, required this.byLevel, required this.organisations});

  factory MeInfo.fromJson(Map<String, dynamic> j) {
    final access = (j['access'] as Map<String, dynamic>?) ?? {};
    return MeInfo(
      user: AppUser.fromJson(j['user'] as Map<String, dynamic>),
      participantCount: (access['participants'] as int?) ?? 0,
      highestLevel: access['highest_level'] as int?,
      byLevel: ((access['by_level'] as List?) ?? [])
          .map((e) => LevelCount(level: e['level'] as int, label: _s(e['label']), participants: (e['participants'] as int?) ?? 0))
          .toList(),
      organisations: ((j['organisations'] as List?) ?? []).map((e) => '${e['name']} (${e['level_label']})').toList(),
    );
  }

  final AppUser user;
  final int participantCount;
  final int? highestLevel;
  final List<LevelCount> byLevel;
  final List<String> organisations;
}

class ParticipantSummary {
  ParticipantSummary({
    required this.id,
    required this.name,
    required this.initials,
    required this.statusLabel,
    required this.status,
    required this.idTypeLabel,
    required this.idActive,
    required this.level,
    required this.levelLabel,
    required this.photoUrl,
  });

  factory ParticipantSummary.fromJson(Map<String, dynamic> j) => ParticipantSummary(
        id: j['id'] as int,
        name: _s(j['name']),
        initials: _s(j['initials']).isEmpty ? '?' : _s(j['initials']),
        status: _s(j['status']),
        statusLabel: _s(j['status_label']),
        idTypeLabel: _s(j['id_type_label']),
        idActive: j['id_active'] == true,
        level: j['level'] as int?,
        levelLabel: _s(j['level_label']),
        photoUrl: j['photo_url'] as String?,
      );

  final int id;
  final String name;
  final String initials;
  final String status;
  final String statusLabel;
  final String idTypeLabel;
  final bool idActive;
  final int? level;
  final String levelLabel;
  final String? photoUrl;
}

class SectionFile {
  SectionFile({required this.name, required this.downloadUrl});
  final String name;
  final String downloadUrl;
}

class SectionField {
  SectionField({required this.label, required this.type, required this.display, required this.files});

  factory SectionField.fromJson(Map<String, dynamic> j) {
    final value = j['value'];
    return SectionField(
      label: _s(j['label']),
      type: _s(j['type']),
      display: _s(j['display']),
      files: (j['type'] == 'files' && value is List)
          ? value.map((f) => SectionFile(name: _s(f['name']), downloadUrl: _s(f['download_url']))).toList()
          : const [],
    );
  }

  final String label;
  final String type;
  final String display;
  final List<SectionFile> files;
}

class Section {
  Section({required this.key, required this.label, required this.emergency, required this.records, required this.actions, required this.fields});

  factory Section.fromJson(Map<String, dynamic> j) => Section(
        key: _s(j['key']),
        label: _s(j['label']),
        emergency: j['emergency'] == true,
        records: j['records'] == true,
        actions: ((j['actions'] as List?) ?? []).map((e) => '$e').toList(),
        fields: ((j['fields'] as List?) ?? []).map((e) => SectionField.fromJson(e as Map<String, dynamic>)).toList(),
      );

  final String key;
  final String label;
  final bool emergency;
  final bool records;
  final List<String> actions;
  final List<SectionField> fields;
}

class ParticipantDetail {
  ParticipantDetail({required this.summary, required this.dateOfBirth, required this.canManage, required this.webUrl, required this.sections});

  factory ParticipantDetail.fromJson(Map<String, dynamic> j) => ParticipantDetail(
        summary: ParticipantSummary.fromJson(j),
        dateOfBirth: _date(j['date_of_birth']),
        canManage: j['can_manage'] == true,
        webUrl: _s(j['web_url']),
        sections: ((j['sections'] as List?) ?? []).map((e) => Section.fromJson(e as Map<String, dynamic>)).toList(),
      );

  final ParticipantSummary summary;
  final DateTime? dateOfBirth;
  final bool canManage;
  final String webUrl;
  final List<Section> sections;
}

class CareNote {
  CareNote({required this.id, required this.category, required this.categoryLabel, required this.body, required this.author, required this.createdAt});

  factory CareNote.fromJson(Map<String, dynamic> j) => CareNote(
        id: j['id'] as int,
        category: _s(j['category']),
        categoryLabel: _s(j['category_label']),
        body: _s(j['body']),
        author: _s((j['author'] as Map?)?['name']),
        createdAt: _date(j['created_at']),
      );

  final int id;
  final String category;
  final String categoryLabel;
  final String body;
  final String author;
  final DateTime? createdAt;
}

class CareNotesPage {
  CareNotesPage({required this.notes, required this.canCreate, required this.categories, required this.lastPage});

  factory CareNotesPage.fromJson(Map<String, dynamic> j) => CareNotesPage(
        notes: ((j['data'] as List?) ?? []).map((e) => CareNote.fromJson(e as Map<String, dynamic>)).toList(),
        canCreate: j['can_create'] == true,
        categories: ((j['categories'] as Map?) ?? {}).map((k, v) => MapEntry('$k', '$v')),
        lastPage: ((j['meta'] as Map?)?['last_page'] as int?) ?? 1,
      );

  final List<CareNote> notes;
  final bool canCreate;
  final Map<String, String> categories;
  final int lastPage;
}

class AlertItem {
  AlertItem({
    required this.id,
    required this.type,
    required this.title,
    required this.body,
    required this.participantId,
    required this.mapUrl,
    required this.read,
    required this.createdAt,
  });

  factory AlertItem.fromJson(Map<String, dynamic> j) => AlertItem(
        id: _s(j['id']),
        type: _s(j['type']),
        title: _s(j['title']),
        body: _s(j['body']),
        participantId: j['participant_id'] as int?,
        mapUrl: j['map_url'] as String?,
        read: j['read'] == true,
        createdAt: _date(j['created_at']),
      );

  final String id;
  final String type;
  final String title;
  final String body;
  final int? participantId;
  final String? mapUrl;
  bool read;
  final DateTime? createdAt;
}

class AlertsPage {
  AlertsPage({required this.alerts, required this.unreadCount});

  factory AlertsPage.fromJson(Map<String, dynamic> j) => AlertsPage(
        alerts: ((j['data'] as List?) ?? []).map((e) => AlertItem.fromJson(e as Map<String, dynamic>)).toList(),
        unreadCount: (j['unread_count'] as int?) ?? 0,
      );

  final List<AlertItem> alerts;
  final int unreadCount;
}
