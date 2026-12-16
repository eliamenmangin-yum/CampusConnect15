import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../constants/api_constants.dart';
import '../errors/app_exception.dart';

class DioClient {
  DioClient._();
  static final DioClient _instance = DioClient._();
  factory DioClient() => _instance;

  late final Dio _dio = _buildDio();

  Dio get dio => _dio;

  Dio _buildDio() {
    final dio = Dio(
      BaseOptions(
        baseUrl: ApiConstants.baseUrl,
        connectTimeout: const Duration(seconds: 10),
        receiveTimeout: const Duration(seconds: 15),
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ),
    );

    // Auth interceptor: inject Sanctum Bearer token from SharedPreferences
    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final prefs = await SharedPreferences.getInstance();
          final token = prefs.getString('auth_token');
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          return handler.next(options);
        },
        onError: (DioException e, handler) {
          return handler.reject(
            DioException(
              requestOptions: e.requestOptions,
              response: e.response,
              type: e.type,
              error: _mapError(e),
            ),
          );
        },
      ),
    );

    return dio;
  }

  /// Maps DioException -> typed AppException
  static AppException mapError(DioException e) {
    if (e.error is AppException) {
      return e.error as AppException;
    }
    return _mapError(e);
  }

  static AppException _mapError(DioException e) {
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.receiveTimeout:
      case DioExceptionType.sendTimeout:
        return const NetworkException('Connection timed out. Check your network.');
      case DioExceptionType.connectionError:
        return const NetworkException('No internet connection.');
      case DioExceptionType.badResponse:
        final status = e.response?.statusCode ?? 0;
        final data = e.response?.data;
        final msg = data is Map ? (data['message'] as String? ?? 'Server error') : 'Server error';
        final errors = data is Map && data['errors'] is Map
            ? Map<String, dynamic>.from(data['errors'] as Map)
            : null;
        if (status >= 500) return ServerException(msg);
        return ClientException(msg, status, errors: errors);
      default:
        return UnknownException(e.message ?? 'An unexpected error occurred.');
    }
  }
}
