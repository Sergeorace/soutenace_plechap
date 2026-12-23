import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'delivery_labels.dart';
import 'providers.dart';

final _missionProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, id) => ref.watch(deliveryRepositoryProvider).courierMission(id),
);

/// Détail d'une mission livreur : transitions, preuve de livraison (code +
/// position), déclaration d'incident (RF-LVR-06/07, RF-CNF-01/03).
class CourierMissionScreen extends ConsumerWidget {
  const CourierMissionScreen({super.key, required this.missionId});

  final String missionId;

  /// Prochaine transition autorisée côté livreur.
  static const _next = {
    'assignee': 'acceptee',
    'acceptee': 'en_route_retrait',
    'en_route_retrait': 'colis_recupere',
    'colis_recupere': 'en_cours_livraison',
    'en_cours_livraison': 'arrive_destination',
    'arrive_destination': 'livree',
    'echec_livraison': 'en_attente_livreur',
  };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final mission = ref.watch(_missionProvider(missionId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.missions)),
      body: mission.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (m) {
          final statut = m['statut'] as String? ?? '';
          final adresse = m['adresse'] as Map<String, dynamic>?;
          final destinataire = m['destinataire'] as Map<String, dynamic>?;
          final retrait = m['retrait'] as Map<String, dynamic>?;
          final suivant = _next[statut];
          final peutLivrer = ['en_cours_livraison', 'arrive_destination'].contains(statut);
          final peutRetourner = ['echec_livraison', 'en_litige'].contains(statut);

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.deliveryNumber(m['numero_suivi'] as String? ?? ''),
                          style: Theme.of(context).textTheme.titleMedium),
                      Text(deliveryStatutLabelOf(l10n, statut)),
                      const Divider(height: 24),
                      _row(l10n.pickup, '${retrait?['nom'] ?? ''} — ${retrait?['adresse'] ?? ''}'),
                      _row(l10n.destination, '${adresse?['quartier'] ?? ''} ${adresse?['repere'] ?? ''}'),
                      _row(l10n.clientName, destinataire?['nom'] as String? ?? ''),
                      _row(l10n.clientPhone, destinataire?['telephone'] as String? ?? ''),
                      _row(l10n.total, Format.money((m['total_commande'] as num?) ?? 0)),
                      if ((m['montant_encaisse'] as num?) != null)
                        _row(l10n.cashBalance, Format.money(m['montant_encaisse'] as num)),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              if (suivant != null)
                FilledButton.icon(
                  icon: const Icon(Icons.arrow_forward),
                  label: Text(_labelSuivant(l10n, suivant)),
                  onPressed: () => _transition(context, ref, suivant),
                ),
              if (peutLivrer) ...[
                const SizedBox(height: 8),
                FilledButton.icon(
                  style: FilledButton.styleFrom(backgroundColor: PlechapColors.success),
                  icon: const Icon(Icons.done_all),
                  label: Text(l10n.deliver),
                  onPressed: () => _deliver(context, ref),
                ),
              ],
              const SizedBox(height: 8),
              OutlinedButton.icon(
                icon: const Icon(Icons.report_problem_outlined, color: PlechapColors.danger),
                label: Text(l10n.reportIncident),
                onPressed: () => _incident(context, ref),
              ),
              if (peutRetourner) ...[
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  icon: const Icon(Icons.keyboard_return, color: PlechapColors.orange),
                  label: Text(l10n.deliveryReturn),
                  onPressed: () => _retourner(context, ref),
                ),
              ],
            ],
          );
        },
      ),
    );
  }

  String _labelSuivant(AppLocalizations l10n, String statut) => switch (statut) {
        'acceptee' => l10n.accept,
        'livree' => l10n.deliver,
        _ => deliveryStatutLabelOf(l10n, statut),
      };

  Widget _row(String label, String value) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 3),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(width: 110, child: Text(label, style: const TextStyle(color: PlechapColors.muted))),
            Expanded(child: Text(value)),
          ],
        ),
      );

  Future<void> _transition(BuildContext context, WidgetRef ref, String statut) async {
    try {
      await ref.read(deliveryRepositoryProvider).missionStatus(missionId, statut);
      ref.invalidate(_missionProvider(missionId));
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _deliver(BuildContext context, WidgetRef ref) async {
    final l10n = AppLocalizations.of(context);
    final codeCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.confirmDelivery),
        content: TextField(
          controller: codeCtrl,
          keyboardType: TextInputType.number,
          maxLength: 4,
          decoration: InputDecoration(labelText: l10n.deliveryCode, counterText: ''),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.confirm)),
        ],
      ),
    );
    if (ok != true) return;

    try {
      await ref.read(deliveryRepositoryProvider).deliver(
            missionId,
            code: codeCtrl.text.trim().isEmpty ? null : codeCtrl.text.trim(),
          );
      ref.invalidate(_missionProvider(missionId));
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.codeDelivered)));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  /// Motifs d'incident normalisés (RF-INC-01), codes alignés sur l'API.
  static const _motifs = [
    'client_indisponible',
    'adresse_incorrecte',
    'colis_endommage',
    'refus_colis',
    'retardataire',
    'objet_introuvable',
    'autre',
  ];

  String _motifLabel(AppLocalizations l10n, String code) => switch (code) {
        'client_indisponible' => l10n.incidentMotifClientIndisponible,
        'adresse_incorrecte' => l10n.incidentMotifAdresseIncorrecte,
        'colis_endommage' => l10n.incidentMotifColisEndommage,
        'refus_colis' => l10n.incidentMotifRefusColis,
        'retardataire' => l10n.incidentMotifRetardataire,
        'objet_introuvable' => l10n.incidentMotifObjetIntrouvable,
        _ => l10n.incidentMotifAutre,
      };

  Future<void> _incident(BuildContext context, WidgetRef ref) async {
    final l10n = AppLocalizations.of(context);
    final descCtrl = TextEditingController();
    String motif = 'client_indisponible';
    var bloquant = false;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setState) => AlertDialog(
          title: Text(l10n.reportIncident),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: motif,
                decoration: InputDecoration(labelText: l10n.incidentMotif),
                items: [
                  for (final m in _motifs)
                    DropdownMenuItem(value: m, child: Text(_motifLabel(l10n, m))),
                ],
                onChanged: (v) => setState(() => motif = v ?? motif),
              ),
              TextField(controller: descCtrl, maxLines: 2, decoration: InputDecoration(labelText: l10n.incidentDescription)),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(l10n.incidentBlocking),
                value: bloquant,
                onChanged: (v) => setState(() => bloquant = v),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.confirm)),
          ],
        ),
      ),
    );
    if (ok != true) return;

    try {
      await ref.read(deliveryRepositoryProvider).missionIncident(
            missionId,
            motif: motif,
            description: descCtrl.text.trim().isEmpty ? null : descCtrl.text.trim(),
            bloquant: bloquant,
          );
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('OK')));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  /// Retour au commerçant après échec/litige (RF-INC-04) : restaure le stock.
  Future<void> _retourner(BuildContext context, WidgetRef ref) async {
    final l10n = AppLocalizations.of(context);
    final motifCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.deliveryReturn),
        content: TextField(
          controller: motifCtrl,
          maxLines: 2,
          decoration: InputDecoration(labelText: l10n.incidentDescription, border: const OutlineInputBorder()),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.confirm)),
        ],
      ),
    );
    if (ok != true) return;

    try {
      await ref.read(deliveryRepositoryProvider).returnDelivery(
            missionId,
            commentaire: motifCtrl.text.trim().isEmpty ? null : motifCtrl.text.trim(),
          );
      ref.invalidate(_missionProvider(missionId));
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.deliveryReturned)));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
