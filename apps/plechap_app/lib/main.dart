import 'package:material_ui/material_ui.dart';
import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter_localizations/flutter_localizations.dart'
    hide GlobalMaterialLocalizations, GlobalCupertinoLocalizations;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'features/auth/auth_controller.dart';
import 'features/auth/login_screen.dart';

void main() {
  runApp(const ProviderScope(child: PlechapApp()));
}

class PlechapApp extends ConsumerWidget {
  const PlechapApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = GoRouter(
      initialLocation: '/login',
      routes: [
        GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
        GoRoute(path: '/home', builder: (_, _) => const HomeScreen()),
      ],
      redirect: (context, state) {
        final auth = ref.read(authControllerProvider);
        final onLogin = state.matchedLocation == '/login';
        if (auth.isAuthenticated && onLogin) return '/home';
        if (!auth.isAuthenticated && !onLogin) return '/login';
        return null;
      },
    );

    return MaterialApp.router(
      title: 'Pléchap',
      debugShowCheckedModeBanner: false,
      theme: PlechapTheme.light(),
      darkTheme: PlechapTheme.dark(),
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      supportedLocales: AppLocalizations.supportedLocales,
      locale: const Locale('fr'),
      routerConfig: router,
    );
  }
}

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final auth = ref.watch(authControllerProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.homeTitle)),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(auth.user?.telephone ?? '', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 24),
            FilledButton.tonal(
              onPressed: () => ref.read(authControllerProvider.notifier).logout(),
              child: Text(l10n.logout),
            ),
          ],
        ),
      ),
    );
  }
}
