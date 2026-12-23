import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../auth/auth_controller.dart';
import 'cart_controller.dart';
import 'order_repository.dart';

/// Tunnel de commande en 4 étapes (RF-CMD-03) : adresse → paiement →
/// récapitulatif + devis → confirmation. Fonctionne invité ou compte.
class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key});

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  int _step = 0;
  bool _busy = false;
  String? _error;

  // Étape 1 — adresse
  List<Map<String, dynamic>> _adresses = const [];
  List<Map<String, dynamic>> _zones = const [];
  String? _adresseId;
  final _quartierCtrl = TextEditingController();
  final _repereCtrl = TextEditingController();
  final _precisionsCtrl = TextEditingController();
  String? _zoneId;
  bool _useNewAddress = false;

  // Étape 2 — paiement
  String _modePaiement = 'a_la_livraison';
  String _urgence = 'standard';
  final _creneauCtrl = TextEditingController();

  // Étape 3 — devis
  List<dynamic> _devis = const [];

  // Étape 4 — résultat
  List<Map<String, dynamic>> _commandes = const [];

  OrderRepository get _repo => ref.read(orderRepositoryProvider);
  bool get _isAuth => ref.read(authControllerProvider).isAuthenticated;

  @override
  void initState() {
    super.initState();
    _chargerAdresses();
  }

  Future<void> _chargerAdresses() async {
    try {
      _zones = await _repo.zones();
      if (_isAuth) {
        _adresses = await _repo.addresses();
        final principale = _adresses.where((a) => a['principale'] == true).toList();
        _adresseId = (principale.isNotEmpty ? principale.first : (_adresses.isNotEmpty ? _adresses.first : null))?['id']
            as String?;
      }
      if (mounted) setState(() {});
    } catch (_) {/* zones facultatives */}
  }

  Map<String, dynamic>? get _adressePayload {
    if (_isAuth && !_useNewAddress && _adresseId != null) return {'adresse_id': _adresseId};
    // Nouvelle adresse : la zone est obligatoire (résolution tarifaire).
    if (_zoneId == null) return null;
    return {
      'adresse': {
        'zone_id': _zoneId,
        'quartier': _quartierCtrl.text.trim().isEmpty ? null : _quartierCtrl.text.trim(),
        'repere': _repereCtrl.text.trim().isEmpty ? null : _repereCtrl.text.trim(),
        'precisions': _precisionsCtrl.text.trim().isEmpty ? null : _precisionsCtrl.text.trim(),
      },
    };
  }

  Future<void> _chargerDevis() async {
    final payload = _adressePayload;
    if (payload == null) return;
    setState(() => _busy = true);
    try {
      _devis = await _repo.quote(
        adresseId: payload['adresse_id'] as String?,
        adresse: payload['adresse'] as Map<String, dynamic>?,
        urgence: _urgence,
      );
    } catch (_) {/* devis indicatif */}
    if (mounted) setState(() => _busy = false);
  }

  Future<void> _confirmer() async {
    final payload = _adressePayload;
    if (payload == null) {
      setState(() => _error = 'Adresse requise.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final commandes = await _repo.createOrder(
        adresseId: payload['adresse_id'] as String?,
        adresse: payload['adresse'] as Map<String, dynamic>?,
        modePaiement: _modePaiement,
        creneau: _creneauCtrl.text.trim().isEmpty ? null : _creneauCtrl.text.trim(),
        urgence: _urgence,
        cleIdempotence: 'cmd-${DateTime.now().millisecondsSinceEpoch}',
      );
      await ref.read(cartControllerProvider.notifier).refresh();
      if (mounted) {
        setState(() {
          _commandes = commandes;
          _step = 3;
          _busy = false;
        });
      }
    } on Failure catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _busy = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final cart = ref.watch(cartControllerProvider).value;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.checkout)),
      body: Stepper(
        currentStep: _step,
        onStepContinue: _onContinue,
        onStepCancel: _step > 0 ? () => setState(() => _step--) : null,
        controlsBuilder: (context, details) => Padding(
          padding: const EdgeInsets.only(top: 16),
          child: Row(
            children: [
              FilledButton(
                onPressed: _busy ? null : details.onStepContinue,
                child: Text(_step == 2 ? l10n.confirmOrder : l10n.checkout),
              ),
              const SizedBox(width: 12),
              if (_step > 0)
                TextButton(onPressed: details.onStepCancel, child: Text(l10n.cancel)),
            ],
          ),
        ),
        steps: [
          Step(
            title: Text(l10n.address),
            isActive: _step >= 0,
            state: _step > 0 ? StepState.complete : StepState.indexed,
            content: _etapeAdresse(l10n),
          ),
          Step(
            title: Text(l10n.paymentMethod),
            isActive: _step >= 1,
            state: _step > 1 ? StepState.complete : StepState.indexed,
            content: _etapePaiement(l10n),
          ),
          Step(
            title: Text(l10n.total),
            isActive: _step >= 2,
            state: _step > 2 ? StepState.complete : StepState.indexed,
            content: _etapeRecap(l10n, cart),
          ),
          Step(
            title: Text(l10n.orderConfirmed),
            isActive: _step >= 3,
            state: StepState.complete,
            content: _etapeConfirmation(l10n),
          ),
        ],
      ),
    );
  }

  void _onContinue() {
    if (_step == 0 && _adressePayload == null) {
      setState(() => _error = 'Adresse requise.');
      return;
    }
    if (_step == 1) {
      _chargerDevis();
    }
    if (_step == 2) {
      _confirmer();
      return;
    }
    if (_step < 3) setState(() => _step++);
  }

  // ---------- Étapes ----------

  Widget _etapeAdresse(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_error != null) _errorBanner(),
        if (_isAuth && _adresses.isNotEmpty) ...[
          for (final a in _adresses)
            _AdresseChoice(
              selected: !_useNewAddress && _adresseId == a['id'],
              title: a['libelle'] as String? ?? a['quartier'] as String? ?? l10n.address,
              subtitle: '${a['quartier'] ?? ''} ${a['ville'] ?? ''}'.trim(),
              onTap: () => setState(() {
                _useNewAddress = false;
                _adresseId = a['id'] as String?;
              }),
            ),
          _AdresseChoice(
            selected: _useNewAddress,
            title: l10n.newAddress,
            onTap: () => setState(() => _useNewAddress = true),
          ),
          if (_useNewAddress) _formulaireAdresse(l10n),
          // RF-ADR-03 : importer une adresse depuis un lien de position.
          ListTile(
            dense: true,
            leading: const Icon(Icons.link),
            title: Text(l10n.addressFromShare),
            onTap: () => _importerDepuisPartage(l10n),
          ),
        ] else ...[
          _formulaireAdresse(l10n),
        ],
      ],
    );
  }

  /// RF-ADR-03 : colle un lien Google Maps / « lat,lon » → nouvelle adresse.
  Future<void> _importerDepuisPartage(AppLocalizations l10n) async {
    final ctrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.addressFromShare),
        content: TextField(
          controller: ctrl,
          decoration: InputDecoration(hintText: l10n.addressShareHint),
          maxLines: 2,
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.import)),
        ],
      ),
    );
    if (ok != true || ctrl.text.trim().isEmpty) {
      return;
    }
    try {
      final res = await _repo.addressFromShare(ctrl.text.trim(), libelle: l10n.addressFromShare);
      await _chargerAdresses();
      if (mounted) {
        setState(() {
          _useNewAddress = false;
          _adresseId = (res['adresse'] as Map?)?['id'] as String?;
        });
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.errorGeneric)));
      }
    }
  }

  Widget _formulaireAdresse(AppLocalizations l10n) {
    return Column(
      children: [
        if (_zones.isNotEmpty)
          DropdownButtonFormField<String>(
            initialValue: _zoneId,
            decoration: InputDecoration(labelText: l10n.zone),
            items: [for (final z in _zones) DropdownMenuItem(value: z['id'] as String, child: Text(z['nom'] as String? ?? ''))],
            onChanged: (v) => setState(() => _zoneId = v),
          ),
        TextField(controller: _quartierCtrl, decoration: InputDecoration(labelText: l10n.neighborhood)),
        TextField(controller: _repereCtrl, decoration: InputDecoration(labelText: l10n.landmark)),
        TextField(controller: _precisionsCtrl, decoration: InputDecoration(labelText: l10n.addressDetails)),
      ],
    );
  }

  Widget _etapePaiement(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        DropdownButtonFormField<String>(
          initialValue: _modePaiement,
          decoration: InputDecoration(labelText: l10n.paymentMethod),
          items: [
            DropdownMenuItem(value: 'a_la_livraison', child: Text(l10n.payOnDelivery)),
            DropdownMenuItem(value: 'especes', child: Text(l10n.payCash)),
            DropdownMenuItem(value: 'mobile_money', child: Text(l10n.mobileMoney)),
            DropdownMenuItem(value: 'mixte', child: Text(l10n.paymentMixed)),
          ],
          onChanged: (v) => setState(() => _modePaiement = v ?? 'a_la_livraison'),
        ),
        const SizedBox(height: 12),
        DropdownButtonFormField<String>(
          initialValue: _urgence,
          decoration: InputDecoration(labelText: l10n.urgency),
          items: [
            DropdownMenuItem(value: 'standard', child: Text(l10n.standard)),
            DropdownMenuItem(value: 'urgent', child: Text(l10n.urgent)),
          ],
          onChanged: (v) => setState(() {
            _urgence = v ?? 'standard';
            _devis = const [];
          }),
        ),
        const SizedBox(height: 12),
        TextField(
          controller: _creneauCtrl,
          decoration: InputDecoration(
            labelText: l10n.deliverySlot,
            hintText: 'Ex : Demain 14h-17h',
          ),
        ),
      ],
    );
  }

  Widget _etapeRecap(AppLocalizations l10n, CartState? cart) {
    final lignes = cart?.lignes ?? const [];
    num totalLivraison = 0;
    for (final d in _devis) {
      totalLivraison += (d as Map)['frais_livraison'] as num? ?? 0;
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_error != null) _errorBanner(),
        for (final l in lignes)
          ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            title: Text((l as Map)['article']?['titre'] as String? ?? ''),
            subtitle: Text('${l['quantite']} × ${Format.money((l['prix_unitaire'] as num?) ?? 0)}'),
            trailing: Text(Format.money((l['total'] as num?) ?? 0)),
          ),
        const Divider(),
        _row(l10n.subtotal, Format.money(cart?.total ?? 0)),
        _row(l10n.deliveryFee, totalLivraison > 0 ? Format.money(totalLivraison) : l10n.freeDelivery),
        _row(l10n.total, Format.money((cart?.total ?? 0) + totalLivraison), bold: true),
        if (_devis.isEmpty && !_busy)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text('Le montant exact sera confirmé par le commerçant.',
                style: Theme.of(context).textTheme.bodySmall),
          ),
        if (_busy) const Padding(padding: EdgeInsets.all(8), child: LinearProgressIndicator()),
      ],
    );
  }

  Widget _etapeConfirmation(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Icon(Icons.check_circle, color: PlechapColors.success, size: 48),
        const SizedBox(height: 8),
        Text(l10n.orderConfirmed, style: Theme.of(context).textTheme.titleLarge),
        Text(l10n.orderConfirmedHint),
        const SizedBox(height: 12),
        for (final c in _commandes)
          Card(
            child: ListTile(
              title: Text(l10n.orderNumber(c['numero'] as String? ?? '')),
              subtitle: Text('${c['boutique']?['nom'] ?? ''} — ${Format.money((c['total'] as num?) ?? 0)}'),
              trailing: IconButton(
                icon: const Icon(Icons.share),
                tooltip: l10n.shareWhatsapp,
                onPressed: () => _partagerWhatsapp(c['id'] as String),
              ),
            ),
          ),
        const SizedBox(height: 12),
        Wrap(
          spacing: 8,
          children: [
            FilledButton.tonal(
              onPressed: () => context.go('/mes-commandes'),
              child: Text(l10n.myOrders),
            ),
            TextButton(onPressed: () => context.go('/'), child: Text(l10n.navHome)),
          ],
        ),
      ],
    );
  }

  Future<void> _partagerWhatsapp(String orderId) async {
    try {
      final data = await _repo.whatsappLink(orderId);
      await Clipboard.setData(ClipboardData(text: data['lien'] as String? ?? data['message'] as String? ?? ''));
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).shareWhatsapp)));
      }
    } catch (_) {/* silencieux */}
  }

  Widget _row(String label, String value, {bool bold = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label),
          Text(value, style: TextStyle(fontWeight: bold ? FontWeight.w800 : FontWeight.w500)),
        ],
      ),
    );
  }

  Widget _errorBanner() => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Text(_error!, style: const TextStyle(color: PlechapColors.danger)),
      );

  @override
  void dispose() {
    _quartierCtrl.dispose();
    _repereCtrl.dispose();
    _precisionsCtrl.dispose();
    _creneauCtrl.dispose();
    super.dispose();
  }
}

class _AdresseChoice extends StatelessWidget {
  const _AdresseChoice({required this.selected, required this.title, this.subtitle, required this.onTap});

  final bool selected;
  final String title;
  final String? subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: selected ? PlechapColors.orangePale : null,
      child: ListTile(
        leading: Icon(selected ? Icons.radio_button_checked : Icons.radio_button_off,
            color: selected ? PlechapColors.orange : null),
        title: Text(title),
        subtitle: subtitle != null && subtitle!.isNotEmpty ? Text(subtitle!) : null,
        onTap: onTap,
      ),
    );
  }
}
