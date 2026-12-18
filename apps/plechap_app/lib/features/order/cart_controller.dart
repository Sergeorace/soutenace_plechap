import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'order_repository.dart';

final orderRepositoryProvider = Provider<OrderRepository>(
  (ref) => OrderRepository(ref.watch(apiClientProvider)),
);

/// État du panier : lignes + total, partagé entre vitrine et tunnel.
class CartState {
  const CartState({this.panier, this.loading = false, this.error});

  final Map<String, dynamic>? panier;
  final bool loading;
  final Object? error;

  int get count => (panier?['nb_articles'] as num?)?.toInt() ?? 0;
  num get total => (panier?['total'] as num?) ?? 0;
  List<dynamic> get lignes => (panier?['lignes'] as List?) ?? const [];

  CartState copyWith({Map<String, dynamic>? panier, bool? loading, Object? error}) =>
      CartState(panier: panier ?? this.panier, loading: loading ?? this.loading, error: error);
}

class CartController extends AsyncNotifier<CartState> {
  OrderRepository get _repo => ref.read(orderRepositoryProvider);

  @override
  Future<CartState> build() async {
    try {
      return CartState(panier: await _repo.cart());
    } catch (e) {
      // Panier indisponible (hors-ligne) : état vide, pas bloquant.
      return const CartState();
    }
  }

  Future<void> refresh() async {
    state = const AsyncLoading();
    state = await AsyncValue.guard(() async => CartState(panier: await _repo.cart()));
  }

  Future<bool> add({required String articleId, String? varianteId, int quantite = 1}) async {
    try {
      await _repo.addToCart(articleId: articleId, varianteId: varianteId, quantite: quantite);
      await refresh();
      return true;
    } catch (_) {
      return false;
    }
  }

  Future<void> setQuantity(String ligneId, int quantite) async {
    try {
      await _repo.updateQuantity(ligneId, quantite);
      await refresh();
    } catch (_) {/* garde l'état */}
  }

  Future<void> remove(String ligneId) async {
    try {
      await _repo.removeLine(ligneId);
      await refresh();
    } catch (_) {/* garde l'état */}
  }
}

final cartControllerProvider = AsyncNotifierProvider<CartController, CartState>(CartController.new);

/// Nombre d'articles pour le badge panier.
final cartCountProvider = Provider<int>(
  (ref) => ref.watch(cartControllerProvider).value?.count ?? 0,
);
