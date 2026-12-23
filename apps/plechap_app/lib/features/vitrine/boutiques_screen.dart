import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';
import 'widgets/article_card.dart';
import 'widgets/rating_badge.dart';

/// Annuaire des boutiques (RF-VIT-05).
class BoutiquesScreen extends ConsumerStatefulWidget {
  const BoutiquesScreen({super.key});

  @override
  ConsumerState<BoutiquesScreen> createState() => _BoutiquesScreenState();
}

class _BoutiquesScreenState extends ConsumerState<BoutiquesScreen> {
  final _search = TextEditingController();
  String? _cursor;
  final List<Map<String, dynamic>> _items = [];
  bool _loading = true;
  bool _loadingMore = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final page = await ref.read(vitrineRepositoryProvider).boutiques(q: _search.text.trim());
      setState(() {
        _items
          ..clear()
          ..addAll([for (final b in page['data'] as List? ?? const []) Map<String, dynamic>.from(b as Map)]);
        _cursor = page['next_cursor'] as String?;
        _loading = false;
      });
    } on Object {
      setState(() => _loading = false);
    }
  }

  Future<void> _loadMore() async {
    if (_cursor == null || _loadingMore) return;
    setState(() => _loadingMore = true);
    try {
      final page = await ref.read(vitrineRepositoryProvider).boutiques(
            q: _search.text.trim(),
            cursor: _cursor,
          );
      setState(() {
        _items.addAll([for (final b in page['data'] as List? ?? const []) Map<String, dynamic>.from(b as Map)]);
        _cursor = page['next_cursor'] as String?;
        _loadingMore = false;
      });
    } on Object {
      setState(() => _loadingMore = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.navShops)),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: TextField(
              controller: _search,
              decoration: InputDecoration(
                hintText: l10n.searchHint,
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(icon: const Icon(Icons.search), onPressed: _load),
              ),
              onSubmitted: (_) => _load(),
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _items.isEmpty
                    ? Center(child: Text(l10n.noResults))
                    : NotificationListener<ScrollNotification>(
                        onNotification: (n) {
                          if (n.metrics.pixels >= n.metrics.maxScrollExtent - 200) _loadMore();
                          return false;
                        },
                        child: ListView.separated(
                          padding: const EdgeInsets.all(12),
                          itemCount: _items.length + (_cursor != null ? 1 : 0),
                          separatorBuilder: (_, _) => const SizedBox(height: 8),
                          itemBuilder: (_, i) {
                            if (i >= _items.length) {
                              return const Center(child: Padding(padding: EdgeInsets.all(8), child: CircularProgressIndicator()));
                            }
                            final b = _items[i];
                            return Card(
                              child: ListTile(
                                leading: CircleAvatar(
                                  backgroundColor: PlechapColors.orangePale,
                                  backgroundImage: b['logo_url'] != null ? NetworkImage(b['logo_url'] as String) : null,
                                  child: b['logo_url'] == null
                                      ? Text((b['nom'] as String? ?? '?')[0].toUpperCase())
                                      : null,
                                ),
                                title: Row(
                                  children: [
                                    Flexible(child: Text(b['nom'] as String? ?? '')),
                                    if (b['verifiee'] == true) ...[
                                      const SizedBox(width: 4),
                                      const Icon(Icons.verified, color: PlechapColors.info, size: 16),
                                    ],
                                  ],
                                ),
                                subtitle: Text(b['adresse_retrait'] as String? ?? ''),
                                trailing: Text(l10n.articlesCount(b['articles_count'] as int? ?? 0)),
                                onTap: () => context.push('/boutiques/${b['slug']}'),
                              ),
                            );
                          },
                        ),
                      ),
          ),
        ],
      ),
    );
  }
}

/// Fiche boutique publique (RF-VIT-05) : infos, horaires, articles.
class BoutiqueScreen extends ConsumerWidget {
  const BoutiqueScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final boutiqueAsync = ref.watch(_boutiqueProvider(slug));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.navShops)),
      body: boutiqueAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (b) {
          final horaires = (b['horaires'] as List? ?? const []).cast<Map<String, dynamic>>();
          final articles = (b['articles'] as List? ?? const []).cast<Map<String, dynamic>>();
          final params = b['parametres'] as Map<String, dynamic>?;

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Row(
                children: [
                  CircleAvatar(
                    radius: 32,
                    backgroundColor: PlechapColors.orangePale,
                    backgroundImage: b['logo_url'] != null ? NetworkImage(b['logo_url'] as String) : null,
                    child: b['logo_url'] == null
                        ? Text((b['nom'] as String? ?? '?')[0].toUpperCase(), style: const TextStyle(fontSize: 24))
                        : null,
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Flexible(
                              child: Text(b['nom'] as String? ?? '', style: Theme.of(context).textTheme.headlineMedium),
                            ),
                            if (b['verifiee'] == true) ...[
                              const SizedBox(width: 6),
                              const Icon(Icons.verified, color: PlechapColors.info, size: 22),
                            ],
                          ],
                        ),
                        if ((b['adresse_retrait'] as String? ?? '').isNotEmpty)
                          Text(b['adresse_retrait'] as String, style: Theme.of(context).textTheme.bodyMedium),
                        RatingBadge(data: b),
                      ],
                    ),
                  ),
                ],
              ),
              if ((b['description'] as String? ?? '').isNotEmpty) ...[
                const SizedBox(height: 12),
                Text(b['description'] as String),
              ],
              if (params != null && (params['seuil_livraison_offerte'] as num? ?? 0) > 0) ...[
                const SizedBox(height: 12),
                Chip(
                  avatar: const Icon(Icons.local_shipping_outlined, size: 18),
                  label: Text('Livraison offerte dès ${Format.money((params['seuil_livraison_offerte'] as num?) ?? 0)}'),
                ),
              ],
              if (horaires.isNotEmpty) ...[
                const SizedBox(height: 16),
                Text('Horaires', style: Theme.of(context).textTheme.titleLarge),
                for (final h in horaires)
                  ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    title: Text(_jourLabel(h['jour'] as int? ?? 0)),
                    trailing: h['ferme'] == true
                        ? const Text('Fermé')
                        : Text('${h['ouverture'] ?? ''} – ${h['fermeture'] ?? ''}'),
                  ),
              ],
              const SizedBox(height: 16),
              Text(l10n.myArticles, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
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
            ],
          );
        },
      ),
    );
  }

  String _jourLabel(int jour) => const [
        'Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi',
      ][jour];
}

final _boutiqueProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, String>((ref, slug) => ref.watch(vitrineRepositoryProvider).boutique(slug));
