import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../auth/providers.dart';
import 'favorites.dart';

/// Liste des favoris (RF-CMD-11).
class FavoritesScreen extends ConsumerWidget {
  const FavoritesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final favoris = ref.watch(favoritesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.favorites)),
      body: favoris.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (items) => items.isEmpty
            ? Center(child: Text(l10n.favoritesEmpty))
            : ListView.separated(
                padding: const EdgeInsets.all(12),
                itemCount: items.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (context, i) {
                  final a = items[i]['article'] as Map<String, dynamic>?;
                  if (a == null) return const SizedBox.shrink();
                  return Card(
                    child: ListTile(
                      leading: a['photo'] != null
                          ? Image.network(a['photo'] as String, width: 48, height: 48, fit: BoxFit.cover)
                          : const Icon(Icons.favorite_border),
                      title: Text(a['titre'] as String? ?? ''),
                      subtitle: Text('${a['prix']} FCFA'),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete_outline),
                        onPressed: () async {
                          await toggleFavorite(ref.read(apiClientProvider), a['id'] as String, true);
                          ref.invalidate(favoritesProvider);
                        },
                      ),
                      onTap: () => context.push('/articles/${a['id']}'),
                    ),
                  );
                },
              ),
      ),
    );
  }
}
