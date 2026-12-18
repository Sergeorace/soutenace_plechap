import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'support_repository.dart';

final supportRepositoryProvider = Provider<SupportRepository>(
  (ref) => SupportRepository(ref.watch(apiClientProvider)),
);
