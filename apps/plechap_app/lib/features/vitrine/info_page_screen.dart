import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';

/// Page d'information publique (RF-VIT-09).
class InfoPageScreen extends ConsumerWidget {
  const InfoPageScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final pageAsync = ref.watch(_pageProvider(slug));

    return Scaffold(
      appBar: AppBar(),
      body: pageAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (p) => SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(p['titre'] as String? ?? '', style: Theme.of(context).textTheme.headlineMedium),
              const SizedBox(height: 16),
              SelectableText(
                (p['contenu'] as String? ?? '').replaceAll('\\n', '\n'),
                style: Theme.of(context).textTheme.bodyLarge,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

final _pageProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, String>((ref, slug) => ref.watch(vitrineRepositoryProvider).page(slug));
