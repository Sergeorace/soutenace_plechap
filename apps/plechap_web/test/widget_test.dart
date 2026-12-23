import 'package:flutter_test/flutter_test.dart';

import 'package:plechap_web/main.dart';

void main() {
  testWidgets('Vitrine publique s’affiche', (WidgetTester tester) async {
    await tester.pumpWidget(const PlechapSiteApp());
    await tester.pump();

    expect(find.text('Pléchap'), findsWidgets);
    expect(find.textContaining('La vente locale'), findsOneWidget);

    // Laisse les timers réseau (Dio/timeouts) s'écouler pour éviter les
    // « Timer is still pending » en fin de test.
    await tester.pump(const Duration(seconds: 30));
  });
}
