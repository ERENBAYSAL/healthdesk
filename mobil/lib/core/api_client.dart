import 'dart:convert';

import 'package:dio/dio.dart';

typedef TokenReader = String? Function();
typedef LanguageReader = String Function();
typedef PatientReader = int? Function();

class ApiException implements Exception {
  const ApiException({
    this.message = '',
    this.statusCode,
    this.fieldErrors = const {},
    this.isNetwork = false,
  });

  /// Already translated by the server (it answers in the Accept-Language language).
  final String message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;

  /// True when the server could not be reached at all.
  final bool isNetwork;

  bool get isValidation => statusCode == 422;
  bool get isUnauthorized => statusCode == 401;

  String? firstError(String field) {
    final list = fieldErrors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  @override
  String toString() => 'ApiException($statusCode, $message)';
}

class ApiClient {
  ApiClient({
    required String baseUrl,
    required this.readToken,
    required this.readLanguage,
    this.readPatientId,
    this.onUnauthorized,
    HttpClientAdapter? adapter,
  }) : _dio = Dio(
          BaseOptions(
            baseUrl: '$baseUrl/api',
            connectTimeout: const Duration(seconds: 15),
            receiveTimeout: const Duration(seconds: 30),
            headers: const {'Accept': 'application/json'},
          ),
        ) {
    if (adapter != null) {
      _dio.httpClientAdapter = adapter;
    }

    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          final token = readToken();
          if (token != null && token.isNotEmpty && !options.headers.containsKey('Authorization')) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          options.headers['Accept-Language'] = readLanguage();
          final patientId = readPatientId?.call();
          if (patientId != null) options.headers['X-Patient-Id'] = '$patientId';
          handler.next(options);
        },
      ),
    );
  }

  final Dio _dio;
  final TokenReader readToken;
  final LanguageReader readLanguage;

  /// Veli çocuğu adına işlem yaparken çocuğun hasta numarası; kendisi için null.
  final PatientReader? readPatientId;

  /// Called when a request that carried a token comes back 401 (expired or revoked session).
  final void Function()? onUnauthorized;

  Future<dynamic> get(String path, {Map<String, dynamic>? query}) =>
      _send(() => _dio.get<dynamic>(path, queryParameters: query));

  Future<dynamic> post(String path, {Object? data, String? token}) => _send(
        () => _dio.post<dynamic>(
          path,
          data: data,
          options: token == null ? null : Options(headers: {'Authorization': 'Bearer $token'}),
        ),
      );

  Future<dynamic> patch(String path, {Object? data}) => _send(() => _dio.patch<dynamic>(path, data: data));

  Future<dynamic> delete(String path, {Object? data}) => _send(() => _dio.delete<dynamic>(path, data: data));

  /// Kimlik doğrulamalı bir dosyayı (PDF, tahlil raporu) bayt olarak indirir.
  Future<DownloadedFile> download(String path) async {
    try {
      final response = await _dio.get<List<int>>(
        path,
        options: Options(responseType: ResponseType.bytes),
      );

      return DownloadedFile(
        bytes: response.data ?? const <int>[],
        fileName: _fileNameFrom(response.headers.value('content-disposition')),
      );
    } on DioException catch (e) {
      final error = _convert(e);
      if (error.isUnauthorized && e.requestOptions.headers.containsKey('Authorization')) {
        onUnauthorized?.call();
      }
      throw error;
    }
  }

  static String? _fileNameFrom(String? header) {
    if (header == null) return null;

    final match = RegExp(r'filename="?([^";]+)"?', caseSensitive: false).firstMatch(header);
    return match?.group(1);
  }

  Future<dynamic> _send(Future<Response<dynamic>> Function() call) async {
    try {
      final response = await call();
      return response.data;
    } on DioException catch (e) {
      final error = _convert(e);
      if (error.isUnauthorized && e.requestOptions.headers.containsKey('Authorization')) {
        onUnauthorized?.call();
      }
      throw error;
    }
  }

  ApiException _convert(DioException e) {
    final response = e.response;
    if (response == null) {
      return const ApiException(isNetwork: true);
    }

    var message = '';
    final fields = <String, List<String>>{};
    var data = response.data;

    // Bayt olarak istenen dosya indirmelerinde hata cevabı da bayt gelir; JSON ise çözülür.
    if (data is List<int>) {
      try {
        data = jsonDecode(utf8.decode(data));
      } catch (_) {
        data = null;
      }
    }

    if (data is Map) {
      final text = data['message'];
      if (text is String) message = text;

      final errors = data['errors'];
      if (errors is Map) {
        errors.forEach((key, value) {
          if (value is List) {
            fields['$key'] = value.map((item) => '$item').toList();
          }
        });
        if (message.isEmpty && fields.isNotEmpty && fields.values.first.isNotEmpty) {
          message = fields.values.first.first;
        }
      }
    }

    return ApiException(message: message, statusCode: response.statusCode, fieldErrors: fields);
  }
}

class DownloadedFile {
  const DownloadedFile({required this.bytes, this.fileName});

  final List<int> bytes;

  /// Sunucunun Content-Disposition başlığındaki dosya adı (yoksa null).
  final String? fileName;
}
