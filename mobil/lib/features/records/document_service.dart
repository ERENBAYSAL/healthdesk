import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';

import '../../core/api_client.dart';
import '../../core/providers.dart';

enum DocumentResult { opened, noApp, failed }

/// Dosya adını güvenli hale getirir: yol parçalarını atar, yalnızca harf, rakam, nokta,
/// tire ve alt çizgi bırakır. Kullanılabilir ad çıkmazsa [fallback] döner.
String safeFileName(String? name, {required String fallback}) {
  var cleaned = (name ?? '').split(RegExp(r'[\\/]')).last.replaceAll(RegExp(r'[^A-Za-z0-9._-]'), '_');
  cleaned = cleaned.replaceFirst(RegExp(r'^\.+'), '');

  if (cleaned.length > 80) cleaned = cleaned.substring(cleaned.length - 80);
  if (cleaned.isEmpty || !cleaned.contains('.')) return fallback;

  return cleaned;
}

abstract class DocumentOpener {
  /// Dosyayı sunucudan indirip cihazdaki uygun uygulamayla açar.
  Future<DocumentResult> open(String apiPath, String fallbackName);
}

class PlatformDocumentOpener implements DocumentOpener {
  PlatformDocumentOpener(this._client);

  final ApiClient _client;

  @override
  Future<DocumentResult> open(String apiPath, String fallbackName) async {
    final downloaded = await _client.download(apiPath);

    // Sağlık belgeleri geçici klasörde birikmesin: önceki dosyalar silinir, yalnızca bu kalır.
    final root = await getTemporaryDirectory();
    final folder = Directory('${root.path}/healthdesk_documents');
    if (await folder.exists()) await folder.delete(recursive: true);
    await folder.create(recursive: true);

    final file = File('${folder.path}/${safeFileName(downloaded.fileName, fallback: fallbackName)}');
    await file.writeAsBytes(downloaded.bytes, flush: true);

    final result = await OpenFilex.open(file.path);

    return switch (result.type) {
      ResultType.done => DocumentResult.opened,
      ResultType.noAppToOpen => DocumentResult.noApp,
      _ => DocumentResult.failed,
    };
  }
}

final documentOpenerProvider = Provider<DocumentOpener>(
  (ref) => PlatformDocumentOpener(ref.watch(apiClientProvider)),
);
