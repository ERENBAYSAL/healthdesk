import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../core/format.dart';
import '../../core/theme.dart';
import 'care.dart';

/// Ölçüm ve tahlil çizgisi. Parmağın altındaki noktanın değeri üstte yazar.
class HdLineChart extends StatefulWidget {
  const HdLineChart({super.key, required this.lines, required this.colors, this.low, this.high, this.unit = '', this.height = 190});

  /// Her çizgi eskiden yeniye; hepsi aynı sayıda noktadadır.
  final List<List<TrendPoint>> lines;
  final List<Color> colors;

  /// Referans aralığı; açık renkli bant olarak çizilir.
  final double? low;
  final double? high;
  final String unit;
  final double height;

  @override
  State<HdLineChart> createState() => _HdLineChartState();
}

class _HdLineChartState extends State<HdLineChart> {
  static const double _left = 36;

  int? _picked;

  void _pick(Offset position, double width) {
    final count = widget.lines.first.length;
    if (count < 2) return;
    final step = (width - _left - 12) / (count - 1);
    setState(() => _picked = ((position.dx - _left) / step).round().clamp(0, count - 1));
  }

  @override
  Widget build(BuildContext context) {
    final points = widget.lines.first;
    final index = _picked == null ? points.length - 1 : math.min(_picked!, points.length - 1);
    String text(double value) => value == value.roundToDouble() ? '${value.toInt()}' : value.toStringAsFixed(1);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '${formatDate(context, points[index].at)}:  ${widget.lines.map((line) => text(line[index].value)).join('/')} ${widget.unit}'.trim(),
          style: TextStyle(color: context.hd.soft, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 12),
        LayoutBuilder(
          builder: (context, box) => GestureDetector(
            behavior: HitTestBehavior.opaque,
            onTapDown: (details) => _pick(details.localPosition, box.maxWidth),
            onHorizontalDragUpdate: (details) => _pick(details.localPosition, box.maxWidth),
            child: CustomPaint(
              size: Size(box.maxWidth, widget.height),
              painter: _ChartPainter(widget, context.hd, _picked == null ? null : index),
            ),
          ),
        ),
        const SizedBox(height: 6),
        Padding(
          padding: const EdgeInsetsDirectional.only(start: _left),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              for (final point in [points.first, points.last])
                Flexible(child: Text(formatDate(context, point.at), style: TextStyle(color: context.hd.soft, fontSize: 12))),
            ],
          ),
        ),
      ],
    );
  }
}

class _ChartPainter extends CustomPainter {
  _ChartPainter(this.chart, this.hd, this.picked);

  final HdLineChart chart;
  final HdColors hd;
  final int? picked;

  @override
  void paint(Canvas canvas, Size size) {
    final values = [
      for (final line in chart.lines) ...line.map((point) => point.value),
      ?chart.low,
      ?chart.high,
    ];
    var min = values.reduce(math.min);
    var max = values.reduce(math.max);
    final pad = math.max((max - min) * 0.18, max.abs() * 0.02 + 0.5);
    min = math.max(0, min - pad);
    max += pad;

    const left = _HdLineChartState._left;
    final width = size.width - left - 12;
    double y(double value) => 6 + (size.height - 12) * (1 - (value - min) / (max - min));
    double x(int index, int count) => left + (count < 2 ? width / 2 : width * index / (count - 1));

    final grid = Paint()
      ..color = hd.line
      ..strokeWidth = 1;
    for (var i = 0; i <= 3; i++) {
      final value = min + (max - min) * i / 3;
      final at = y(value);
      canvas.drawLine(Offset(left, at), Offset(size.width, at), grid);
      final label = TextPainter(
        text: TextSpan(
          text: max - min < 6 ? value.toStringAsFixed(1) : '${value.round()}',
          style: TextStyle(fontFamily: 'Onest', color: hd.soft, fontSize: 11.5),
        ),
        textDirection: TextDirection.ltr,
      )..layout();
      label.paint(canvas, Offset(left - 8 - label.width, at - label.height / 2));
    }

    if (chart.low != null || chart.high != null) {
      canvas.drawRect(
        Rect.fromLTRB(left, y(chart.high ?? max), size.width, y(chart.low ?? min)),
        Paint()..color = hd.green.withValues(alpha: 0.09),
      );
    }

    if (picked != null) {
      final at = x(picked!, chart.lines.first.length);
      canvas.drawLine(
        Offset(at, 0),
        Offset(at, size.height),
        Paint()
          ..color = hd.soft.withValues(alpha: 0.5)
          ..strokeWidth = 1,
      );
    }

    for (final (n, line) in chart.lines.indexed) {
      final color = chart.colors[n];
      final path = Path();
      for (final (i, point) in line.indexed) {
        final at = Offset(x(i, line.length), y(point.value));
        i == 0 ? path.moveTo(at.dx, at.dy) : path.lineTo(at.dx, at.dy);
      }
      canvas.drawPath(
        path,
        Paint()
          ..color = color
          ..style = PaintingStyle.stroke
          ..strokeJoin = StrokeJoin.round
          ..strokeWidth = 2.5,
      );
      for (final (i, point) in line.indexed) {
        if (line.length > 16 && i != picked && i != line.length - 1) continue;
        final at = Offset(x(i, line.length), y(point.value));
        canvas
          ..drawCircle(at, i == picked ? 7 : 5.5, Paint()..color = hd.card)
          ..drawCircle(at, i == picked ? 5.5 : 4, Paint()..color = color);
      }
    }
  }

  @override
  bool shouldRepaint(_ChartPainter old) => old.chart != chart || old.picked != picked || old.hd != hd;
}
