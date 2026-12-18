import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/providers.dart';
import 'delivery_repository.dart';

final deliveryRepositoryProvider = Provider<DeliveryRepository>(
  (ref) => DeliveryRepository(ref.watch(apiClientProvider)),
);
