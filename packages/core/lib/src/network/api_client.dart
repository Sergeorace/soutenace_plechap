import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:plechap_core/src/errors/failures.dart';
import 'package:plechap_core/src/security/token_store.dart';

/// Client HTTP unique de l'API `/api/v1` (intercepteurs jeton, erreurs typées).
class ApiClient {
  ApiClient({
    required String baseUrl,
    Dio? dio,
    TokenStore? tokens,
  }) : _tokens = tokens ?? TokenStore(),
       _dio = dio ?? Dio(BaseOptions(baseUrl: baseUrl, connectTimeout: const Duration(seconds: 10), receiveTimeout: const Duration(seconds: 20))) {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _tokens.readAccessToken();
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          // Jeton panier invité : toujours envoyé (backend l'ignore si le
          // compte est authentifié et s'en sert pour fusionner le panier).
          options.headers['X-Guest-Token'] = await _tokens.ensureGuestToken();
          handler.next(options);
        },
      ),
    );
  }

  final Dio _dio;
  final TokenStore _tokens;

  /// GET/POST… : mappe les erreurs HTTP vers les [Failure] métier.
  Future<dynamic> request(
    String method,
    String path, {
    Object? data,
    Map<String, dynamic>? query,
    Map<String, String>? headers,
  }) async {
    try {
      final response = await _dio.request<dynamic>(
        path,
        data: data,
        queryParameters: query,
        options: Options(method: method, headers: headers),
      );
      return response.data;
    } on DioException catch (e) {
      throw _mapError(e);
    }
  }

  Future<dynamic> get(String path, {Map<String, dynamic>? query}) =>
      request('GET', path, query: query);

  Future<dynamic> post(String path, {Map<String, dynamic>? data, Map<String, String>? headers}) =>
      request('POST', path, data: data, headers: headers);

  Future<dynamic> patch(String path, {Map<String, dynamic>? data}) =>
      request('PATCH', path, data: data);

  Future<dynamic> delete(String path) => request('DELETE', path);

  /// Télécharge un fichier binaire (PDF, CSV) avec les mêmes intercepteurs.
  Future<Uint8List> download(String path) async {
    try {
      final response = await _dio.get<List<int>>(
        path,
        options: Options(responseType: ResponseType.bytes),
      );
      return Uint8List.fromList(response.data ?? const []);
    } on DioException catch (e) {
      throw _mapError(e);
    }
  }

  /// Upload multipart (photos, logos) — `champ` = nom du champ fichier.
  Future<dynamic> upload(
    String path, {
    required String champ,
    required List<int> bytes,
    required String filename,
    Map<String, String>? fields,
  }) async {
    final form = FormData.fromMap({
      champ: MultipartFile.fromBytes(bytes, filename: filename),
      ...?fields,
    });
    return request('POST', path, data: form);
  }

  Failure _mapError(DioException e) {
    return switch (e.type) {
      DioExceptionType.connectionError || DioExceptionType.connectionTimeout => const NetworkFailure(),
      DioExceptionType.badResponse => _mapStatus(e.response),
      _ => const ServerFailure(),
    };
  }

  Failure _mapStatus(Response<dynamic>? response) {
    final status = response?.statusCode ?? 0;
    final body = response?.data;
    final message = body is Map ? (body['message'] as String?) : null;

    return switch (status) {
      401 => UnauthorizedFailure(message ?? 'Session expirée.'),
      422 => ValidationFailure(message ?? 'Données invalides.', fieldErrors: _fieldErrors(body)),
      >= 500 => ServerFailure(message ?? 'Erreur serveur.'),
      _ => ServerFailure(message ?? 'Erreur inattendue.'),
    };
  }

  Map<String, List<String>> _fieldErrors(dynamic body) {
    if (body is! Map || body['errors'] is! Map) return const {};
    return {
      for (final e in (body['errors'] as Map).entries)
        e.key.toString(): [for (final m in e.value as List) m.toString()],
    };
  }
}
