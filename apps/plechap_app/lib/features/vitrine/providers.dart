import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'vitrine_repository.dart';

final vitrineRepositoryProvider = Provider<VitrineRepository>(
  (ref) => VitrineRepository(ref.watch(apiClientProvider)),
);

final vitrineHomeProvider = FutureProvider<Map<String, dynamic>>(
  (ref) => ref.watch(vitrineRepositoryProvider).home(),
);

final categoriesProvider = FutureProvider<List<dynamic>>(
  (ref) => ref.watch(vitrineRepositoryProvider).categories(),
);
