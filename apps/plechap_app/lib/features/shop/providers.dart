import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'shop_repository.dart';

final shopRepositoryProvider = Provider<ShopRepository>(
  (ref) => ShopRepository(ref.watch(apiClientProvider)),
);
