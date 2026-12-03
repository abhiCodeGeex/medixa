import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:ndef_record/ndef_record.dart';
import 'package:nfc_manager/nfc_manager.dart';
import 'package:nfc_manager_ndef/nfc_manager_ndef.dart';

import '../api/api_client.dart';
import '../session.dart';
import '../theme.dart';
import 'participant_screen.dart';

/// Scan a participant's QR code with the camera, tap their NFC wristband, or type the code.
/// Whatever is read goes to POST /scan; the app never shows data from the code itself.
class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key, required this.session, required this.active});

  final Session session;

  /// True while the Scan tab is showing; the camera runs only then.
  final bool active;

  @override
  State<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends State<ScanScreen> {
  final MobileScannerController _camera = MobileScannerController(detectionSpeed: DetectionSpeed.noDuplicates);
  bool _busy = false;
  bool _nfcAvailable = false;
  bool _nfcListening = false;
  String? _message;

  @override
  void initState() {
    super.initState();
    NfcManager.instance.checkAvailability().then((v) {
      if (mounted) setState(() => _nfcAvailable = v == NfcAvailability.enabled);
    });
  }

  @override
  void didUpdateWidget(covariant ScanScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.active != oldWidget.active) {
      widget.active ? _camera.start() : _camera.stop();
      if (!widget.active) _stopNfc();
    }
  }

  @override
  void dispose() {
    _stopNfc();
    _camera.dispose();
    super.dispose();
  }

  Future<void> _resolve(String value, String source) async {
    if (_busy || value.trim().isEmpty) return;
    setState(() {
      _busy = true;
      _message = null;
    });
    try {
      final result = await widget.session.api.scan(value, source: source);
      if (!mounted) return;
      await Navigator.of(context).push(MaterialPageRoute(
        builder: (_) => ParticipantScreen(session: widget.session, participantId: result.participantId, title: result.participant.name),
      ));
    } on ApiException catch (e) {
      setState(() => _message = switch (e.code) {
            'unknown_id' => 'This is not a Medixa ID.',
            'id_inactive' => 'This Medixa ID has been switched off.',
            'no_access' => 'You do not have access to this participant.',
            _ => e.message,
          });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _onDetect(BarcodeCapture capture) {
    final value = capture.barcodes.map((b) => b.rawValue).whereType<String>().firstOrNull;
    if (value != null) _resolve(value, 'qr');
  }

  // ---- NFC ----

  Future<void> _startNfc() async {
    setState(() {
      _nfcListening = true;
      _message = null;
    });
    await NfcManager.instance.startSession(
        pollingOptions: {NfcPollingOption.iso14443, NfcPollingOption.iso15693},
        onDiscovered: (NfcTag tag) async {
      final url = _readUri(tag);
      await NfcManager.instance.stopSession();
      if (!mounted) return;
      setState(() => _nfcListening = false);
      if (url == null) {
        setState(() => _message = 'This tag has no Medixa link on it.');
      } else {
        _resolve(url, 'nfc');
      }
    });
  }

  Future<void> _stopNfc() async {
    if (_nfcListening) {
      await NfcManager.instance.stopSession();
      if (mounted) setState(() => _nfcListening = false);
    }
  }

  /// First URI record of the tag's NDEF message (the wristband link).
  static String? _readUri(NfcTag tag) {
    final ndef = Ndef.from(tag);
    final records = ndef?.cachedMessage?.records ?? const <NdefRecord>[];
    for (final r in records) {
      if (r.typeNameFormat == TypeNameFormat.wellKnown && r.type.length == 1 && r.type.first == 0x55 && r.payload.isNotEmpty) {
        final prefix = r.payload.first < _uriPrefixes.length ? _uriPrefixes[r.payload.first] : '';
        return prefix + utf8.decode(r.payload.sublist(1));
      }
    }
    return null;
  }

  // NFC Forum URI record prefixes (first byte of the payload).
  static const _uriPrefixes = ['', 'http://www.', 'https://www.', 'http://', 'https://'];

  // ---- Manual entry ----

  Future<void> _typeCode() async {
    final controller = TextEditingController();
    final value = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Enter the ID link'),
        content: TextField(
          controller: controller,
          autofocus: true,
          keyboardType: TextInputType.url,
          autocorrect: false,
          decoration: const InputDecoration(hintText: 'Link printed under the QR code'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, controller.text), child: const Text('Open')),
        ],
      ),
    );
    if (value != null) _resolve(value, 'manual');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Scan an ID')),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(20),
          child: AspectRatio(
            aspectRatio: 1,
            child: Stack(fit: StackFit.expand, children: [
              if (widget.active)
                MobileScanner(
                  controller: _camera,
                  onDetect: _onDetect,
                  errorBuilder: (context, error) => const ColoredBox(
                    color: MxColors.navy,
                    child: Center(
                      child: Padding(
                        padding: EdgeInsets.all(24),
                        child: Text('Camera not available. Allow camera access in your phone settings, or type the code.',
                            textAlign: TextAlign.center, style: TextStyle(color: Colors.white)),
                      ),
                    ),
                  ),
                )
              else
                const ColoredBox(color: MxColors.navy),
              IgnorePointer(
                child: Center(
                  child: Container(
                    width: 220,
                    height: 220,
                    decoration: BoxDecoration(border: Border.all(color: Colors.white, width: 3), borderRadius: BorderRadius.circular(18)),
                  ),
                ),
              ),
              if (_busy) const ColoredBox(color: Color(0x88000000), child: Center(child: CircularProgressIndicator(color: Colors.white))),
            ]),
          ),
        ),
        const SizedBox(height: 10),
        const Text('Point the camera at the QR code on the participant\'s ID card.', textAlign: TextAlign.center, style: TextStyle(color: MxColors.muted)),
        if (_message != null) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(color: const Color(0xFFFEF3DC), borderRadius: BorderRadius.circular(12)),
            child: Text(_message!, style: const TextStyle(color: Color(0xFF7A4A0E))),
          ),
        ],
        const SizedBox(height: 18),
        if (_nfcAvailable)
          FilledButton.icon(
            onPressed: _busy ? null : (_nfcListening ? _stopNfc : _startNfc),
            icon: Icon(_nfcListening ? Icons.close : Icons.nfc),
            label: Text(_nfcListening ? 'Cancel – waiting for the wristband…' : 'Tap an NFC wristband'),
          )
        else
          const Text('This phone has no NFC, or NFC is turned off.', textAlign: TextAlign.center, style: TextStyle(color: MxColors.muted)),
        const SizedBox(height: 10),
        OutlinedButton.icon(onPressed: _busy ? null : _typeCode, icon: const Icon(Icons.keyboard), label: const Text('Type the code')),
        if (_nfcListening) ...[
          const SizedBox(height: 12),
          const Text('Hold the wristband against the back of the phone.', textAlign: TextAlign.center, style: TextStyle(color: MxColors.muted)),
        ],
      ]),
    );
  }
}

