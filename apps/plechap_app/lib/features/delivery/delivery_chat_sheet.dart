import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';

/// Chat court client ↔ livreur sur une livraison (RF-COM-07).
class DeliveryChatSheet extends ConsumerStatefulWidget {
  const DeliveryChatSheet({super.key, required this.livraisonId});

  final String livraisonId;

  static Future<void> show(BuildContext context, String livraisonId) {
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => DeliveryChatSheet(livraisonId: livraisonId),
    );
  }

  @override
  ConsumerState<DeliveryChatSheet> createState() => _DeliveryChatSheetState();
}

class _DeliveryChatSheetState extends ConsumerState<DeliveryChatSheet> {
  final _saisie = TextEditingController();
  List<Map<String, dynamic>> _messages = [];
  bool _chargement = true;

  @override
  void initState() {
    super.initState();
    _charger();
  }

  @override
  void dispose() {
    _saisie.dispose();
    super.dispose();
  }

  Future<void> _charger() async {
    try {
      final msgs = await ref.read(deliveryRepositoryProvider).deliveryMessages(widget.livraisonId);
      if (mounted) {
        setState(() {
          _messages = msgs;
          _chargement = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() => _chargement = false);
      }
    }
  }

  Future<void> _envoyer() async {
    final texte = _saisie.text.trim();
    if (texte.isEmpty) {
      return;
    }
    try {
      await ref.read(deliveryRepositoryProvider).sendDeliveryMessage(widget.livraisonId, texte);
      _saisie.clear();
      await _charger();
    } catch (_) {/* silencieux */}
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.6,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.all(12),
              child: Text(l10n.chatTitle, style: Theme.of(context).textTheme.titleMedium),
            ),
            Expanded(
              child: _chargement
                  ? const Center(child: CircularProgressIndicator())
                  : ListView.builder(
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      itemCount: _messages.length,
                      itemBuilder: (_, i) {
                        final m = _messages[i];
                        return ListTile(
                          dense: true,
                          title: Text(m['auteur'] as String? ?? ''),
                          subtitle: Text(m['contenu'] as String? ?? ''),
                        );
                      },
                    ),
            ),
            Padding(
              padding: const EdgeInsets.all(8),
              child: Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _saisie,
                      decoration: InputDecoration(hintText: l10n.messageHint, isDense: true),
                      onSubmitted: (_) => _envoyer(),
                    ),
                  ),
                  IconButton(icon: const Icon(Icons.send), onPressed: _envoyer),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
