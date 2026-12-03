import 'package:flutter_test/flutter_test.dart';
import 'package:medixa_app/api/models.dart';
import 'package:medixa_app/config.dart';

void main() {
  test('server address is normalised', () {
    expect(AppConfig.normaliseServer('medixa.example'), 'https://medixa.example');
    expect(AppConfig.normaliseServer('https://medixa.example/'), 'https://medixa.example');
    expect(AppConfig.normaliseServer('https://medixa.example/api/v1'), 'https://medixa.example');
    expect(AppConfig.normaliseServer('http://localhost:8100'), 'http://localhost:8100');
  });

  test('participant detail parses sections and fields from the API', () {
    final d = ParticipantDetail.fromJson({
      'id': 12,
      'name': 'Alex Smith',
      'initials': 'AS',
      'status': 'active',
      'status_label': 'Active',
      'id_type_label': 'QR + NFC',
      'id_active': true,
      'level': 2,
      'level_label': 'Level 2',
      'date_of_birth': '1994-03-12',
      'can_manage': false,
      'web_url': 'https://medixa.example/care/participants/12',
      'sections': [
        {
          'key': 'allergies',
          'label': 'Allergies',
          'emergency': true,
          'records': false,
          'actions': ['view'],
          'fields': [
            {'name': 'allergies', 'label': 'Allergies', 'type': 'textarea', 'value': 'Peanuts', 'display': 'Peanuts'},
          ],
        },
        {'key': 'care_notes', 'label': 'Care notes', 'records': true, 'actions': ['view', 'create'], 'fields': []},
      ],
    });

    expect(d.summary.name, 'Alex Smith');
    expect(d.summary.levelLabel, 'Level 2');
    expect(d.sections, hasLength(2));
    expect(d.sections.first.emergency, isTrue);
    expect(d.sections.first.fields.single.display, 'Peanuts');
    expect(d.sections.last.records, isTrue);
    expect(d.sections.last.actions, contains('create'));
  });
}
