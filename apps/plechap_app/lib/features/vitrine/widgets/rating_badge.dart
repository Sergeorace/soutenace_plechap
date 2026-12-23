import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

/// Badge note moyenne + nombre d'avis (RF-EVA-03). Masqué si aucun avis.
class RatingBadge extends StatelessWidget {
  const RatingBadge({super.key, required this.data});

  /// Map contenant `note_moyenne` et `avis_count` (payload vitrine).
  final Map<String, dynamic> data;

  @override
  Widget build(BuildContext context) {
    final note = (data['note_moyenne'] as num?)?.toDouble();
    final count = (data['avis_count'] as num?)?.toInt() ?? 0;
    if (note == null || count == 0) {
      return const SizedBox.shrink();
    }
    return Semantics(
      label: 'Note $note/5, $count avis',
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.star, size: 16, color: PlechapColors.warning),
          const SizedBox(width: 4),
          Text(note.toStringAsFixed(1), style: Theme.of(context).textTheme.bodySmall),
          Text(' ($count)', style: Theme.of(context).textTheme.bodySmall),
        ],
      ),
    );
  }
}
