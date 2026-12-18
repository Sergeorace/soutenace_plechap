import 'dart:math';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Stockage chiffré des jetons (Keychain iOS / Keystore Android / DPAPI web)
/// et du jeton de panier invité.
class TokenStore {
  TokenStore([FlutterSecureStorage? storage])
    : _storage = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _storage;

  static const _kAccess = 'plechap.access_token';
  static const _kRefresh = 'plechap.refresh_token';
  static const _kGuest = 'plechap.guest_token';

  Future<String?> readAccessToken() => _storage.read(key: _kAccess);

  Future<String?> readRefreshToken() => _storage.read(key: _kRefresh);

  Future<void> saveTokens({required String access, required String refresh}) async {
    await _storage.write(key: _kAccess, value: access);
    await _storage.write(key: _kRefresh, value: refresh);
  }

  Future<void> clear() async {
    await _storage.delete(key: _kAccess);
    await _storage.delete(key: _kRefresh);
  }

  /// Jeton de panier invité (RF-CMD-01) : créé à la première utilisation.
  Future<String> ensureGuestToken() async {
    final existing = await _storage.read(key: _kGuest);
    if (existing != null && existing.isNotEmpty) return existing;
    final token = _newGuestToken();
    await _storage.write(key: _kGuest, value: token);
    return token;
  }

  String _newGuestToken() {
    final rand = Random.secure();
    final bytes = List<int>.generate(16, (_) => rand.nextInt(256));
    return 'guest-${bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join()}';
  }
}
