import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../order/cart_controller.dart';
import 'providers.dart';
import 'widgets/article_card.dart';

/// Accueil vitrine publique (RF-VIT-01) : catégories, articles, boutiques.
class VitrineHomeScreen extends ConsumerWidget {
  const VitrineHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final home = ref.watch(vitrineHomeProvider);
    final cartCount = ref.watch(cartCountProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.appTitle),
        actions: [
          IconButton(
            icon: Badge(
              isLabelVisible: cartCount > 0,
              label: Text('$cartCount'),
              child: const Icon(Icons.shopping_cart_outlined),
            ),
            tooltip: l10n.cart,
            onPressed: () => context.push('/panier'),
          ),
          IconButton(
            icon: const Icon(Icons.person_outline),
            tooltip: l10n.navAccount,
            onPressed: () => context.push('/compte'),
          ),
        ],
      ),
      body: home.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => _ErrorState(onRetry: () => ref.invalidate(vitrineHomeProvider)),
        data: (data) {
          final articles = (data['articles'] as List? ?? const []).cast<Map<String, dynamic>>();
          final boutiques = (data['boutiques'] as List? ?? const []).cast<Map<String, dynamic>>();
          final categories = (data['categories'] as List? ?? const []).cast<Map<String, dynamic>>();

          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(vitrineHomeProvider),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                TextField(
                  readOnly: true,
                  onTap: () => context.push('/catalogue'),
                  decoration: InputDecoration(
                    hintText: l10n.searchHint,
                    prefixIcon: const Icon(Icons.search),
                    filled: true,
                  ),
                ),
                const SizedBox(height: 16),
                if (categories.isNotEmpty) ...[
                  Text(l10n.navCatalog, style: Theme.of(context).textTheme.titleLarge),
                  const SizedBox(height: 8),
                  SizedBox(
                    height: 40,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: categories.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 8),
                      itemBuilder: (_, i) {
                        final c = categories[i];
                        return ActionChip(
                          label: Text(c['nom'] as String? ?? ''),
                          onPressed: () => context.push('/catalogue?categorie=${c['id']}'),
                        );
                      },
                    ),
                  ),
                  const SizedBox(height: 16),
                ],
                _SectionTitle(
                  title: l10n.seeAll,
                  action: TextButton(
                    onPressed: () => context.push('/catalogue'),
                    child: Text('${l10n.navCatalog} →'),
                  ),
                ),
                GridView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
                    maxCrossAxisExtent: 220, mainAxisSpacing: 12, crossAxisSpacing: 12, childAspectRatio: 0.62,
                  ),
                  itemCount: articles.length,
                  itemBuilder: (_, i) => ArticleCard(
                    article: articles[i],
                    onTap: () => context.push('/articles/${articles[i]['id']}'),
                  ),
                ),
                const SizedBox(height: 24),
                _SectionTitle(
                  title: l10n.navShops,
                  action: TextButton(
                    onPressed: () => context.push('/boutiques'),
                    child: Text('${l10n.navShops} →'),
                  ),
                ),
                for (final b in boutiques)
                  Card(
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: PlechapColors.orangePale,
                        child: Text((b['nom'] as String? ?? '?')[0].toUpperCase()),
                      ),
                      title: Text(b['nom'] as String? ?? ''),
                      subtitle: Text(l10n.articlesCount(b['articles_count'] as int? ?? 0)),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => context.push('/boutiques/${b['slug']}'),
                    ),
                  ),
                const SizedBox(height: 24),
                Wrap(
                  spacing: 16,
                  children: [
                    TextButton(
                      onPressed: () => context.push('/pages/a-propos'),
                      child: const Text('À propos'),
                    ),
                    TextButton(
                      onPressed: () => context.push('/pages/faq'),
                      child: const Text('FAQ'),
                    ),
                    TextButton(
                      onPressed: () => context.push('/pages/conditions-generales'),
                      child: const Text('CGV'),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle({required this.title, this.action});

  final String title;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(title, style: Theme.of(context).textTheme.titleLarge),
          ?action,
        ],
      ),
    );
  }
}

class _ErrorState extends StatelessWidget {
  const _ErrorState({required this.onRetry});

  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(l10n.errorGeneric),
          const SizedBox(height: 12),
          FilledButton.tonal(onPressed: onRetry, child: Text(l10n.retry)),
        ],
      ),
    );
  }
}
