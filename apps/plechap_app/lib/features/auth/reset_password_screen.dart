import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'providers.dart';

/// Réinitialisation du mot de passe : e-mail → code reçu → nouveau mot de passe.
class ResetPasswordScreen extends ConsumerStatefulWidget {
  const ResetPasswordScreen({super.key});

  @override
  ConsumerState<ResetPasswordScreen> createState() => _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends ConsumerState<ResetPasswordScreen> {
  final _email = TextEditingController();
  final _code = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();

  bool _step2 = false;
  bool _busy = false;
  String? _error;
  String? _info;

  @override
  void dispose() {
    _email.dispose();
    _code.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _forgot() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(apiClientProvider).post('/auth/password/forgot', data: {
        'email': _email.text.trim(),
      });
      if (mounted) {
        setState(() {
          _step2 = true;
          _info = AppLocalizations.of(context).resetCodeSent;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _reset() async {
    final l10n = AppLocalizations.of(context);
    if (_password.text != _confirm.text) {
      setState(() => _error = l10n.passwordMismatch);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(apiClientProvider).post('/auth/password/reset', data: {
        'email': _email.text.trim(),
        'code': _code.text.trim(),
        'password': _password.text,
        'password_confirmation': _confirm.text,
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.resetDone)));
        context.go('/login');
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.resetTitle)),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          if (!_step2) ...[
            Text(l10n.resetStep1Hint),
            const SizedBox(height: 16),
            TextField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              decoration: InputDecoration(labelText: l10n.emailLabel, hintText: l10n.emailHint),
            ),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _busy || _email.text.trim().isEmpty ? null : _forgot,
              child: _busy ? const CircularProgressIndicator() : Text(l10n.verify),
            ),
          ] else ...[
            TextField(
              controller: _code,
              decoration: InputDecoration(labelText: l10n.resetCodeLabel),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _password,
              obscureText: true,
              decoration: InputDecoration(labelText: l10n.resetNewPasswordLabel),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _confirm,
              obscureText: true,
              decoration: InputDecoration(labelText: l10n.confirmPassword),
            ),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _busy ? null : _reset,
              child: _busy ? const CircularProgressIndicator() : Text(l10n.resetSubmit),
            ),
          ],
          if (_info != null)
            Padding(
              padding: const EdgeInsets.only(top: 16),
              child: Text(_info!, style: const TextStyle(color: PlechapColors.success)),
            ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(top: 16),
              child: Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ),
          TextButton(
            onPressed: () => context.go('/login'),
            child: Text(l10n.backToLogin),
          ),
        ],
      ),
    );
  }
}
