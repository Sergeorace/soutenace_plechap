import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../payment/providers.dart';

final _notificationsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(paymentRepositoryProvider).notifications(),
);

/// Centre de notifications in-app (RF-COM-09) : liste, lecture, tout marquer lu.
class NotificationsScreen extends ConsumerWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final notifications = ref.watch(_notificationsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.notificationsTitle),
        actions: [
          TextButton(
            onPressed: () async {
              await ref.read(paymentRepositoryProvider).markAllNotificationsRead();
              ref.invalidate(_notificationsProvider);
            },
            child: Text(l10n.notificationsMarkAll),
          ),
        ],
      ),
      body: notifications.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) {
          if (list.isEmpty) {
            return Center(child: Text(l10n.notificationsEmpty));
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_notificationsProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 4),
              itemBuilder: (_, i) {
                final n = list[i];
                final lue = n['lue'] == true;
                return Card(
                  color: lue ? null : Theme.of(context).colorScheme.primaryContainer.withValues(alpha: 0.4),
                  child: ListTile(
                    leading: Icon(
                      lue ? Icons.notifications_none : Icons.notifications_active_outlined,
                      color: lue ? null : Theme.of(context).colorScheme.primary,
                    ),
                    title: Text(n['titre'] as String? ?? '', style: TextStyle(fontWeight: lue ? null : FontWeight.w600)),
                    subtitle: Text(n['contenu'] as String? ?? ''),
                    trailing: Text(n['cree_le'] as String? ?? ''),
                    onTap: lue
                        ? null
                        : () async {
                            await ref.read(paymentRepositoryProvider).markNotificationRead(n['id'] as String);
                            ref.invalidate(_notificationsProvider);
                          },
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
