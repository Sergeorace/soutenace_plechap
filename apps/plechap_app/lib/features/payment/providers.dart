import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'payment_repository.dart';

final paymentRepositoryProvider = Provider<PaymentRepository>(
  (ref) => PaymentRepository(ref.watch(apiClientProvider)),
);
