import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_header.dart';
import 'delivery_labels.dart';
import 'providers.dart';

/// Écran de suivi public d'une livraison (RF-SUI-01/02/05) : polling 15 s
/// sur `/tracking/{numero}` ; le temps réel WebSocket (Reverb) viendra
/// s'y greffer sans changer l'écran.
class DeliveryTrackingScreen extends ConsumerStatefulWidget {
  const DeliveryTrackingScreen({super.key, required this.numero});

  final String numero;

  @override
  ConsumerState<DeliveryTrackingScreen> createState() =>
      _DeliveryTrackingScreenState();
}

class _DeliveryTrackingScreenState
    extends ConsumerState<DeliveryTrackingScreen> {
  Timer? _timer;
  Map<String, dynamic>? _data;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _refresh();
    _timer = Timer.periodic(const Duration(seconds: 15), (_) => _refresh());
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _refresh() async {
    try {
      final data = await ref
          .read(deliveryRepositoryProvider)
          .tracking(widget.numero);
      if (mounted) {
        setState(() {
          _data = data;
          _error = null;
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted && _data == null) {
        setState(() {
          _error = 'err';
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final d = _data;

    return Scaffold(
      body: Column(
        children: [
          AppHeader(
            trailing: [
              // RF-SUI-07 : identité du livreur (connecté uniquement).
              if (d?['livraison_id'] != null)
                IconButton(
                  icon: const Icon(
                    Icons.badge_outlined,
                    color: PlechapColors.white,
                  ),
                  tooltip: l10n.courierIdentity,
                  onPressed: () => _showCourier(d!['livraison_id'] as String),
                ),
            ],
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                ? Center(child: Text(l10n.errorGeneric))
                : RefreshIndicator(
                    onRefresh: _refresh,
                    child: ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  l10n.deliveryNumber(
                                    d!['numero_suivi'] as String? ?? '',
                                  ),
                                  style: Theme.of(context)
                                      .textTheme
                                      .titleMedium,
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  deliveryStatutLabelOf(
                                    l10n,
                                    d['statut'] as String? ?? '',
                                  ),
                                  style: TextStyle(
                                    color: Theme.of(context)
                                        .colorScheme
                                        .primary,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 12),
                                if (d['eta'] is Map) ...[
                                  _info(
                                    l10n.etaMinutes(
                                      (d['eta']['eta_minutes'] as num?)
                                              ?.toInt() ??
                                          0,
                                    ),
                                  ),
                                  _info(
                                    '${((d['eta']['distance_metres'] as num?) ?? 0) / 1000} km',
                                  ),
                                ],
                                if (d['position'] is Map)
                                  _info(
                                    '${(d['position']['latitude'] as num?)?.toStringAsFixed(4)}, '
                                    '${(d['position']['longitude'] as num?)?.toStringAsFixed(4)}',
                                  ),
                                if ((d['livreur'] as Map?)?['nom'] != null)
                                  _info(
                                    '${l10n.pickup} · ${(d['livreur'] as Map)['nom']}',
                                  ),
                                if ((d['destination_quartier'] as String?)
                                        ?.isNotEmpty ??
                                    false)
                                  _info(
                                    '${l10n.destination} · ${d['destination_quartier']}',
                                  ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          l10n.historyTitle,
                          style: Theme.of(context).textTheme.titleSmall,
                        ),
                        const SizedBox(height: 8),
                        for (final h in (d['historique'] as List? ?? const []))
                          ListTile(
                            dense: true,
                            leading: const Icon(Icons.circle, size: 10),
                            title: Text(
                              deliveryStatutLabelOf(
                                l10n,
                                (h as Map)['statut'] as String? ?? '',
                              ),
                            ),
                            subtitle: Text(
                              Format.date(
                                DateTime.tryParse(h['date'] as String? ?? '') ??
                                    DateTime.now(),
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Future<void> _showCourier(String livraisonId) async {
    try {
      final data = await ref
          .read(deliveryRepositoryProvider)
          .courierIdentity(livraisonId);
      final livreur = data['livreur'] as Map<String, dynamic>?;
      if (!mounted || livreur == null) {
        return;
      }
      await showModalBottomSheet<void>(
        context: context,
        builder: (ctx) => SafeArea(
          child: ListTile(
            leading: const Icon(Icons.two_wheeler),
            title: Text(livreur['prenom'] as String? ?? ''),
            subtitle: Text(
              '${livreur['vehicule'] ?? ''} · ${livreur['fiabilite'] ?? ''}',
            ),
          ),
        ),
      );
    } catch (_) {
      /* non connecté ou pas d'accès */
    }
  }

  Widget _info(String text) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 2),
    child: Row(
      children: [
        const Icon(Icons.place_outlined, size: 16),
        const SizedBox(width: 6),
        Text(text),
      ],
    ),
  );
}
