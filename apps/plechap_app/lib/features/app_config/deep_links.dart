import 'dart:async';

import 'package:app_links/app_links.dart';
import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';

/// Liens profonds (RF-MOB-05) : `plechap://…` et https ouvrent la route
/// correspondante dans go_router. Le chemin est poussé sans ses paramètres
/// d'hôte ; les query params sont conservés.
class DeepLinkHandler extends StatefulWidget {
  const DeepLinkHandler({super.key, required this.router, required this.child});

  final GoRouter router;
  final Widget child;

  @override
  State<DeepLinkHandler> createState() => _DeepLinkHandlerState();
}

class _DeepLinkHandlerState extends State<DeepLinkHandler> {
  StreamSubscription<Uri>? _sub;

  @override
  void initState() {
    super.initState();
    final links = AppLinks();
    _sub = links.uriLinkStream.listen(_onUri);
    links.getInitialLink().then((uri) {
      if (uri != null) _onUri(uri);
    });
  }

  void _onUri(Uri uri) {
    final path = uri.path.isEmpty ? '/' : uri.path;
    if (!mounted) return;
    widget.router.push(path);
  }

  @override
  void dispose() {
    _sub?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
