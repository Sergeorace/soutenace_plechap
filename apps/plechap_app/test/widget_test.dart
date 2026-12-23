import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:plechap_app/features/vitrine/providers.dart';
import 'package:plechap_app/main.dart';

void main() {
  testWidgets('L\'accueil vitrine affiche les articles publiés', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          vitrineHomeProvider.overrideWith(
            (ref) async => {
              'bannieres': <dynamic>[],
              'categories': <dynamic>[],
              'articles': [
                {
                  'id': 'a1',
                  'titre': 'Pagne wax',
                  'prix': 15000,
                  'devise': 'XOF',
                  'etat': 'publie',
                  'photo_url': null,
                  'boutique': {
                    'id': 'b1',
                    'nom': 'Nana Togo Mode',
                    'slug': 'nana',
                  },
                },
              ],
              'boutiques': <dynamic>[],
            },
          ),
        ],
        child: const PlechapApp(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Bon retour !'), findsOneWidget);
    expect(find.text('Pagne wax'), findsOneWidget);
    expect(find.textContaining('XOF'), findsOneWidget);
  });
}
