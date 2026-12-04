import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../session.dart';
import '../theme.dart';

/// Email + password, then a 6-digit code when the account uses two-factor.
/// Accounts that must still confirm their email or set up two-factor are sent to the website.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.session});

  final Session session;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();
  final _form = GlobalKey<FormState>();
  bool _busy = false;
  bool _needsCode = false;
  bool _showPassword = false;
  String? _error;
  String? _websitePath; // set when the user must finish something on the website

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
      _websitePath = null;
    });
    try {
      final result = await widget.session.api.login(
        email: _email.text.trim(),
        password: _password.text,
        deviceName: 'Medixa app',
        code: _needsCode ? _code.text.trim() : null,
      );
      await widget.session.loggedInAs(result.token, result.user);
    } on ApiException catch (e) {
      setState(() {
        switch (e.code) {
          case 'two_factor_required':
            if (_needsCode) {
              _error = 'That code is not right. Check your authenticator app and try again.';
            }
            _needsCode = true;
          case 'email_unverified':
            _error = 'Please confirm your email address first. We sent you a link when you signed up.';
            _websitePath = '/care/verify-email';
          case 'two_factor_setup_required':
            _error = 'Your access level needs two-factor authentication. Set it up on the website, then log in here.';
            _websitePath = '/care/settings/two-factor';
          default:
            _error = e.message;
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _editServer() async {
    final controller = TextEditingController(text: widget.session.server);
    final value = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Server'),
        content: TextField(
          controller: controller,
          keyboardType: TextInputType.url,
          autocorrect: false,
          decoration: const InputDecoration(hintText: 'https://your-medixa-site'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, controller.text), child: const Text('Save')),
        ],
      ),
    );
    if (value != null && value.trim().isNotEmpty) {
      await widget.session.setServer(value);
      setState(() {});
    }
  }

  /// Test builds only: fills the form with a demo account (seeded on the server, password "password").
  void _useDemo(int level) {
    setState(() {
      _email.text = 'level$level@yopmail.com';
      _password.text = 'password';
      _error = null;
      _websitePath = null;
    });
  }

  void _openWebsite(String path) {
    launchUrl(Uri.parse('${widget.session.server}$path'), mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _form,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Center(child: Image.asset('assets/brand/logo.png', height: 76, semanticLabel: 'Medixa')),
                  const SizedBox(height: 8),
                  const Text('Medixa', textAlign: TextAlign.center, style: TextStyle(fontSize: 30, fontWeight: FontWeight.w800, color: MxColors.navy)),
                  const Text('Trusted information. Healthier lives.', textAlign: TextAlign.center, style: TextStyle(color: MxColors.muted)),
                  const SizedBox(height: 32),
                  if (!_needsCode) ...[
                    TextFormField(
                      controller: _email,
                      keyboardType: TextInputType.emailAddress,
                      autofillHints: const [AutofillHints.username],
                      autocorrect: false,
                      decoration: const InputDecoration(labelText: 'Email'),
                      validator: (v) => (v == null || !v.contains('@')) ? 'Enter your email address' : null,
                    ),
                    const SizedBox(height: 14),
                    TextFormField(
                      controller: _password,
                      obscureText: !_showPassword,
                      autofillHints: const [AutofillHints.password],
                      decoration: InputDecoration(
                        labelText: 'Password',
                        suffixIcon: IconButton(
                          tooltip: _showPassword ? 'Hide password' : 'Show password',
                          icon: Icon(_showPassword ? Icons.visibility_off : Icons.visibility),
                          onPressed: () => setState(() => _showPassword = !_showPassword),
                        ),
                      ),
                      validator: (v) => (v == null || v.isEmpty) ? 'Enter your password' : null,
                      onFieldSubmitted: (_) => _submit(),
                    ),
                  ] else ...[
                    const Text('Two-factor check', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: MxColors.navy)),
                    const SizedBox(height: 4),
                    const Text('Enter the 6-digit code from your authenticator app, or one of your recovery codes.', style: TextStyle(color: MxColors.muted)),
                    const SizedBox(height: 14),
                    TextFormField(
                      controller: _code,
                      autofocus: true,
                      keyboardType: TextInputType.visiblePassword,
                      autofillHints: const [AutofillHints.oneTimeCode],
                      decoration: const InputDecoration(labelText: 'Code'),
                      validator: (v) => (v == null || v.trim().length < 6) ? 'Enter the code' : null,
                      onFieldSubmitted: (_) => _submit(),
                    ),
                  ],
                  if (_error != null) ...[
                    const SizedBox(height: 14),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(color: const Color(0xFFFDECEC), borderRadius: BorderRadius.circular(12)),
                      child: Text(_error!, style: const TextStyle(color: Color(0xFF8B1E1E))),
                    ),
                  ],
                  if (_websitePath != null) ...[
                    const SizedBox(height: 8),
                    OutlinedButton.icon(
                      onPressed: () => _openWebsite(_websitePath!),
                      icon: const Icon(Icons.open_in_new),
                      label: const Text('Open the website'),
                    ),
                  ],
                  const SizedBox(height: 20),
                  FilledButton(
                    onPressed: _busy ? null : _submit,
                    child: _busy
                        ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                        : Text(_needsCode ? 'Verify' : 'Log in'),
                  ),
                  if (_needsCode)
                    TextButton(
                      onPressed: () => setState(() {
                        _needsCode = false;
                        _code.clear();
                        _error = null;
                      }),
                      child: const Text('Back'),
                    )
                  else
                    TextButton(onPressed: () => _openWebsite('/care/forgot-password'), child: const Text('Forgot password?')),
                  if (AppConfig.demoLogins && !_needsCode) ...[
                    const SizedBox(height: 20),
                    _DemoLogins(onPick: _useDemo),
                  ],
                  const SizedBox(height: 24),
                  TextButton.icon(
                    onPressed: _editServer,
                    icon: const Icon(Icons.dns_outlined, size: 18),
                    label: Text('Server: ${Uri.tryParse(widget.session.server)?.host ?? widget.session.server}',
                        overflow: TextOverflow.ellipsis, style: const TextStyle(color: MxColors.muted)),
                  ),
                ]),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// One-tap demo accounts for testing (Level 1-4). Hidden unless built with MEDIXA_DEMO_LOGINS=true.
class _DemoLogins extends StatelessWidget {
  const _DemoLogins({required this.onPick});

  final ValueChanged<int> onPick;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: MxColors.line),
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const Text('Demo logins', style: TextStyle(fontWeight: FontWeight.w700, color: MxColors.navy)),
        const SizedBox(height: 2),
        const Text('Tap a level to fill in its account, then Log in. Levels 3 and 4 need two-factor set up on the website.',
            style: TextStyle(color: MxColors.muted, fontSize: 12)),
        const SizedBox(height: 10),
        Row(children: [
          for (var level = 1; level <= 4; level++) ...[
            if (level > 1) const SizedBox(width: 8),
            Expanded(
              child: OutlinedButton(
                style: OutlinedButton.styleFrom(minimumSize: const Size(0, 42), padding: EdgeInsets.zero),
                onPressed: () => onPick(level),
                child: Text('Level $level', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
              ),
            ),
          ],
        ]),
      ]),
    );
  }
}
