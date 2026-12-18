import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:plechap_core/plechap_core.dart';

final tokenStoreProvider = Provider<TokenStore>((_) => TokenStore());

final apiClientProvider = Provider<ApiClient>((ref) {
  const baseUrl = String.fromEnvironment(
    'PLECHAP_API_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1', // émulateur Android → hôte
  );
  return ApiClient(baseUrl: baseUrl, tokens: ref.watch(tokenStoreProvider));
});
