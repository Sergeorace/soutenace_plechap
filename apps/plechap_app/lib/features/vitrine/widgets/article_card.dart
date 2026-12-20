import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../app_config/app_config.dart';
import '../favorites.dart';
import '../../auth/providers.dart';
import 'rating_badge.dart';

/// Carte article réutilisée catalogue, accueil et fiche boutique.
class ArticleCard extends ConsumerWidget {
  const ArticleCard({super.key, required this.article, this.onTap});

  final Map<String, dynamic> article;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // RF-MOB-03 : mode économie de données → vignettes réduites.
    final cacheWidth = ref.watch(dataSaverProvider) ? 400 : null;
    final l10n = AppLocalizations.of(context);
    final photo = article['photo_url'] as String?;
    final boutique = article['boutique'] as Map<String, dynamic>?;
    final epuise = article['etat'] == 'epuise';

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            AspectRatio(
              aspectRatio: 1,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  photo != null
                      ? Image.network(photo, fit: BoxFit.cover, cacheWidth: cacheWidth, errorBuilder: (_, _, _) => _placeholder(context))
                      : _placeholder(context),
                  // RF-CMD-11 : ajout/retrait favori en un tap.
                  Positioned(
                    top: 4,
                    right: 4,
                    child: IconButton.filledTonal(
                      iconSize: 18,
                      visualDensity: VisualDensity.compact,
                      icon: const Icon(Icons.favorite_border),
                      onPressed: () async {
                        try {
                          await toggleFavorite(ref.read(apiClientProvider), article['id'] as String, false);
                          ref.invalidate(favoritesProvider);
                        } catch (_) {/* non connecté */}
                      },
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(article['titre'] as String? ?? '', maxLines: 2, overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Expanded(
                        child: Text(Format.money((article['prix'] as num?) ?? 0),
                            style: TextStyle(color: PlechapColors.orange, fontWeight: FontWeight.w700)),
                      ),
                      RatingBadge(data: article),
                    ],
                  ),
                  if (epuise)
                    Text(l10n.soldOut, style: TextStyle(color: PlechapColors.danger, fontSize: 12))
                  else if (boutique != null)
                    Text(boutique['nom'] as String? ?? '', maxLines: 1, overflow: TextOverflow.ellipsis,
                        style: Theme.of(context).textTheme.bodySmall),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _placeholder(BuildContext context) => Container(
        color: PlechapColors.orangePale,
        child: const Center(child: Icon(Icons.image_outlined, size: 40, color: PlechapColors.orange)),
      );
}
