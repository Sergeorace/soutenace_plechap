import 'package:flutter_test/flutter_test.dart';

import 'package:plechap_courier/main.dart';

void main() {
  testWidgets('Shell livreur affiche le titre Pléchap Livreur',
      (WidgetTester tester) async {
    await tester.pumpWidget(const PlechapCourierApp());

    expect(find.text('Pléchap Livreur'), findsOneWidget);
  });
}
