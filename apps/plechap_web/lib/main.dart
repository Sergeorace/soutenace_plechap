import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:url_launcher/url_launcher.dart';

const _apiBase = String.fromEnvironment(
  'PLECHAP_API_URL',
  defaultValue: 'http://localhost:8000/api/v1',
);
const _webBase = String.fromEnvironment(
  'PLECHAP_WEB_URL',
  defaultValue: 'http://localhost:8000',
);
const _appUrl = String.fromEnvironment(
  'PLECHAP_APP_URL',
  defaultValue: 'http://localhost:7357',
);

void main() {
  runApp(const PlechapSiteApp());
}

class PlechapSiteApp extends StatelessWidget {
  const PlechapSiteApp({super.key, this.apiClient});

  final ApiClient? apiClient;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Pléchap — La marketplace du Togo',
      debugShowCheckedModeBanner: false,
      theme: PlechapTheme.light(),
      home: VitrinePage(apiClient: apiClient),
    );
  }
}

/// Vitrine publique (maquette « Vitrine publique ») : catalogue, boutiques,
/// livreurs et suivi — données réelles de `/vitrine/*`.
class VitrinePage extends StatefulWidget {
  const VitrinePage({super.key, this.apiClient});

  /// Client API injectable (tests) ; `null` → client par défaut.
  final ApiClient? apiClient;

  @override
  State<VitrinePage> createState() => _VitrinePageState();
}

class _VitrinePageState extends State<VitrinePage> {
  late final ApiClient _api;

  Map<String, dynamic>? _home;
  List<dynamic> _categories = const [];
  List<dynamic> _livreurs = const [];
  List<dynamic> _articles = const [];
  List<Map<String, String>> _faqItems = const [];
  String _aboutTitle = '';
  String _aboutContent = '';
  String? _categorieId;
  String _query = '';
  bool _loading = true;
  String? _error;

  final _faqKey = GlobalKey();
  final _aboutKey = GlobalKey();

