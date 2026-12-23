import 'package:file_selector/file_selector.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_bottom_nav.dart';
import '../vitrine/providers.dart' show categoriesProvider;
import 'providers.dart';

/// Liste des articles d'une boutique commerçant, par état (RF-ART-04).
class MyArticlesScreen extends ConsumerStatefulWidget {
  const MyArticlesScreen({super.key, required this.shopId});

  final String shopId;

  @override
  ConsumerState<MyArticlesScreen> createState() => _MyArticlesScreenState();
}

class _MyArticlesScreenState extends ConsumerState<MyArticlesScreen> {
  String? _etat;

  /// RF-ART-09 : import CSV (titre;prix;stock;description).
  Future<void> _importCsv(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    final file = await openFile(
      acceptedTypeGroups: const [
        XTypeGroup(label: 'csv', extensions: ['csv', 'txt']),
      ],
    );
    if (file == null) {
      return;
    }
    try {
      final bytes = await file.readAsBytes();
      final result = await ref
          .read(shopRepositoryProvider)
          .importArticles(widget.shopId, bytes, file.name);
      if (context.mounted) {
        final importes = result['importes'] ?? 0;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('$importes ${l10n.importCsvDone}')),
        );
        ref.invalidate(_articlesProvider);
      }
    } catch (_) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.errorGeneric)));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    ref.read(activeShopIdProvider.notifier).select(widget.shopId);
    final articlesAsync = ref.watch(_articlesProvider((widget.shopId, _etat)));

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      appBar: AppBar(
        title: Text(l10n.myArticles),
        actions: [
          // RF-ART-09 : import CSV titre;prix;stock.
          IconButton(
            icon: const Icon(Icons.upload_file_outlined),
            tooltip: l10n.importCsv,
            onPressed: () => _importCsv(context, ref, l10n),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () async {
          final created = await context.push<bool>(
            '/boutiques/${widget.shopId}/articles/nouveau',
          );
          if (created == true) ref.invalidate(_articlesProvider);
        },
        icon: const Icon(Icons.add),
        label: Text(l10n.newArticle),
      ),
      body: Column(
        children: [
          SizedBox(
            height: 48,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              children: [
                for (final (value, label) in [
                  (null, l10n.allCategories),
                  ('brouillon', l10n.stateDraft),
                  ('publie', l10n.statePublished),
                  ('masque', l10n.stateHidden),
                  ('epuise', l10n.stateSoldOut),
                  ('archive', l10n.stateArchived),
                ])
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(label),
                      selected: _etat == value,
                      onSelected: (_) => setState(() => _etat = value),
                    ),
                  ),
              ],
            ),
          ),
          Expanded(
            child: articlesAsync.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(child: Text(l10n.errorGeneric)),
              data: (page) {
                final articles = [
                  for (final a in page['articles'] as List? ?? const [])
                    Map<String, dynamic>.from(a as Map),
                ];
                if (articles.isEmpty) {
                  return Center(child: Text(l10n.noResults));
                }
                return ListView.separated(
                  padding: const EdgeInsets.all(12),
                  itemCount: articles.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 8),
                  itemBuilder: (_, i) {
                    final a = articles[i];
                    return Card(
                      child: ListTile(
                        leading: a['photo_url'] != null
                            ? ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: Image.network(
                                  a['photo_url'] as String,
                                  width: 48,
                                  height: 48,
                                  fit: BoxFit.cover,
                                ),
                              )
                            : Container(
                                width: 48,
                                height: 48,
                                decoration: BoxDecoration(
                                  color: PlechapColors.orangePale,
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: const Icon(Icons.image_outlined),
                              ),
                        title: Text(a['titre'] as String? ?? ''),
                        subtitle: Text(
                          '${_etatLabel(l10n, a['etat'] as String? ?? '')} · ${Format.money((a['prix'] as num?) ?? 0)}',
                        ),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () async {
                          final changed = await context.push<bool>(
                            '/articles/${a['id']}/edit',
                          );
                          if (changed == true) {
                            ref.invalidate(_articlesProvider);
                          }
                        },
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  String _etatLabel(AppLocalizations l10n, String etat) => switch (etat) {
    'brouillon' => l10n.stateDraft,
    'publie' => l10n.statePublished,
    'masque' => l10n.stateHidden,
    'epuise' => l10n.stateSoldOut,
    'archive' => l10n.stateArchived,
    _ => etat,
  };
}

final _articlesProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, (String, String?)>(
      (ref, args) =>
          ref.watch(shopRepositoryProvider).articles(args.$1, etat: args.$2),
    );

/// Création / édition d'article : infos, photos, variantes, stock, état.
class ArticleFormScreen extends ConsumerStatefulWidget {
  const ArticleFormScreen({super.key, required this.shopId, this.articleId});

  final String shopId;
  final String? articleId;

  @override
  ConsumerState<ArticleFormScreen> createState() => _ArticleFormScreenState();
}

class _ArticleFormScreenState extends ConsumerState<ArticleFormScreen> {
  final _form = GlobalKey<FormState>();
  final _titre = TextEditingController();
  final _description = TextEditingController();
  final _prix = TextEditingController();
  final _stock = TextEditingController();
  String? _categorieId;
  String _etatProduit = 'neuf';
  String _tailleColis = 'petit';
  bool _suiviStock = true;
  bool _saving = false;
  String? _error;
  List<String> _photos = [];
  List<Map<String, dynamic>> _variantes = [];
  final List<XFile> _pendingPhotos = [];

  bool get _isEdit => widget.articleId != null;

  @override
  void initState() {
    super.initState();
    if (_isEdit) {
      ref.read(_articleDetailProvider(widget.articleId!)).whenData(_fill);
    }
  }

  void _fill(Map<String, dynamic> a) {
    _titre.text = a['titre'] as String? ?? '';
    _description.text = a['description'] as String? ?? '';
    _prix.text = '${a['prix'] ?? ''}';
    _stock.text = '${a['stock'] ?? ''}';
    _categorieId = (a['categorie'] as Map?)?['id'] as String?;
    _etatProduit = a['etat_produit'] as String? ?? 'neuf';
    _tailleColis = a['taille_colis'] as String? ?? 'petit';
    _suiviStock = a['suivi_stock'] == true;
    _photos = [
      for (final p in a['photos'] as List? ?? const [])
        (p as Map)['url'] as String,
    ];
    _variantes = [
      for (final v in a['variantes'] as List? ?? const [])
        Map<String, dynamic>.from(v as Map),
    ];
  }

  @override
  void dispose() {
    _titre.dispose();
    _description.dispose();
    _prix.dispose();
    _stock.dispose();
    super.dispose();
  }

  Future<void> _pickPhotos() async {
    final l10n = AppLocalizations.of(context);
    // RF-MOB-07 : choix galerie / appareil photo, puis compression.
    final source = await showModalBottomSheet<String>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.photo_library_outlined),
              title: Text(l10n.chooseFromGallery),
              onTap: () => Navigator.pop(ctx, 'gallery'),
            ),
            ListTile(
              leading: const Icon(Icons.photo_camera_outlined),
              title: Text(l10n.takePhoto),
              onTap: () => Navigator.pop(ctx, 'camera'),
            ),
          ],
        ),
      ),
    );
    if (source == null || !mounted) return;

    final List<XFile> picked;
    if (source == 'camera') {
      final x = await ImagePicker().pickImage(
        source: ImageSource.camera,
        imageQuality: 90,
      );
      picked = x == null ? const [] : [x];
    } else {
      picked = await openFiles(
        acceptedTypeGroups: const [
          XTypeGroup(
            label: 'Images',
            extensions: ['jpg', 'jpeg', 'png', 'webp'],
          ),
        ],
      );
    }
    if (picked.isEmpty || !mounted) return;
    final total = _photos.length + _pendingPhotos.length + picked.length;
    if (total > 8) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(l10n.photosMax)));
      return;
    }
    final compressed = [for (final f in picked) await _compress(f)];
    if (mounted) setState(() => _pendingPhotos.addAll(compressed));
  }

  /// Réduit la photo avant upload (max ~1600 px, JPEG qualité 80 — RF-MOB-07).
  Future<XFile> _compress(XFile file) async {
    try {
      final bytes = await file.readAsBytes();
      final out = await FlutterImageCompress.compressWithList(
        bytes,
        quality: 80,
        minWidth: 1600,
        minHeight: 1600,
      );
      return XFile.fromData(out, name: file.name, mimeType: 'image/jpeg');
    } catch (_) {
      return file;
    }
  }

  Future<void> _submit() async {
    if (!(_form.currentState?.validate() ?? false) || _categorieId == null) {
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final repo = ref.read(shopRepositoryProvider);
      final payload = <String, dynamic>{
        'titre': _titre.text.trim(),
        'description': _description.text.trim().isEmpty
            ? null
            : _description.text.trim(),
        'prix': int.tryParse(_prix.text.trim()) ?? 0,
        'categorie_id': _categorieId,
        'etat_produit': _etatProduit,
        'taille_colis': _tailleColis,
        'suivi_stock': _suiviStock,
        if (_stock.text.trim().isNotEmpty)
          'stock': int.tryParse(_stock.text.trim()),
      };

      String articleId;
      if (_isEdit) {
        await repo.updateArticle(widget.articleId!, payload);
        articleId = widget.articleId!;
      } else {
        articleId =
            (await repo.createArticle(widget.shopId, payload))['id'] as String;
      }

      // Upload des photos en attente.
      if (_pendingPhotos.isNotEmpty) {
        final files = [
          for (final f in _pendingPhotos)
            (bytes: await f.readAsBytes(), filename: f.name),
        ];
        await repo.addPhotos(articleId, files);
      }

      if (mounted) context.pop(true);
    } on Failure catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final categories = ref.watch(_categoriesProvider).value ?? const [];
    final racines = categories.where((c) => c['parent_id'] == null).toList();

    return Scaffold(
      appBar: AppBar(title: Text(_isEdit ? l10n.editArticle : l10n.newArticle)),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            TextFormField(
              controller: _titre,
              decoration: InputDecoration(labelText: l10n.titleLabel),
              validator: (v) => (v == null || v.trim().isEmpty) ? ' ' : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _description,
              decoration: InputDecoration(labelText: l10n.descriptionLabel),
              maxLines: 4,
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _prix,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: l10n.priceLabel),
                    validator: (v) =>
                        (int.tryParse(v ?? '') ?? -1) < 0 ? ' ' : null,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TextFormField(
                    controller: _stock,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: l10n.stockLabel),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _categorieId,
              decoration: InputDecoration(labelText: l10n.categoryLabel),
              items: [
                for (final c in racines)
                  DropdownMenuItem(
                    value: c['id'] as String,
                    child: Text(c['nom'] as String? ?? ''),
                  ),
                for (final c in categories.where((c) => c['parent_id'] != null))
                  DropdownMenuItem(
                    value: c['id'] as String,
                    child: Text('— ${c['nom']}'),
                  ),
              ],
              onChanged: (v) => setState(() => _categorieId = v),
              validator: (v) => v == null ? ' ' : null,
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _etatProduit,
                    decoration: InputDecoration(labelText: l10n.conditionLabel),
                    items: [
                      DropdownMenuItem(
                        value: 'neuf',
                        child: Text(l10n.conditionNew),
                      ),
                      DropdownMenuItem(
                        value: 'occasion',
                        child: Text(l10n.conditionUsed),
                      ),
                    ],
                    onChanged: (v) =>
                        setState(() => _etatProduit = v ?? 'neuf'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _tailleColis,
                    decoration: InputDecoration(labelText: l10n.sizeLabel),
                    items: [
                      DropdownMenuItem(
                        value: 'petit',
                        child: Text(l10n.sizeSmall),
                      ),
                      DropdownMenuItem(
                        value: 'moyen',
                        child: Text(l10n.sizeMedium),
                      ),
                      DropdownMenuItem(
                        value: 'volumineux',
                        child: Text(l10n.sizeLarge),
                      ),
                      DropdownMenuItem(
                        value: 'fragile',
                        child: Text(l10n.sizeFragile),
                      ),
                    ],
                    onChanged: (v) =>
                        setState(() => _tailleColis = v ?? 'petit'),
                  ),
                ),
              ],
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: Text(l10n.stockLabel),
              subtitle: const Text('Suivi de stock'),
              value: _suiviStock,
              onChanged: (v) => setState(() => _suiviStock = v),
            ),
            const SizedBox(height: 8),
            Text(l10n.addPhoto, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final url in _photos)
                  Stack(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: Image.network(
                          url,
                          width: 72,
                          height: 72,
                          fit: BoxFit.cover,
                        ),
                      ),
                    ],
                  ),
                for (var i = 0; i < _pendingPhotos.length; i++)
                  Container(
                    width: 72,
                    height: 72,
                    decoration: BoxDecoration(
                      color: PlechapColors.orangePale,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(
                      Icons.hourglass_top,
                      color: PlechapColors.orange,
                    ),
                  ),
                IconButton.filledTonal(
                  onPressed: _photos.length + _pendingPhotos.length >= 8
                      ? null
                      : _pickPhotos,
                  icon: const Icon(Icons.add_a_photo_outlined),
                ),
              ],
            ),
            Text(l10n.photosMax, style: Theme.of(context).textTheme.bodySmall),
            if (_isEdit && _variantes.isNotEmpty) ...[
              const SizedBox(height: 16),
              Text(
                l10n.variants,
                style: Theme.of(context).textTheme.titleLarge,
              ),
              for (final v in _variantes)
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  title: Text(v['libelle'] as String? ?? ''),
                  trailing: Text(Format.money((v['prix'] as num?) ?? 0)),
                ),
            ],
            if (_error != null) ...[
              const SizedBox(height: 12),
              Text(_error!, style: TextStyle(color: PlechapColors.danger)),
            ],
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _saving ? null : _submit,
              child: _saving
                  ? const SizedBox(
                      height: 20,
                      width: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(l10n.save),
            ),
          ],
        ),
      ),
    );
  }
}

final _categoriesProvider = FutureProvider.autoDispose<List<dynamic>>(
  (ref) => ref.watch(categoriesProvider.future),
);

final _articleDetailProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, String>(
      (ref, id) => ref.watch(shopRepositoryProvider).article(id),
    );
