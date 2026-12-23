import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../shared/app_bottom_nav.dart';
import '../../shared/app_header.dart';
import '../payment/providers.dart';
import 'courier_mission_screen.dart';
import 'delivery_labels.dart';
import 'providers.dart';

final _courierProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(deliveryRepositoryProvider).courierMissions(),
);

final _profileProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(deliveryRepositoryProvider).courierProfile(),
);

/// Accueil de l'application livreur (RF-LVR-01/02/03) : offres de course,
/// missions actives, disponibilité, solde de caisse.
class CourierHomeScreen extends ConsumerWidget {
  const CourierHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final profile = ref.watch(_profileProvider);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      body: Column(
        children: [
          AppHeader(
            trailing: [
              // RF-LVR-11 : bouton SOS d'alerte.
              IconButton(
                icon: const Icon(Icons.sos, color: PlechapColors.danger),
                tooltip: l10n.sos,
                onPressed: () async {
                  try {
                    await ref.read(deliveryRepositoryProvider).sos();
                    if (context.mounted) {
                      ScaffoldMessenger.of(context)
                          .showSnackBar(SnackBar(content: Text(l10n.sos)));
                    }
                  } catch (_) {
                    /* silencieux */
                  }
                },
              ),
            ],
          ),
          Expanded(
            child: profile.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(child: Text(l10n.errorGeneric)),
              data: (p) {
                if (p['inscrit'] != true) {
                  return _RegisterForm(
                    onDone: () {
                      ref.invalidate(_profileProvider);
                      ref.invalidate(_courierProvider);
                    },
                  );
                }
                final livreur = p['livreur'] as Map<String, dynamic>?;
                if ((livreur?['statut_validation'] as String?) != 'valide') {
                  return Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Text(l10n.courierPending),
                    ),
                  );
                }
                return _OnboardingGate(child: _missions(context, ref, l10n));
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _missions(BuildContext context, WidgetRef ref, AppLocalizations l10n) {
    final data = ref.watch(_courierProvider);
    return data.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(e.toString()),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: () => ref.invalidate(_courierProvider),
              child: Text(l10n.retry),
            ),
          ],
        ),
      ),
      data: (d) => RefreshIndicator(
        onRefresh: () async => ref.invalidate(_courierProvider),
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            _DisponibiliteBar(
              disponibilite: d['disponibilite'] as String? ?? 'indisponible',
            ),
            const SizedBox(height: 12),
            _CaisseCard(
              solde: (d['solde_caisse'] as num?) ?? 0,
              plafond: (d['plafond_caisse'] as num?) ?? 0,
            ),
            const SizedBox(height: 16),
            Text(l10n.offers, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            for (final o in (d['offres'] as List? ?? const []))
              _OffreCard(offre: Map<String, dynamic>.from(o as Map)),
            if ((d['offres'] as List? ?? const []).isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Text(l10n.noMissions),
              ),
            const SizedBox(height: 16),
            Text(l10n.missions, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            for (final m in (d['missions'] as List? ?? const []))
              _MissionCard(mission: Map<String, dynamic>.from(m as Map)),
            if ((d['missions'] as List? ?? const []).isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Text(l10n.noMissions),
              ),
          ],
        ),
      ),
    );
  }
}

/// Formulaire d'inscription livreur (véhicule + plaque) — RF-LVR-01.
class _RegisterForm extends ConsumerStatefulWidget {
  const _RegisterForm({required this.onDone});

  final VoidCallback onDone;

  @override
  ConsumerState<_RegisterForm> createState() => _RegisterFormState();
}

class _RegisterFormState extends ConsumerState<_RegisterForm> {
  final _vehicule = TextEditingController();
  final _plaque = TextEditingController();
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              l10n.courierRegister,
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _vehicule,
              decoration: InputDecoration(labelText: l10n.vehicle),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _plaque,
              decoration: InputDecoration(labelText: l10n.plate),
            ),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: _busy ? null : _submit,
              child: _busy
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(l10n.confirm),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _submit() async {
    if (_vehicule.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await ref
          .read(deliveryRepositoryProvider)
          .courierRegister(
            _vehicule.text.trim(),
            plaque: _plaque.text.trim().isEmpty ? null : _plaque.text.trim(),
          );
      widget.onDone();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }
}

