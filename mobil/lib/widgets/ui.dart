import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/api_client.dart';
import '../core/errors.dart';
import '../core/l10n.dart';
import '../core/theme.dart';
import 'error_banner.dart';

/// Beyaz, yumuşak köşeli kart.
class HdCard extends StatelessWidget {
  const HdCard({super.key, required this.child, this.onTap, this.padding = const EdgeInsets.all(20)});

  final Widget child;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    final radius = BorderRadius.circular(26);

    return Material(
      color: context.hd.card,
      shape: RoundedRectangleBorder(borderRadius: radius, side: BorderSide(color: context.hd.line)),
      clipBehavior: Clip.antiAlias,
      child: InkWell(onTap: onTap, child: Padding(padding: padding, child: child)),
    );
  }
}

/// Mavi geçişli ana kart; içindeki yazılar beyazdır.
class HdHero extends StatelessWidget {
  const HdHero({super.key, required this.child, this.onTap, this.padding = const EdgeInsets.all(22), this.gradient = hdGradient});

  final Widget child;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry padding;
  final Gradient gradient;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.transparent,
      child: Ink(
        decoration: BoxDecoration(gradient: gradient, borderRadius: BorderRadius.circular(28)),
        child: InkWell(
          borderRadius: BorderRadius.circular(28),
          onTap: onTap,
          child: DefaultTextStyle.merge(
            style: const TextStyle(color: Colors.white),
            child: Padding(padding: padding, child: child),
          ),
        ),
      ),
    );
  }
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 26, bottom: 12),
      child: Row(
        children: [
          Expanded(
            child: Text(text, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
          ),
          if (action != null) TextButton(onPressed: onAction, child: Text(action!)),
        ],
      ),
    );
  }
}

/// Açık mavi kare içinde simge.
class IconTile extends StatelessWidget {
  const IconTile(this.icon, {super.key, this.size = 46, this.color, this.background});

  final IconData icon;
  final double size;
  final Color? color;
  final Color? background;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(color: background ?? context.hd.wash, borderRadius: BorderRadius.circular(size * 0.33)),
      child: Icon(icon, size: size * 0.5, color: color ?? context.hd.blue),
    );
  }
}

/// Fotoğraf; yoksa ya da yüklenemezse adın baş harfleri.
class HdAvatar extends StatelessWidget {
  const HdAvatar({super.key, required this.name, this.photoUrl, this.size = 52});

  final String name;
  final String? photoUrl;
  final double size;

  String get _initials {
    final words = name.replaceFirst(RegExp(r'^Dr\.\s*'), '').trim().split(RegExp(r'\s+')).where((word) => word.isNotEmpty).toList();
    if (words.isEmpty) return '?';
    final last = words.length > 1 ? words.last.characters.first : '';
    return (words.first.characters.first + last).toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final fallback = ColoredBox(
      color: context.hd.wash,
      child: Center(
        child: Text(_initials, style: TextStyle(color: context.hd.blue, fontWeight: FontWeight.w700, fontSize: size * 0.34)),
      ),
    );

    return ExcludeSemantics(
      child: ClipOval(
        child: SizedBox(
          width: size,
          height: size,
          child: photoUrl == null
              ? fallback
              : CachedNetworkImage(
                  imageUrl: photoUrl!,
                  fit: BoxFit.cover,
                  alignment: Alignment.topCenter,
                  placeholder: (_, _) => fallback,
                  errorWidget: (_, _, _) => fallback,
                ),
        ),
      ),
    );
  }
}

enum PillTone { blue, green, orange, red, neutral }

class StatusPill extends StatelessWidget {
  const StatusPill(this.text, {super.key, this.tone = PillTone.blue});

  final String text;
  final PillTone tone;

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;
    final color = switch (tone) {
      PillTone.blue => hd.blue,
      PillTone.green => hd.green,
      PillTone.orange => hd.orange,
      PillTone.red => hd.red,
      PillTone.neutral => hd.soft,
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(20)),
      child: Text(text, style: TextStyle(color: color, fontSize: 12.5, fontWeight: FontWeight.w700)),
    );
  }
}

class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.text, this.action});

  final IconData icon;
  final String text;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 48, horizontal: 12),
      child: Column(
        children: [
          IconTile(icon, size: 76),
          const SizedBox(height: 18),
          Text(text, textAlign: TextAlign.center, style: TextStyle(color: context.hd.soft, fontSize: 16, height: 1.4)),
          if (action != null) ...[const SizedBox(height: 22), action!],
        ],
      ),
    );
  }
}

/// Hata mesajı ve "tekrar dene" düğmesi.
class RetryBox extends StatelessWidget {
  const RetryBox({super.key, required this.error, required this.onRetry});

