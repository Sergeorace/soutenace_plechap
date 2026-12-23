import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:plechap_core/plechap_core.dart';

import 'providers.dart';

enum AuthStatus { unknown, unauthenticated, authenticating }

class AuthUser {
  const AuthUser({
    required this.id,
    this.telephone,
    this.email,
    this.nom,
    this.prenom,
    required this.roles,
  });

  final String id;
  final String? telephone;
  final String? email;
  final String? nom;
  final String? prenom;
  final List<String> roles;

  String get displayName {
    final parts = [
      prenom,
      nom,
    ].whereType<String>().where((s) => s.isNotEmpty).toList();
    if (parts.isNotEmpty) return parts.join(' ');
    if ((email ?? '').isNotEmpty) return email!;
    return telephone ?? id;
  }

  factory AuthUser.fromJson(Map<String, dynamic> json) => AuthUser(
    id: json['id'] as String,
    telephone: json['telephone'] as String?,
    email: json['email'] as String?,
    nom: json['nom'] as String?,
    prenom: json['prenom'] as String?,
    roles: [for (final r in json['roles'] as List? ?? const []) r.toString()],
  );
}

class AuthState {
  const AuthState({this.status = AuthStatus.unknown, this.user, this.error});

  final AuthStatus status;
  final AuthUser? user;
  final String? error;

  bool get isAuthenticated =>
      status != AuthStatus.unauthenticated && user != null;

  AuthState copyWith({
    AuthStatus? status,
    AuthUser? user,
    String? error,
    bool clearError = false,
  }) {
    return AuthState(
      status: status ?? this.status,
      user: user ?? this.user,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class AuthController extends Notifier<AuthState> {
  late final ApiClient _api;
  late final TokenStore _tokens;

  @override
  AuthState build() {
    _api = ref.watch(apiClientProvider);
    _tokens = ref.watch(tokenStoreProvider);
    _restore();
    return const AuthState(); // status unknown le temps de la restauration
  }

  Future<void> _restore() async {
    final refresh = await _tokens.readRefreshToken();
    if (refresh == null) {
      state = const AuthState(status: AuthStatus.unauthenticated);
      return;
    }
    try {
      final data = await _api.post(
        '/auth/refresh',
        data: {'refresh_token': refresh},
      );
      await _saveSession(data);
      state = state.copyWith(
        status: AuthStatus.authenticating,
        user: _userFrom(data),
      );
    } on Failure {
      await _tokens.clear();
      state = const AuthState(status: AuthStatus.unauthenticated);
    }
  }

  /// Connexion par e-mail + mot de passe.
  Future<void> login(String email, String password) async {
    state = state.copyWith(status: AuthStatus.authenticating, clearError: true);
    try {
      final data = await _api.post(
        '/auth/login',
        data: {'email': email, 'password': password, 'plateforme': _platform()},
      );
      await _saveSession(data);
      state = state.copyWith(user: _userFrom(data));
    } on Failure catch (e) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: e.message,
      );
    }
  }

  /// Inscription par e-mail + mot de passe (nom/prénom/téléphone optionnels).
  Future<void> signup({
    required String email,
    required String password,
    String? nom,
    String? prenom,
    String? telephone,
  }) async {
    state = state.copyWith(status: AuthStatus.authenticating, clearError: true);
    try {
      final payload = <String, dynamic>{
        'email': email,
        'password': password,
        'plateforme': _platform(),
        if (nom != null && nom.isNotEmpty) 'nom': nom,
        if (prenom != null && prenom.isNotEmpty) 'prenom': prenom,
        if (telephone != null && telephone.isNotEmpty) 'telephone': telephone,
      };
      final data = await _api.post('/auth/signup', data: payload);
      await _saveSession(data);
      state = state.copyWith(user: _userFrom(data));
    } on Failure catch (e) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: e.message,
      );
    }
  }

  Future<void> logout() async {
    final refresh = await _tokens.readRefreshToken();
    if (refresh != null) {
      try {
        await _api.post('/auth/logout', data: {'refresh_token': refresh});
      } on Failure {
        // déconnexion locale quoi qu'il arrive
      }
    }
    await _tokens.clear();
    state = const AuthState(status: AuthStatus.unauthenticated);
  }

  Future<void> _saveSession(dynamic data) async {
    final map = data as Map<String, dynamic>;
    await _tokens.saveTokens(
      access: map['access_token'] as String,
      refresh: map['refresh_token'] as String,
    );
  }

  AuthUser _userFrom(dynamic data) {
    final map = data as Map<String, dynamic>;
    return AuthUser.fromJson(map['utilisateur'] as Map<String, dynamic>);
  }

  String _platform() {
    // Détection simple : web par défaut, affiné par dart:io si dispo.
    return 'android';
  }
}

final authControllerProvider = NotifierProvider<AuthController, AuthState>(
  AuthController.new,
);
