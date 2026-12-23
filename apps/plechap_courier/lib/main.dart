import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

/// Pléchap Livreur — coquille initiale.
///
/// L'espace livreur (missions, suivi GPS, caisse, preuves de remise)
/// est aujourd'hui intégré à `plechap_app` (`features/delivery`).
/// Cette application dédiée reprendra ces fonctionnalités lors du
/// split des applications (cf. docs/DECISIONS.md T9).
void main() {
  runApp(const PlechapCourierApp());
}

class PlechapCourierApp extends StatelessWidget {
  const PlechapCourierApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Pléchap Livreur',
      debugShowCheckedModeBanner: false,
      theme: PlechapTheme.light(),
      home: const _ShellScreen(),
    );
  }
}

class _ShellScreen extends StatelessWidget {
  const _ShellScreen();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: PlechapColors.cream,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  width: 88,
                  height: 88,
                  decoration: const BoxDecoration(
                    color: PlechapColors.orange,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.delivery_dining,
                    color: PlechapColors.white,
                    size: 44,
                  ),
                ),
                const SizedBox(height: 24),
                Text(
                  'Pléchap Livreur',
                  style: Theme.of(context).textTheme.headlineMedium,
                ),
                const SizedBox(height: 12),
                Text(
                  'Livrez les commandes des commerçants togolais, '
                  'suivez vos gains et votre caisse en temps réel.',
                  textAlign: TextAlign.center,
                  style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                        color: PlechapColors.muted,
                      ),
                ),
                const SizedBox(height: 32),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        const Icon(Icons.info_outline,
                            color: PlechapColors.info),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            'Espace livreur disponible dans l\'application '
                            'Pléchap. Cette application dédiée arrive prochainement.',
                            style: Theme.of(context).textTheme.bodyMedium,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
