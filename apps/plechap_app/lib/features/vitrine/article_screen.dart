import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../order/cart_controller.dart';
import 'providers.dart';
import 'widgets/rating_badge.dart';

/// Fiche article publique (RF-VIT-04) : photos, description, variantes, boutique.
class ArticleScreen extends ConsumerStatefulWidget {
  const ArticleScreen({super.key, required this.articleId});

  final String articleId;

  @override
  ConsumerState<ArticleScreen> createState() => _ArticleScreenState();
}

class _ArticleScreenState extends ConsumerState<ArticleScreen> {
  String? _varianteId;
  bool _ajoutEnCours = false;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final articleAsync = ref.watch(_articleProvider(widget.articleId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.articlesCount(1))),
      body: articleAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (a) {
          final photos = (a['photos'] as List? ?? const []).cast<Map<String, dynamic>>();
          final variantes = (a['variantes'] as List? ?? const []).cast<Map<String, dynamic>>();
          final boutique = a['boutique'] as Map<String, dynamic>?;
          final photoUrl = photos.isNotEmpty ? photos.first['url'] as String? : null;

          return ListView(
            children: [
              AspectRatio(
                aspectRatio: 1,
                child: photoUrl != null
                    ? Image.network(photoUrl, fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => _placeholder())
                    : _placeholder(),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(a['titre'] as String? ?? '', style: Theme.of(context).textTheme.headlineMedium),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Text(Format.money((a['prix'] as num?) ?? 0),
                            style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: PlechapColors.orange)),
                        const SizedBox(width: 12),
                        if (a['etat_produit'] != null)
                          Chip(
                            label: Text(a['etat_produit'] == 'neuf' ? l10n.conditionNew : l10n.conditionUsed),
                            visualDensity: VisualDensity.compact,
                          ),
                        if (a['etat'] == 'epuise')
                          Chip(label: Text(l10n.soldOut), visualDensity: VisualDensity.compact),
                        const SizedBox(width: 8),
                        RatingBadge(data: a),
                      ],
                    ),
                    const SizedBox(height: 16),
                    if ((a['description'] as String? ?? '').isNotEmpty)
                      Text(a['description'] as String, style: Theme.of(context).textTheme.bodyLarge),
                    if (variantes.isNotEmpty) ...[
                      const SizedBox(height: 16),
                      Text(l10n.variants, style: Theme.of(context).textTheme.titleLarge),
                      for (final v in variantes)
                        ListTile(
                          dense: true,
                          contentPadding: EdgeInsets.zero,
                          leading: Icon(
                            _varianteId == v['id'] ? Icons.radio_button_checked : Icons.radio_button_off,
                            color: _varianteId == v['id'] ? PlechapColors.orange : null,
                          ),
                          title: Text(v['libelle'] as String? ?? ''),
                          trailing: Text(Format.money((v['prix'] as num?) ?? 0)),
                          onTap: () => setState(() => _varianteId = v['id'] as String?),
                        ),
                    ],
                    if (boutique != null) ...[
                      const Divider(height: 32),
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: CircleAvatar(
                          backgroundColor: PlechapColors.orangePale,
                          child: Text((boutique['nom'] as String? ?? '?')[0].toUpperCase()),
                        ),
                        title: Text(boutique['nom'] as String? ?? ''),
                        subtitle: Text(boutique['adresse_retrait'] as String? ?? ''),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => context.push('/boutiques/${boutique['slug']}'),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          );
        },
      ),
      bottomNavigationBar: articleAsync.value != null && articleAsync.value!['etat'] == 'publie'
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: FilledButton.icon(
                  onPressed: _ajoutEnCours ? null : _ajouterAuPanier,
                  icon: _ajoutEnCours
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2))
                      : const Icon(Icons.add_shopping_cart),
                  label: Text(l10n.addToCart),
                ),
              ),
            )
          : null,
    );
  }

  Future<void> _ajouterAuPanier() async {
    final l10n = AppLocalizations.of(context);
    setState(() => _ajoutEnCours = true);
    final ok = await ref.read(cartControllerProvider.notifier).add(
          articleId: widget.articleId,
          varianteId: _varianteId,
        );
    if (!mounted) return;
    setState(() => _ajoutEnCours = false);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(ok ? l10n.addedToCart : l10n.errorGeneric)),
    );
  }

  Widget _placeholder() => Container(
        color: PlechapColors.orangePale,
        child: const Center(child: Icon(Icons.image_outlined, size: 64, color: PlechapColors.orange)),
      );
}

final _articleProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, String>((ref, id) => ref.watch(vitrineRepositoryProvider).article(id));
