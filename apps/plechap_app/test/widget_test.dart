import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'package:plechap_app/main.dart';

void main() {
  testWidgets('L\'écran de connexion s\'affiche', (WidgetTester tester) async {
    await tester.pumpWidget(const ProviderScope(child: PlechapApp()));
    await tester.pumpAndSettle();

    expect(find.text('Pléchap'), findsWidgets);
    expect(find.byType(TextField), findsOneWidget);
  });
}
