import '../../config.dart';

class ApiConstants {
  ApiConstants._();

  static String get baseUrl => AppConfig.baseUrl;

  // Student endpoints (under /api/v1)
  static const String students = '/students';
  static String student(int id) => '/students/$id';

  // Pagination
  static const int defaultPerPage = 10;
}
