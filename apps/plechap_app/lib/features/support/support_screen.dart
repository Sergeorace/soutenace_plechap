import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:url_launcher/url_launcher.dart';

import 'providers.dart';

final _faqsProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(supportRepositoryProvider).faqs(),
);

final _ticketsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(supportRepositoryProvider).tickets(),
);

/// Centre d'aide : FAQ, contact et tickets support (RF-SUP-01/02/03).
class SupportScreen extends ConsumerWidget {
  const SupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final faqs = ref.watch(_faqsProvider);
    final tickets = ref.watch(_ticketsProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.supportTitle)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _newTicket(context, ref, l10n),
        icon: const Icon(Icons.add),
        label: Text(l10n.supportNewTicket),
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(_faqsProvider);
          ref.invalidate(_ticketsProvider);
        },
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(l10n.supportFaq, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            ...faqs.when(
              loading: () => [const Center(child: CircularProgressIndicator())],
              error: (_, _) => [Text(l10n.errorGeneric)],
              data: (data) => [
                for (final f in (data['faqs'] as List? ?? const []).cast<Map<String, dynamic>>())
                  ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.help_outline),
                    title: Text(f['titre'] as String? ?? ''),
                    onTap: () => context.push('/pages/${f['slug']}'),
                  ),
                _ContactCard(contact: (data['contact'] as Map?)?.cast<String, dynamic>() ?? const {}),
              ],
            ),
            const SizedBox(height: 16),
            Text(l10n.supportMyTickets, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            ...tickets.when(
              loading: () => [const Center(child: CircularProgressIndicator())],
              error: (_, _) => [Text(l10n.errorGeneric)],
              data: (list) => list.isEmpty
                  ? [Text(l10n.supportNoTickets, style: Theme.of(context).textTheme.bodySmall)]
                  : [
                      for (final t in list)
                        Card(
                          child: ListTile(
                            leading: const Icon(Icons.support_agent_outlined),
                            title: Text(t['sujet'] as String? ?? ''),
                            subtitle: Text('${t['statut']} · ${t['ouvert_le'] ?? ''}'),
                            trailing: const Icon(Icons.chevron_right),
                            onTap: () => _openTicket(context, ref, t['id'] as String),
                          ),
                        ),
                    ],
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _newTicket(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    final sujetCtrl = TextEditingController();
    final contenuCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.supportNewTicket),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: sujetCtrl, decoration: InputDecoration(labelText: l10n.supportSubject)),
            const SizedBox(height: 8),
            TextField(controller: contenuCtrl, maxLines: 4, decoration: InputDecoration(labelText: l10n.supportMessage)),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.send)),
        ],
      ),
    );
    if (ok != true || sujetCtrl.text.trim().isEmpty || contenuCtrl.text.trim().isEmpty) return;
    try {
      await ref.read(supportRepositoryProvider).createTicket(
            sujet: sujetCtrl.text.trim(), contenu: contenuCtrl.text.trim(),
          );
      ref.invalidate(_ticketsProvider);
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _openTicket(BuildContext context, WidgetRef ref, String id) async {
    final ticket = await ref.read(supportRepositoryProvider).ticket(id);
    if (!context.mounted) return;
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => _TicketSheet(ticket: ticket),
    );
    ref.invalidate(_ticketsProvider);
  }
}

class _TicketSheet extends ConsumerStatefulWidget {
  const _TicketSheet({required this.ticket});

  final Map<String, dynamic> ticket;

  @override
  ConsumerState<_TicketSheet> createState() => _TicketSheetState();
}

class _TicketSheetState extends ConsumerState<_TicketSheet> {
  final _reply = TextEditingController();

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final messages = (widget.ticket['messages'] as List? ?? const []).cast<Map<String, dynamic>>();
    final clos = ['resolu', 'ferme'].contains(widget.ticket['statut']);

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Text(widget.ticket['sujet'] as String? ?? '', style: Theme.of(context).textTheme.titleLarge),
            ),
            Flexible(
              child: ListView(
                shrinkWrap: true,
                children: [
                  for (final m in messages)
                    ListTile(
                      dense: true,
                      title: Text(m['contenu'] as String? ?? ''),
                      subtitle: Text('${m['auteur'] ?? ''} · ${m['date_msg'] ?? ''}'),
                    ),
                ],
              ),
            ),
            if (!clos)
              Padding(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(controller: _reply, decoration: InputDecoration(labelText: l10n.supportReply)),
                    ),
                    IconButton(
                      icon: const Icon(Icons.send),
                      onPressed: () async {
                        if (_reply.text.trim().isEmpty) return;
                        await ref.read(supportRepositoryProvider)
                            .replyTicket(widget.ticket['id'] as String, _reply.text.trim());
                        _reply.clear();
                        if (context.mounted) Navigator.pop(context);
                      },
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Cartes de contact support : téléphone, e-mail, WhatsApp (RF-SUP-03).
class _ContactCard extends StatelessWidget {
  const _ContactCard({required this.contact});

  final Map<String, dynamic> contact;

  Future<void> _launch(String url) async {
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final tel = contact['telephone'] as String?;
    final email = contact['email'] as String?;
    final wa = contact['whatsapp'] as String?;
    final note = contact['note'] as String?;

    if ((tel ?? '').isEmpty && (email ?? '').isEmpty && (wa ?? '').isEmpty) {
      return const SizedBox.shrink();
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l10n.contactSupport, style: Theme.of(context).textTheme.titleSmall),
            if ((tel ?? '').isNotEmpty)
              ListTile(
                dense: true,
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.phone_outlined),
                title: Text(tel!),
                onTap: () => _launch('tel:$tel'),
              ),
            if ((email ?? '').isNotEmpty)
              ListTile(
                dense: true,
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.email_outlined),
                title: Text(email!),
                onTap: () => _launch('mailto:$email'),
              ),
            if ((wa ?? '').isNotEmpty)
              Builder(builder: (context) {
                final numero = wa!;
                return ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.chat_outlined),
                  title: Text(l10n.contactWhatsapp),
                  subtitle: Text(numero),
                  onTap: () => _launch('https://wa.me/${numero.replaceAll(RegExp(r'\D'), '')}'),
                );
              }),
            if ((note ?? '').isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(note!, style: Theme.of(context).textTheme.bodySmall),
              ),
          ],
        ),
      ),
    );
  }
}
