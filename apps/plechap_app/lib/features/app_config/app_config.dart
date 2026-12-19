import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../auth/providers.dart';

/// Configuration publique de l'app : versions, maintenance, flags (RF-MOB-04/13).
final appConfigProvider = FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final data = await ref.watch(apiClientProvider).get('/app-config');
  return Map<String, dynamic>.from(data as Map);
});

/// Comparaison de versions "a.b.c" → -1/0/1.
int compareVersions(String a, String b) {
  final pa = a.split('.').map((e) => int.tryParse(e) ?? 0).toList();
  final pb = b.split('.').map((e) => int.tryParse(e) ?? 0).toList();
  for (var i = 0; i < 3; i++) {
    final x = i < pa.length ? pa[i] : 0;
    final y = i < pb.length ? pb[i] : 0;
    if (x != y) return x.compareTo(y);
  }
  return 0;
}

/// Mode économie de données (RF-MOB-03), persisté localement.
final dataSaverProvider = NotifierProvider<DataSaverNotifier, bool>(DataSaverNotifier.new);

class DataSaverNotifier extends Notifier<bool> {
  @override
  bool build() {
    SharedPreferences.getInstance().then((p) {
      state = p.getBool('data_saver') ?? false;
    });
    return false;
  }

  Future<void> toggle(bool value) async {
    state = value;
    final p = await SharedPreferences.getInstance();
    await p.setBool('data_saver', value);
  }
}

/// Vérifie la version et la maintenance au démarrage (RF-MOB-04) :
/// force_update + version < min_version → dialogue bloquant.
class AppConfigGate extends ConsumerStatefulWidget {
  const AppConfigGate({super.key, required this.child});

  final Widget child;

  @override
  ConsumerState<AppConfigGate> createState() => _AppConfigGateState();
}

class _AppConfigGateState extends ConsumerState<AppConfigGate> {
  bool _checked = false;

  @override
  void initState() {
    super.initState();
    _check();
  }

  Future<void> _check() async {
    if (_checked) return;
    _checked = true;
    try {
      final config = await ref.read(appConfigProvider.future);
      if (!mounted) return;
      final info = await PackageInfo.fromPlatform();
      final min = config['min_version'] as String? ?? '0.0.0';
      final force = config['force_update'] == true;
      final maintenance = config['maintenance'] == true;

      if (mounted && maintenance) {
        _blockingDialog(AppLocalizations.of(context).maintenanceMode,
            config['maintenance_message'] as String? ?? '');
        return;
      }
      if (mounted && force && compareVersions(info.version, min) < 0) {
        _blockingDialog(AppLocalizations.of(context).appUpdateRequired,
            '${AppLocalizations.of(context).appUpdateMessage} $min');
      }
    } catch (_) {
      // Hors ligne ou API indisponible : on laisse passer.
    }
  }

  void _blockingDialog(String title, String message) {
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => AlertDialog(
        title: Text(title),
        content: Text(message),
        actions: [
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(AppLocalizations.of(ctx).confirm),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