  final Object error;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final e = error;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ErrorBanner(message: e is ApiException ? messageFor(context, e) : context.t('mobile.error_generic')),
        OutlinedButton(onPressed: onRetry, child: Text(context.t('mobile.retry'))),
      ],
    );
  }
}

/// Sunucudan gelen veriyle dolan sayfa: yükleniyor, hata ve aşağı çekince yenileme hepsinde aynıdır.
class AsyncPage<T> extends StatelessWidget {
  const AsyncPage({super.key, required this.value, required this.onRefresh, required this.builder});

  final AsyncValue<T> value;
  final Future<void> Function() onRefresh;
  final List<Widget> Function(T data) builder;

  @override
  Widget build(BuildContext context) {
    // Yenilenirken eski içerik ekranda kalır.
    final data = value.valueOrNull;

    if (data == null && !value.hasError) {
      return const Center(child: CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: () async {
        try {
          await onRefresh();
        } catch (_) {
          // Hata sayfada gösterilir.
        }
      },
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: EdgeInsets.fromLTRB(20, 8, 20, 36 + MediaQuery.paddingOf(context).bottom),
        children: data == null ? [RetryBox(error: value.error!, onRetry: onRefresh)] : builder(data),
      ),
    );
  }
}

/// Çalışırken bekleme çemberi gösteren ana düğme.
class BusyButton extends StatelessWidget {
  const BusyButton({super.key, required this.busy, required this.onPressed, required this.label, this.style});

  final bool busy;
  final VoidCallback? onPressed;
  final String label;
  final ButtonStyle? style;

  @override
  Widget build(BuildContext context) {
    return FilledButton(
      style: style,
      onPressed: busy ? null : onPressed,
      child: busy
          ? const SizedBox(height: 22, width: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white))
          : Text(label, textAlign: TextAlign.center),
    );
  }
}

/// Evet / hayır sorusu; onaylanırsa true.
Future<bool> confirmDialog(
  BuildContext context, {
  required String title,
  required String body,
  required String yes,
  String? no,
  bool danger = true,
}) async {
  final answer = await showDialog<bool>(
    context: context,
    builder: (dialogContext) => AlertDialog(
      title: Text(title),
      content: Text(body),
      actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
      actions: [
        TextButton(
          key: const Key('keep'),
          onPressed: () => Navigator.of(dialogContext).pop(false),
          child: Text(no ?? dialogContext.t('mobile.appt_keep')),
        ),
        FilledButton(
          key: const Key('confirm_yes'),
          style: FilledButton.styleFrom(minimumSize: const Size(0, 46), backgroundColor: danger ? const Color(0xFFB91C1C) : null),
          onPressed: () => Navigator.of(dialogContext).pop(true),
          child: Text(yes),
        ),
      ],
    ),
  );

  return answer ?? false;
}

void showMessage(BuildContext context, String text) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(text)));
}

Future<T?> openPage<T>(BuildContext context, Widget page) =>
    Navigator.of(context).push<T>(MaterialPageRoute<T>(builder: (_) => page));

/// Menüdeki satır: simge, başlık ve ok.
class MenuRow extends StatelessWidget {
  const MenuRow({super.key, required this.icon, required this.title, this.subtitle, this.trailing, this.onTap, this.last = false});

  final IconData icon;
  final String title;
  final String? subtitle;
  final Widget? trailing;
  final VoidCallback? onTap;
  final bool last;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        ListTile(
          contentPadding: const EdgeInsets.symmetric(horizontal: 18, vertical: 5),
          leading: IconTile(icon, size: 42),
          title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
          subtitle: subtitle == null ? null : Text(subtitle!, style: TextStyle(color: context.hd.soft)),
          trailing: trailing ?? Icon(Icons.chevron_right, color: context.hd.soft),
          onTap: onTap,
        ),
        if (!last) const Divider(indent: 78),
      ],
    );
  }
}

/// Yan yana sekmeler; seçili olan beyaz zeminde durur.
class HdSegments extends StatelessWidget {
  const HdSegments({super.key, required this.labels, required this.selected, required this.onSelected});

  final List<String> labels;
  final int selected;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;

    return Container(
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(color: hd.line.withValues(alpha: 0.6), borderRadius: BorderRadius.circular(18)),
      child: Row(
        children: [
          for (final (index, label) in labels.indexed)
            Expanded(
              child: Semantics(
                button: true,
                selected: index == selected,
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTap: () => onSelected(index),
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 180),
                    padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
                    decoration: BoxDecoration(color: index == selected ? hd.card : Colors.transparent, borderRadius: BorderRadius.circular(14)),
                    child: Text(
                      label,
                      textAlign: TextAlign.center,
                      style: TextStyle(fontWeight: FontWeight.w700, color: index == selected ? hd.ink : hd.soft),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
