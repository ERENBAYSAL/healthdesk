import 'dart:ui';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../core/theme.dart';

class GlassBarItem {
  const GlassBarItem({required this.icon, required this.selectedIcon, required this.label});

  final IconData icon;
  final IconData selectedIcon;
  final String label;
}

/// Sayfanın üstünde duran cam alt menü: sekmeler tek şeritte, ana işlem yanındaki yuvarlak düğmede.
/// Sekmeler dokunarak ya da parmak şeritte kaydırılarak değişir.
class GlassBar extends StatefulWidget {
  const GlassBar({
    super.key,
    required this.items,
    required this.selected,
    required this.onSelected,
    required this.actionIcon,
    required this.actionLabel,
    required this.onAction,
  });

  final List<GlassBarItem> items;
  final int selected;
  final ValueChanged<int> onSelected;
  final IconData actionIcon;
  final String actionLabel;
  final VoidCallback onAction;

  static const double height = 64;

  @override
  State<GlassBar> createState() => _GlassBarState();
}

class _GlassBarState extends State<GlassBar> {
  /// Parmak şeritteyken altında olduğu sekme.
  int? _dragged;

  int get _shown => _dragged ?? widget.selected;

  void _select(int index) {
    if (index == widget.selected) return;
    HapticFeedback.selectionClick();
    widget.onSelected(index);
  }

  void _drag(double x, double width) {
    var index = (x / width * widget.items.length).floor().clamp(0, widget.items.length - 1);
    if (Directionality.of(context) == TextDirection.rtl) index = widget.items.length - 1 - index;
    if (index == _shown) return;
    HapticFeedback.selectionClick();
    setState(() => _dragged = index);
  }

  void _drop() {
    final index = _dragged;
    setState(() => _dragged = null);
    if (index != null && index != widget.selected) widget.onSelected(index);
  }

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;
    final dark = Theme.of(context).brightness == Brightness.dark;
    final inset = MediaQuery.viewPaddingOf(context).bottom;
    // iPhone'da şerit, alttaki çizginin hemen üstüne iner; Android'in gezinme düğmelerinin üstüne binmez.
    final bottom = defaultTargetPlatform == TargetPlatform.iOS ? (inset - 12).clamp(12.0, 60.0) : inset + 12;

    return MediaQuery.withClampedTextScaling(
      maxScaleFactor: 1.15,
      child: DecoratedBox(
        // Arkadan geçen yazılar menüye yaklaştıkça soluklaşır.
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [hd.page.withValues(alpha: 0), hd.page.withValues(alpha: 0.85)],
          ),
        ),
        child: Padding(
          padding: EdgeInsets.fromLTRB(16, 14, 16, bottom),
          child: Row(
            children: [
              Expanded(
                child: _Glass(
                  child: LayoutBuilder(
                    builder: (context, box) => GestureDetector(
                      onHorizontalDragUpdate: (details) => _drag(details.localPosition.dx, box.maxWidth),
                      onHorizontalDragEnd: (_) => _drop(),
                      onHorizontalDragCancel: _drop,
                      child: Stack(
                        children: [
                          AnimatedAlign(
                            duration: MediaQuery.disableAnimationsOf(context) ? Duration.zero : const Duration(milliseconds: 320),
                            curve: Curves.easeOutBack,
                            alignment: AlignmentDirectional(-1 + 2 * _shown / (widget.items.length - 1), 0),
                            child: FractionallySizedBox(
                              widthFactor: 1 / widget.items.length,
                              heightFactor: 1,
                              child: Padding(
                                padding: const EdgeInsets.all(5),
                                child: DecoratedBox(
                                  decoration: BoxDecoration(
                                    color: dark ? Colors.white.withValues(alpha: 0.14) : const Color(0xFF0A3AA8).withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(GlassBar.height / 2),
                                  ),
                                ),
                              ),
                            ),
                          ),
                          Row(
                            children: [
                              for (final (index, item) in widget.items.indexed)
                                Expanded(
                                  child: _Tab(key: Key('tab_$index'), item: item, selected: index == _shown, onTap: () => _select(index)),
                                ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              SizedBox(
                width: GlassBar.height,
                child: _Glass(
                  child: Semantics(
                    button: true,
                    label: widget.actionLabel,
                    child: Material(
                      type: MaterialType.transparency,
                      child: InkWell(
                        key: const Key('bar_action'),
                        customBorder: const CircleBorder(),
                        onTap: widget.onAction,
                        child: Center(child: Icon(widget.actionIcon, size: 30, color: hd.blue)),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Tab extends StatelessWidget {
  const _Tab({super.key, required this.item, required this.selected, required this.onTap});

  final GlassBarItem item;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = selected ? context.hd.blue : context.hd.ink;

    return Semantics(
      button: true,
      selected: selected,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(selected ? item.selectedIcon : item.icon, size: 26, color: color),
              const SizedBox(height: 2),
              FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(
                  item.label,
                  maxLines: 1,
                  style: TextStyle(fontSize: 11, height: 1.2, letterSpacing: -0.1, fontWeight: selected ? FontWeight.w700 : FontWeight.w400, color: color),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Arkasını bulanık gösteren cam yüzey.
class _Glass extends StatelessWidget {
  const _Glass({required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final radius = BorderRadius.circular(GlassBar.height / 2);

    return DecoratedBox(
      decoration: BoxDecoration(
        borderRadius: radius,
        boxShadow: [BoxShadow(color: Color.fromRGBO(4, 18, 48, dark ? 0.45 : 0.16), blurRadius: 28, offset: const Offset(0, 10))],
      ),
      child: ClipRRect(
        borderRadius: radius,
        child: BackdropFilter(
          filter: ImageFilter.blur(sigmaX: 22, sigmaY: 22),
          child: Container(
            height: GlassBar.height,
            foregroundDecoration: BoxDecoration(
              borderRadius: radius,
              border: Border.all(color: Colors.white.withValues(alpha: dark ? 0.16 : 0.85)),
            ),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: dark
                    ? const [Color(0xA62A3A57), Color(0x8C14223B)]
                    : const [Color(0xC7FFFFFF), Color(0x99F3F7FE)],
              ),
            ),
            child: child,
          ),
        ),
      ),
    );
  }
}
