/// Types d'erreurs métier distincts des erreurs réseau (§9.5).
sealed class Failure implements Exception {
  const Failure(this.message);

  final String message;

  @override
  String toString() => message;
}

final class NetworkFailure extends Failure {
  const NetworkFailure([super.message = 'Pas de connexion. Vérifiez votre réseau.']);
}

final class ServerFailure extends Failure {
  const ServerFailure([super.message = 'Une erreur est survenue. Réessayez.']);
}

final class UnauthorizedFailure extends Failure {
  const UnauthorizedFailure([super.message = 'Session expirée. Reconnectez-vous.']);
}

final class ValidationFailure extends Failure {
  const ValidationFailure(super.message, {this.fieldErrors = const {}});

  final Map<String, List<String>> fieldErrors;
}