  @override
  void initState() {
    super.initState();
    _api = widget.apiClient ?? ApiClient(baseUrl: _apiBase);
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        _api.get('/vitrine/home'),
        _api.get('/vitrine/couriers'),
        _api.get('/vitrine/articles', query: {
          if (_query.isNotEmpty) 'q': _query,
          if (_categorieId != null) 'categorie_id': _categorieId,
        }),
        _api.get('/vitrine/pages/faq'),
        _api.get('/vitrine/pages/a-propos'),
      ]);
      if (!mounted) return;
      final home = results[0] as Map;
      setState(() {
        _home = Map<String, dynamic>.from(home);
        _categories = List<dynamic>.from(home['categories'] as List? ?? const []);
        _livreurs = List<dynamic>.from((results[1] as Map)['livreurs'] as List? ?? const []);
        _articles = List<dynamic>.from((results[2] as Map)['data'] as List? ?? const []);
        _faqItems = _parseFaq((results[3] as Map)['page']?['contenu']?.toString() ?? '');
        _aboutTitle = (results[4] as Map)['page']?['titre']?.toString() ?? 'À propos de Pléchap';
        _aboutContent = (results[4] as Map)['page']?['contenu']?.toString() ?? '';
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = 'Impossible de charger la vitrine. Vérifiez que l\u2019API est démarrée.';
      });
    }
  }

  void _search(String q) {
    _query = q.trim();
    _load();
  }

  void _pickCategory(String? id) {
    _categorieId = id;
    _load();
  }

  /// Le contenu FAQ est un texte « Question ? Réponse » séparé par lignes vides.
  List<Map<String, String>> _parseFaq(String contenu) {
    final items = <Map<String, String>>[];
    for (final block in contenu.split(RegExp(r'\n\s*\n'))) {
      final text = block.trim();
      if (text.isEmpty) continue;
      final qEnd = text.indexOf('?');
      if (qEnd < 0) {
        items.add({'q': text, 'r': ''});
      } else {
        items.add({'q': text.substring(0, qEnd + 1), 'r': text.substring(qEnd + 1).trim()});
      }
    }
    return items;
  }

  void _scrollTo(GlobalKey key) {
    final ctx = key.currentContext;
    if (ctx != null) {
      Scrollable.ensureVisible(ctx, duration: const Duration(milliseconds: 400), curve: Curves.easeInOut);
    }
  }

  void _openApp([String path = '/login']) {
    launchUrl(Uri.parse('$_appUrl$path'), mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: PlechapColors.white,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1280),
          child: CustomScrollView(
            slivers: [
              SliverToBoxAdapter(child: _buildHeader(context)),
              SliverToBoxAdapter(child: _buildHero(context)),
              SliverToBoxAdapter(child: _buildCatalog(context)),
              SliverToBoxAdapter(child: _buildBoutiquesLivreurs(context)),
              SliverToBoxAdapter(child: _buildCta(context)),
              SliverToBoxAdapter(child: _buildFaq(context)),
              SliverToBoxAdapter(child: _buildAbout(context)),
              const SliverToBoxAdapter(child: _Footer()),
            ],
          ),
        ),
      ),
    );
  }

  // ---------------------------------------------------------------- Header

  Widget _buildHeader(BuildContext context) {
    return Container(
      color: PlechapColors.white,
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 16),
      child: LayoutBuilder(
        builder: (context, c) {
          final compact = c.maxWidth < 900;
          return Row(
            children: [
              const Icon(Icons.storefront, color: PlechapColors.orange, size: 32),
              const SizedBox(width: 10),
              Text('Pléchap', style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
              const Spacer(),
              if (!compact) ...[
                _navLink('FAQ', () => _scrollTo(_faqKey)),
                _navLink('À propos', () => _scrollTo(_aboutKey)),
                const SizedBox(width: 16),
              ],
              ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 160),
                child: OutlinedButton(
                  onPressed: () => _openApp('/login'),
                  child: const Text('Connexion'),
                ),
              ),
              const SizedBox(width: 10),
              ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 160),
                child: FilledButton(
                  onPressed: () => _openApp('/login'),
                  style: FilledButton.styleFrom(backgroundColor: PlechapColors.orange),
                  child: const Text('Inscription'),
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _navLink(String label, VoidCallback onTap) {
    return Padding(
      padding: const EdgeInsets.only(left: 24),
      child: InkWell(
        onTap: onTap,
        child: Text(label, style: const TextStyle(fontSize: 14)),
      ),
    );
  }

  // ----------------------------------------------------------------- Hero

  Widget _buildHero(BuildContext context) {
    final searchCtrl = TextEditingController(text: _query);
    final trackCtrl = TextEditingController();
    return Container(
      width: double.infinity,
      color: const Color(0xFF111111),
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 72),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 760),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'La vente locale,\nlivrée en confiance.',
                style: Theme.of(context).textTheme.displayMedium?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w800,
                  height: 1.15,
                ),
              ),
              const SizedBox(height: 16),
              Text(
                'Trouvez des produits de boutiques de tout le Togo, payez sans risque et suivez votre colis en direct.',
                style: Theme.of(context).textTheme.titleMedium?.copyWith(color: const Color(0xFFE5E5E5), height: 1.5),
              ),
              const SizedBox(height: 28),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: searchCtrl,
                      onSubmitted: _search,
                      style: const TextStyle(color: PlechapColors.black),
                      decoration: InputDecoration(
                        hintText: 'Rechercher un produit ou une boutique',
                        hintStyle: TextStyle(color: Colors.black.withValues(alpha: .45)),
                        prefixIcon: const Icon(Icons.search, color: Colors.black54),
                        filled: true,
                        fillColor: Colors.white,
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                        contentPadding: const EdgeInsets.symmetric(vertical: 18),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 200),
                    child: FilledButton(
                      onPressed: () => _search(searchCtrl.text),
                      style: FilledButton.styleFrom(
                        backgroundColor: PlechapColors.orange,
                        padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 22),
                      ),
                      child: const Text('Rechercher', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  SizedBox(
                    width: 320,
                    child: TextField(
                      controller: trackCtrl,
                      style: const TextStyle(color: PlechapColors.black),
                      decoration: InputDecoration(
                        hintText: 'Numéro de suivi, ex. PLC-7F3K',
                        hintStyle: TextStyle(color: Colors.black.withValues(alpha: .45)),
                        prefixIcon: const Icon(Icons.my_location, color: Colors.black54, size: 20),
                        filled: true,
                        fillColor: Colors.white,
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                        contentPadding: const EdgeInsets.symmetric(vertical: 16),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 260),
                    child: OutlinedButton(
                      onPressed: () {
                        final n = trackCtrl.text.trim();
                        if (n.isNotEmpty) {
                          // Page de suivi publique servie par le backend Laravel.
                          launchUrl(Uri.parse('$_webBase/suivi/${Uri.encodeComponent(n)}'),
                              mode: LaunchMode.externalApplication);
                        }
                      },
                      style: OutlinedButton.styleFrom(
                        foregroundColor: Colors.white,
                        side: const BorderSide(color: Colors.white),
                        padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
                      ),
                      child: const Text('Suivre mon colis'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  // --------------------------------------------------------------- Catalog

  Widget _buildCatalog(BuildContext context) {
    return Container(
      width: double.infinity,
      color: const Color(0xFFF4F4F4),
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 40),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1280),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Wrap(
                spacing: 10,
                runSpacing: 10,
                children: [
                  _chip('Tout', _categorieId == null, () => _pickCategory(null)),
                  for (final c in _categories)
                    _chip(
                      c['nom']?.toString() ?? '',
                      _categorieId == c['id'],
                      () => _pickCategory(c['id'] as String?),
                    ),
                ],
              ),
              const SizedBox(height: 22),
              Text('Produits à la une', style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
              const SizedBox(height: 16),
              if (_loading)
                const Padding(padding: EdgeInsets.all(48), child: Center(child: CircularProgressIndicator()))
              else if (_error != null)
                Padding(padding: const EdgeInsets.all(24), child: Text(_error!, style: const TextStyle(color: PlechapColors.danger)))
              else if (_articles.isEmpty)
                const Padding(padding: EdgeInsets.all(24), child: Text('Aucun article pour le moment.'))
              else
                LayoutBuilder(
                  builder: (context, c) {
                    final cols = c.maxWidth > 1000 ? 4 : (c.maxWidth > 640 ? 3 : 2);
                    return GridView.count(
                      crossAxisCount: cols,
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      mainAxisSpacing: 18,
                      crossAxisSpacing: 18,
                      childAspectRatio: 0.72,
                      children: [for (final a in _articles) _articleCard(a)],
                    );
                  },
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _chip(String label, bool selected, VoidCallback onTap) {
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) => onTap(),
      selectedColor: PlechapColors.orange,
      labelStyle: TextStyle(color: selected ? Colors.white : PlechapColors.black, fontWeight: FontWeight.w600),
      backgroundColor: Colors.white,
      side: BorderSide(color: PlechapColors.black.withValues(alpha: .1)),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
    );
  }

  Widget _articleCard(dynamic a) {
    final map = a as Map;
    final photo = map['photo_url'] as String?;
    final boutique = map['boutique'] as Map?;
    return Card(
      clipBehavior: Clip.antiAlias,
      elevation: 0,
      color: Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12), side: BorderSide(color: PlechapColors.black.withValues(alpha: .06))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: photo != null && photo.isNotEmpty
                ? Image.network(photo, fit: BoxFit.cover, width: double.infinity, errorBuilder: (_, _, _) => _photoPlaceholder())
                : _photoPlaceholder(),
          ),
          Padding(
            padding: const EdgeInsets.all(10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(map['titre']?.toString() ?? '', maxLines: 1, overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                Text(boutique?['nom']?.toString() ?? '', maxLines: 1, overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 12, color: Colors.black.withValues(alpha: .55))),
                const SizedBox(height: 4),
                Text(_prix(map['prix'], map['devise']),
                    style: const TextStyle(color: Color(0xFFC2410C), fontWeight: FontWeight.w700, fontSize: 13)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _photoPlaceholder() {
    return Container(
      width: double.infinity,
      color: const Color(0xFFEDEDEA),
      child: const Icon(Icons.image_outlined, color: Colors.black26, size: 40),
    );
  }

  String _prix(dynamic prix, dynamic devise) {
    final n = (prix is num) ? prix.toInt() : int.tryParse('$prix') ?? 0;
    final s = n.toString().replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (_) => ' ');
    return '$s ${devise ?? 'FCFA'}';
  }

  // ------------------------------------------------- Boutiques & livreurs

  Widget _buildBoutiquesLivreurs(BuildContext context) {
    final boutiques = (_home?['boutiques'] as List? ?? const []);
    return Container(
      width: double.infinity,
      color: Colors.white,
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 40),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1280),
          child: LayoutBuilder(
            builder: (context, c) {
              final twoCols = c.maxWidth > 800;
              final boutiquesCol = _boutiquesCol(boutiques);
              final livreursCol = _livreursCol();
              if (!twoCols) {
                return Column(children: [boutiquesCol, const SizedBox(height: 36), livreursCol]);
              }
              return Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(child: boutiquesCol),
                  const SizedBox(width: 40),
                  Expanded(child: livreursCol),
                ],
              );
            },
          ),
        ),
      ),
    );
  }

  Widget _boutiquesCol(List<dynamic> boutiques) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text('Boutiques', style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
        const SizedBox(height: 14),
        if (boutiques.isEmpty)
          Text('Aucune boutique pour le moment.', style: TextStyle(color: Colors.black.withValues(alpha: .55)))
        else
          Wrap(
            spacing: 14,
            runSpacing: 14,
            children: [
              for (final b in boutiques.take(4))
                SizedBox(
                  width: 260,
                  child: Card(
                    elevation: 0,
                    color: const Color(0xFFF4F4F4),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(8),
                            child: (b['logo_url'] as String?)?.isNotEmpty == true
                                ? Image.network(b['logo_url'], height: 80, width: double.infinity, fit: BoxFit.cover,
                                    errorBuilder: (_, _, _) => _miniPlaceholder())
                                : _miniPlaceholder(),
                          ),
                          const SizedBox(height: 10),
                          Text(b['nom']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w700)),
                          Text('${b['adresse_retrait'] ?? ''}',
                              style: TextStyle(fontSize: 12, color: Colors.black.withValues(alpha: .55))),
                          const SizedBox(height: 6),
                          if (b['verifiee'] == true)
                            const _Badge('Boutique vérifiée', PlechapColors.success),
                        ],
                      ),
                    ),
                  ),
                ),
            ],
          ),
      ],
    );
  }

  Widget _miniPlaceholder() {
    return Container(height: 80, width: double.infinity, color: const Color(0xFFE4E4E2),
        child: const Icon(Icons.storefront_outlined, color: Colors.black26));
  }

  Widget _livreursCol() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text('Livreurs disponibles', style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
        const SizedBox(height: 14),
        if (_livreurs.isEmpty)
          Text('Aucun livreur en ligne pour le moment.', style: TextStyle(color: Colors.black.withValues(alpha: .55)))
        else
          for (final l in _livreurs.take(6))
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Card(
                elevation: 0,
                color: const Color(0xFFF4F4F4),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  child: Row(
                    children: [
                      CircleAvatar(
                        backgroundColor: const Color(0xFF111111),
                        child: Text(
                          (l['prenom']?.toString() ?? '?').substring(0, 1).toUpperCase(),
                          style: const TextStyle(color: Colors.white),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(l['prenom']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                            Text('${l['vehicule'] ?? ''}${(l['note_moyenne'] != null) ? ' · ★ ${l['note_moyenne']}' : ''}',
                                style: TextStyle(fontSize: 12, color: Colors.black.withValues(alpha: .55))),
                          ],
                        ),
                      ),
                      const _Badge('En ligne', PlechapColors.success),
                    ],
                  ),
                ),
              ),
            ),
      ],
    );
  }

  // ------------------------------------------------------------------- CTA

  Widget _buildCta(BuildContext context) {
    return Container(
      width: double.infinity,
      color: const Color(0xFF111111),
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 44),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1280),
          child: LayoutBuilder(
            builder: (context, c) {
              final row = c.maxWidth > 800;
              final text = Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Vendez ou livrez avec Pléchap',
                      style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Colors.white, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 6),
                  Text('Boutique prête en quelques minutes, 30 jours d\u2019essai gratuit.',
                      style: TextStyle(color: const Color(0xFFE5E5E5), fontSize: 15)),
                ],
              );
              final buttons = ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 460),
                child: Wrap(
                  spacing: 12,
                  children: [
                    ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 260),
                      child: FilledButton(onPressed: () {}, style: FilledButton.styleFrom(backgroundColor: PlechapColors.orange, padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 16)), child: const Text('Devenir commerçant')),
                    ),
                    ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 260),
                      child: OutlinedButton(onPressed: () {}, style: OutlinedButton.styleFrom(foregroundColor: Colors.white, side: const BorderSide(color: Colors.white), padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 16)), child: const Text('Devenir livreur')),
                    ),
                  ],
                ),
              );
              if (!row) return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [text, const SizedBox(height: 20), buttons]);
              return Row(children: [Expanded(child: text), buttons]);
            },
          ),
        ),
      ),
    );
  }

  // ------------------------------------------------------------------- FAQ

  Widget _buildFaq(BuildContext context) {
    return Container(
      key: _faqKey,
      width: double.infinity,
      color: const Color(0xFFF4F4F4),
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 48),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 860),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Questions fréquentes',
                  style: Theme.of(context).textTheme.headlineMedium?.copyWith(fontWeight: FontWeight.w800)),
              const SizedBox(height: 24),
              if (_faqItems.isEmpty)
                Text('Aucune question pour le moment.', style: TextStyle(color: Colors.black.withValues(alpha: .55)))
              else
                for (final item in _faqItems)
                  Card(
                    elevation: 0,
                    color: Colors.white,
                    margin: const EdgeInsets.only(bottom: 12),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                      side: BorderSide(color: PlechapColors.black.withValues(alpha: .06)),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(item['q'] ?? '', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                          if ((item['r'] ?? '').isNotEmpty) ...[
                            const SizedBox(height: 6),
                            Text(item['r']!, style: TextStyle(color: Colors.black.withValues(alpha: .65), height: 1.5)),
                          ],
                        ],
                      ),
                    ),
                  ),
            ],
          ),
        ),
      ),
    );
  }

  // --------------------------------------------------------------- À propos

  Widget _buildAbout(BuildContext context) {
    return Container(
      key: _aboutKey,
      width: double.infinity,
      color: Colors.white,
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 48),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 860),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(_aboutTitle,
                  style: Theme.of(context).textTheme.headlineMedium?.copyWith(fontWeight: FontWeight.w800)),
              const SizedBox(height: 16),
              Text(
                _aboutContent.replaceAll('\n', '\n\n'),
                style: TextStyle(color: Colors.black.withValues(alpha: .7), fontSize: 15, height: 1.6),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  const _Badge(this.label, this.color);

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: .12),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(label, style: TextStyle(color: color, fontSize: 11, fontWeight: FontWeight.w700)),
    );
  }
}

class _Footer extends StatelessWidget {
  const _Footer();

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: const Color(0xFF111111),
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 22),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1280),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Flexible(child: Text('© Pléchap · À propos · FAQ · Tarifs de livraison · Contact',
                  style: TextStyle(color: Color(0xFFD4D4D4), fontSize: 13))),
              Text('Conditions · Confidentialité', style: TextStyle(color: Color(0xFFD4D4D4), fontSize: 13)),
            ],
          ),
        ),
      ),
    );
  }
}