class _DisponibiliteBar extends ConsumerWidget {
  const _DisponibiliteBar({required this.disponibilite});

  final String disponibilite;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final actif = disponibilite == 'disponible';
    final label = switch (disponibilite) {
      'disponible' => l10n.available,
      'pause' => l10n.onBreak,
      'en_mission' => l10n.missions,
      _ => l10n.unavailable,
    };

    return Card(
      child: SwitchListTile(
        secondary: Icon(
          actif ? Icons.check_circle : Icons.pause_circle,
          color: actif ? PlechapColors.success : PlechapColors.muted,
        ),
        title: Text('${l10n.availability} : $label'),
        value: actif,
        onChanged: (v) async {
          // RF-MOB-06 : justification + demande de la permission position
          // avant d'activer la disponibilité.
          if (v) {
            final statut = await Permission.locationWhenInUse.request();
            if (!statut.isGranted) {
              if (context.mounted) {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (ctx) => AlertDialog(
                    title: Text(l10n.permissionLocationTitle),
                    content: Text(l10n.permissionLocationBody),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.pop(ctx, false),
                        child: Text(l10n.cancel),
                      ),
                      FilledButton(
                        onPressed: () {
                          Navigator.pop(ctx, true);
                          openAppSettings();
                        },
                        child: Text(l10n.permissionOpenSettings),
                      ),
                    ],
                  ),
                );
                if (ok != true) return;
              }
            }
          }
          try {
            await ref
                .read(deliveryRepositoryProvider)
                .setAvailability(v ? 'disponible' : 'indisponible');
            ref.invalidate(_courierProvider);
          } catch (_) {
            /* silencieux */
          }
        },
      ),
    );
  }
}

class _CaisseCard extends ConsumerWidget {
  const _CaisseCard({required this.solde, required this.plafond});

  final num solde;
  final num plafond;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final ratio = plafond > 0 ? (solde / plafond).clamp(0.0, 1.0) : null;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.payments_outlined),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    l10n.cashBalance,
                    style: Theme.of(context).textTheme.titleSmall,
                  ),
                ),
                Text(
                  Format.money(solde),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                IconButton(
                  icon: const Icon(Icons.send_outlined),
                  tooltip: l10n.cashReverse,
                  onPressed: solde <= 0
                      ? null
                      : () => _reverse(context, ref, l10n),
                ),
              ],
            ),
            if (ratio != null) ...[
              const SizedBox(height: 8),
              ClipRRect(
                borderRadius: BorderRadius.circular(4),
                child: LinearProgressIndicator(
                  value: ratio,
                  minHeight: 8,
                  backgroundColor: PlechapColors.muted.withValues(alpha: 0.25),
                  valueColor: const AlwaysStoppedAnimation(
                    PlechapColors.orange,
                  ),
                ),
              ),
              const SizedBox(height: 4),
              Text(
                l10n.cashReverseHint,
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _reverse(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    final controller = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.cashReverse),
        content: TextField(
          controller: controller,
          keyboardType: TextInputType.number,
          decoration: InputDecoration(
            labelText: l10n.cashReverseAmount,
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(l10n.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l10n.validate),
          ),
        ],
      ),
    );
    final montant = int.tryParse(controller.text.trim());
    if (ok != true || montant == null || montant <= 0) return;
    try {
      await ref.read(paymentRepositoryProvider).cashReverse(montant);
      ref.invalidate(_courierProvider);
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.cashReversed)));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}

class _OffreCard extends ConsumerStatefulWidget {
  const _OffreCard({required this.offre});

  final Map<String, dynamic> offre;

  @override
  ConsumerState<_OffreCard> createState() => _OffreCardState();
}

class _OffreCardState extends ConsumerState<_OffreCard> {
  Timer? _timer;

