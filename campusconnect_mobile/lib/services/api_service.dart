import "package:dio/dio.dart";
import "package:shared_preferences/shared_preferences.dart";
import "../models/announcement.dart";
import "../models/event.dart";
import "../models/schedule.dart";
import "../config.dart";
import "../main.dart" show navigatorKey;

class AuthInterceptor extends Interceptor {
  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString("auth_token");
    if (token != null) {
      options.headers["Authorization"] = "Bearer $token";
    }
    handler.next(options);
  }

  @override
  void onError(
    DioException err,
    ErrorInterceptorHandler handler,
  ) async {
    final isAuthenticationRequest = err.requestOptions.path == "/auth/login" ||
        err.requestOptions.path == "/auth/register";
    final suppressRedirect =
        err.requestOptions.extra["suppressAuthRedirect"] == true;
    if (err.response?.statusCode == 401 &&
        !isAuthenticationRequest &&
        !suppressRedirect) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove("auth_token");
      await prefs.remove("user_data");
      navigatorKey.currentState?.pushNamedAndRemoveUntil(
        "/login",
        (r) => false,
      );
    }
    handler.next(err);
  }
}

class ApiService {
  static final ApiService _instance = ApiService._internal();
  factory ApiService() => _instance;
  ApiService._internal() {
    _init();
  }

  late final Dio _dio;

  Dio get dio => _dio;

  void _init() {
    _dio = Dio(BaseOptions(
      baseUrl: AppConfig.baseUrl,
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 10),
      headers: {
        "Accept": "application/json",
        "Content-Type": "application/json",
      },
    ));
    _dio.interceptors.add(AuthInterceptor());
  }

  // ── Announcements ─────────────────────────────────────────
  Future<List<Announcement>> getAnnouncements({
    String? category,
    bool? pinned,
  }) async {
    final params = <String, dynamic>{};
    if (category != null) params["category"] = category;
    if (pinned == true) params["pinned"] = "true";
    final r = await _dio.get("/announcements", queryParameters: params);
    return (r.data["data"] as List)
        .map((j) => Announcement.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  // ── Events ────────────────────────────────────────────────
  Future<List<Event>> getEvents({
    String? category,
    String? status,
  }) async {
    final params = <String, dynamic>{};
    if (category != null) params["category"] = category;
    if (status != null) params["status"] = status;
    final r = await _dio.get("/events", queryParameters: params);
    return (r.data["data"] as List)
        .map((j) => Event.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Future<Map<String, dynamic>> rsvpToEvent(int eventId) async {
    final r = await _dio.post("/events/$eventId/rsvp");
    return r.data["data"] as Map<String, dynamic>;
  }

  // ── Schedule ──────────────────────────────────────────────
  Future<ScheduleData> getSchedule() async {
    final r = await _dio.get("/schedules");
    return ScheduleData.fromJson(r.data["data"] as Map<String, dynamic>);
  }

  // ── Notifications ─────────────────────────────────────────
  Future<Map<String, dynamic>> getNotifications({
    bool unreadOnly = false,
    String? type,
  }) async {
    final params = <String, dynamic>{};
    if (unreadOnly) params["unread"] = "true";
    if (type != null) params["type"] = type;
    final r = await _dio.get("/notifications", queryParameters: params);
    return r.data["data"] as Map<String, dynamic>;
  }

  Future<void> markNotificationRead(int id) async {
    await _dio.patch("/notifications/$id/read");
  }

  Future<void> deleteNotification(int id) async {
    await _dio.delete("/notifications/$id");
  }
}
