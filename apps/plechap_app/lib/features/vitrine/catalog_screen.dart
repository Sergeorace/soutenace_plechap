import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_bottom_nav.dart';
import 'providers.dart';
import 'widgets/article_card.dart';

class _CatalogState {
  const _CatalogState({
    this.articles = const [],
    this.cursor,
    this.loadingMore = false,
  });

  final List<Map<String, dynamic>> articles;
  final String? cursor;
  final bool loadingMore;
}

final _catalogProvider = AsyncNotifierProvider<_CatalogNotifier, _CatalogState>(
  _CatalogNotifier.new,
);

class _CatalogNotifier extends AsyncNotifier<_CatalogState> {
  String _q = '';
  String? _categorieId;
  String _tri = 'recent';

  @override
  Future<_CatalogState> build() async {
    final page = await ref
        .read(vitrineRepositoryProvider)
        .articles(
          q: _q.isEmpty ? null : _q,
          categorieId: _categorieId,
          tri: _tri,
        );
    return _CatalogState(
      articles: _extract(page),
      cursor: page['next_cursor'] as String?,
    );
  }

  List<Map<String, dynamic>> _extract(Map<String, dynamic> page) => [
    for (final a in page['data'] as List? ?? const [])
      Map<String, dynamic>.from(a as Map),
  ];

  Future<void> search(String q) async {
    _q = q;
    ref.invalidateSelf();
    await future;
  }

  Future<void> setCategorie(String? id) async {
    _categorieId = id;
    ref.invalidateSelf();
    await future;
  }

  Future<void> setTri(String tri) async {
    _tri = tri;
    ref.invalidateSelf();
    await future;
  }

  Future<void> loadMore() async {
    final cursor = state.value?.cursor;
    if (cursor == null || state.value?.loadingMore == true) return;

    state = AsyncData(state.value!.copyWithLoading());
    try {
      final page = await ref
          .read(vitrineRepositoryProvider)
          .articles(
            q: _q.isEmpty ? null : _q,
            categorieId: _categorieId,
            tri: _tri,
            cursor: cursor,
          );
      state = AsyncData(
        _CatalogState(
          articles: [...state.value!.articles, ..._extract(page)],
          cursor: page['next_cursor'] as String?,
        ),
      );
    } on Object {
      state = AsyncData(state.value!.copyWith(loadingMore: false));
    }
  }
}

extension on _CatalogState {
  _CatalogState copyWith({
    List<Map<String, dynamic>>? articles,
    String? cursor,
    bool? loadingMore,
  }) => _CatalogState(
    articles: articles ?? this.articles,
    cursor: cursor ?? this.cursor,
    loadingMore: loadingMore ?? this.loadingMore,
  );

  _CatalogState copyWithLoading() =>
      _CatalogState(articles: articles, cursor: cursor, loadingMore: true);
}

/// Catalogue public avec recherche, filtres et tri (RF-VIT-02/03).
class CatalogScreen extends ConsumerStatefulWidget {
  const CatalogScreen({super.key, this.categorieId});

  final String? categorieId;

  @override
  ConsumerState<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends ConsumerState<CatalogScreen> {
  final _search = TextEditingController();
  String? _categorieId;
  String _tri = 'recent';

  @override
  void initState() {
    super.initState();
    _categorieId = widget.categorieId;
    if (widget.categorieId != null) {
      WidgetsBinding.instance.addPostFrameCallback(
        (_) => ref
            .read(_catalogProvider.notifier)
            .setCategorie(widget.categorieId),
      );
    }
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final catalog = ref.watch(_catalogProvider);
    final categories = ref.watch(categoriesProvider).value ?? const [];

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      appBar: AppBar(title: Text(l10n.navCatalog)),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: TextField(
              controller: _search,
              decoration: InputDecoration(
                hintText: l10n.searchHint,
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(
                  icon: const Icon(Icons.search),
                  onPressed: () => ref
                      .read(_catalogProvider.notifier)
                      .search(_search.text.trim()),
                ),
              ),
              onSubmitted: (v) =>
                  ref.read(_catalogProvider.notifier).search(v.trim()),
            ),
          ),
          SizedBox(
            height: 48,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(l10n.allCategories),
                    selected: _categorieId == null,
                    onSelected: (_) {
                      setState(() => _categorieId = null);
                      ref.read(_catalogProvider.notifier).setCategorie(null);
                    },
                  ),
                ),
                for (final c in categories.where((c) => c['parent_id'] == null))
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(c['nom'] as String? ?? ''),
                      selected: _categorieId == c['id'],
                      onSelected: (sel) {
                        setState(
                          () => _categorieId = sel ? c['id'] as String? : null,
                        );
                        ref
                            .read(_catalogProvider.notifier)
                            .setCategorie(sel ? c['id'] as String? : null);
                      },
                    ),
                  ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(
              children: [
                for (final (value, label) in [
                  ('recent', l10n.sortRecent),
                  ('prix_asc', l10n.sortPriceAsc),
                  ('prix_desc', l10n.sortPriceDesc),
                ])
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(label),
                      selected: _tri == value,
                      onSelected: (_) {
                        setState(() => _tri = value);
                        ref.read(_catalogProvider.notifier).setTri(value);
                      },
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: catalog.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(
                child: FilledButton.tonal(
                  onPressed: () => ref.invalidate(_catalogProvider),
                  child: Text(l10n.retry),
                ),
              ),
              data: (state) {
                if (state.articles.isEmpty) {
                  return Center(child: Text(l10n.noResults));
                }
                return NotificationListener<ScrollNotification>(
                  onNotification: (n) {
                    if (n.metrics.pixels >= n.metrics.maxScrollExtent - 200) {
                      ref.read(_catalogProvider.notifier).loadMore();
                    }
                    return false;
                  },
                  child: GridView.builder(
                    padding: const EdgeInsets.all(12),
                    gridDelegate:
                        const SliverGridDelegateWithMaxCrossAxisExtent(
                          maxCrossAxisExtent: 220,
                          mainAxisSpacing: 12,
                          crossAxisSpacing: 12,
                          childAspectRatio: 0.62,
                        ),
                    itemCount:
                        state.articles.length + (state.cursor != null ? 1 : 0),
                    itemBuilder: (_, i) {
                      if (i >= state.articles.length) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      final a = state.articles[i];
                      return ArticleCard(
                        article: a,
                        onTap: () => context.push('/articles/${a['id']}'),
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
