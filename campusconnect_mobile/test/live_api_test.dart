import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:campusconnect_mobile/models/announcement.dart';
import 'package:campusconnect_mobile/models/event.dart';
import 'package:campusconnect_mobile/models/schedule.dart';
import 'package:campusconnect_mobile/models/notification.dart';

void main() {
  const baseUrl = 'http://127.0.0.1:8000/api/v1';
  final dio = Dio(BaseOptions(
    baseUrl: baseUrl,
    connectTimeout: const Duration(seconds: 10),
    receiveTimeout: const Duration(seconds: 10),
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    },
  ));

  group('Module 13 Live API Integration Tests', () {
    String? token;

    test('Step 0: Login and acquire Bearer token', () async {
      final res = await dio.post('/auth/login', data: {
        'email': 'student@university.edu',
        'password': 'password123',
      });
      expect(res.statusCode, 200);
      token = res.data['data']['token'] as String;
      expect(token, isNotEmpty);
      dio.options.headers['Authorization'] = 'Bearer $token';
    });

    test('Checkpoint D: Fetch live Announcements and deserialize', () async {
      final res = await dio.get('/announcements');
      expect(res.statusCode, 200);
      final list = (res.data['data'] as List)
          .map((j) => Announcement.fromJson(j as Map<String, dynamic>))
          .toList();
      expect(list, isNotEmpty);
      expect(list.first.title, isNotEmpty);
    });

    test('Checkpoint D: Fetch live Events and deserialize', () async {
      final res = await dio.get('/events');
      expect(res.statusCode, 200);
      final list = (res.data['data'] as List)
          .map((j) => Event.fromJson(j as Map<String, dynamic>))
          .toList();
      expect(list, isNotEmpty);
      expect(list.first.title, isNotEmpty);
    });

    test('Checkpoint E: Fetch live Schedules and deserialize', () async {
      final res = await dio.get('/schedules');
      expect(res.statusCode, 200);
      final schedule =
          ScheduleData.fromJson(res.data['data'] as Map<String, dynamic>);
      expect(schedule.weeklySchedule, isNotEmpty);
      expect(schedule.summary['total_subjects'], isNotNull);
    });

    test('Checkpoint E: Fetch live Notifications and deserialize', () async {
      final res = await dio.get('/notifications');
      expect(res.statusCode, 200);
      expect(res.data['data']['unread_count'], isNotNull);
      final rawList = res.data['data']['notifications'] as List;
      final notifications = rawList
          .map((j) => AppNotification.fromJson(j as Map<String, dynamic>))
          .toList();
      expect(notifications, isA<List<AppNotification>>());
    });
  });
}
