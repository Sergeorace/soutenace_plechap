import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'shop_repository.dart';

final shopRepositoryProvider = Provider<ShopRepository>(
  (ref) => ShopRepository(ref.watch(apiClientProvider)),
);

/// Boutique active pour la navigation du commerçant (maquette : onglets
/// Tableau/Commandes/Articles/Finances/Plus scopés à la boutique).
class ActiveShopId extends Notifier<String?> {
  @override
  String? build() => null;

  void select(String id) => state = id;
}

final activeShopIdProvider = NotifierProvider<ActiveShopId, String?>(
  ActiveShopId.new,
);