  Map<String, dynamic> get offre => widget.offre;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) setState(() {});
      if (_remaining() <= Duration.zero) {
        _timer?.cancel();
        ref.invalidate(_courierProvider);
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Duration _remaining() {
    final expire = DateTime.tryParse(offre['expire_le'] as String? ?? '');
    if (expire == null) return Duration.zero;
    return expire.difference(DateTime.now());
  }

  String _countdown() {
    final r = _remaining();
    if (r.isNegative) return '00:00';
    final m = r.inMinutes.remainder(60).toString().padLeft(2, '0');
    final s = r.inSeconds.remainder(60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final retrait = offre['retrait'] as Map<String, dynamic>?;
    final destination = offre['destination'] as Map<String, dynamic>?;
    final reste = _remaining();

    return Card(
      color: Theme.of(context).colorScheme.primaryContainer,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    l10n.missionGain(
                      Format.money((offre['gain'] as num?) ?? 0),
                    ),
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: reste.inSeconds <= 30
                        ? PlechapColors.danger
                        : PlechapColors.black,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    l10n.expiresIn(_countdown()),
                    style: const TextStyle(
                      color: PlechapColors.white,
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              '${l10n.pickup} : ${retrait?['nom'] ?? retrait?['adresse'] ?? ''}',
            ),
            Text('${l10n.destination} : ${destination?['quartier'] ?? ''}'),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: FilledButton(
                    onPressed: () => _repondre(context, accepter: true),
                    child: Text(l10n.accept),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _repondre(context, accepter: false),
                    child: Text(l10n.decline),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _repondre(BuildContext context, {required bool accepter}) async {
    try {
      final repo = ref.read(deliveryRepositoryProvider);
      if (accepter) {
        await repo.acceptOffer(offre['id'] as String);
      } else {
        await repo.declineOffer(offre['id'] as String);
      }
      ref.invalidate(_courierProvider);
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}

class _MissionCard extends StatelessWidget {
  const _MissionCard({required this.mission});

  final Map<String, dynamic> mission;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final adresse = mission['adresse'] as Map<String, dynamic>?;

    return Card(
      child: ListTile(
        leading: const Icon(Icons.delivery_dining),
        title: Text(
          l10n.deliveryNumber(mission['numero_suivi'] as String? ?? ''),
        ),
        subtitle: Text(
          [
            deliveryStatutLabelOf(l10n, mission['statut'] as String? ?? ''),
            if (adresse?['quartier'] != null) adresse!['quartier'] as String,
          ].join(' · '),
        ),
        trailing: const Icon(Icons.chevron_right),
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) =>
                CourierMissionScreen(missionId: mission['id'] as String),
          ),
        ),
      ),
    );
  }
}

/// Parcours d'accueil livreur (RF-LVR-12) : tutoriel + rappel des
/// autorisations nécessaires, affiché une seule fois.
class _OnboardingGate extends StatefulWidget {
  const _OnboardingGate({required this.child});

  final Widget child;

  @override
  State<_OnboardingGate> createState() => _OnboardingGateState();
}

class _OnboardingGateState extends State<_OnboardingGate> {
  static const _key = 'courier_onboarding_done';

  @override
  void initState() {
    super.initState();
    _maybeShow();
  }

  Future<void> _maybeShow() async {
    final prefs = await SharedPreferences.getInstance();
    if (prefs.getBool(_key) ?? false || !mounted) return;
    await prefs.setBool(_key, true);
    if (!mounted) return;
    final l10n = AppLocalizations.of(context);
    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.courierOnboardingTitle),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('• ${l10n.courierOnboardingStep1}'),
            Text('• ${l10n.courierOnboardingStep2}'),
            Text('• ${l10n.courierOnboardingStep3}'),
            const SizedBox(height: 12),
            Text(
              l10n.courierOnboardingPermissions,
              style: Theme.of(ctx).textTheme.bodySmall,
            ),
          ],
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text(l10n.courierOnboardingStart),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
