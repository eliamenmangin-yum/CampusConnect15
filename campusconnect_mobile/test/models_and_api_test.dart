import 'package:flutter_test/flutter_test.dart';
import 'package:campusconnect_mobile/models/announcement.dart';
import 'package:campusconnect_mobile/models/event.dart';
import 'package:campusconnect_mobile/models/schedule.dart';
import 'package:campusconnect_mobile/models/notification.dart';

void main() {
  group('Module 13 Model fromJson Tests', () {
    test('Announcement.fromJson parses correctly', () {
      final json = {
        'id': 1,
        'title': 'Test Announcement',
        'body': 'This is a test announcement body.',
        'category': 'Academic',
        'priority': 'high',
        'is_pinned': true,
        'expires_at': '2026-12-31 23:59:59',
        'user': {'id': 10, 'name': 'Admin User', 'role': 'admin'},
        'created_at': '2026-08-01 10:00:00',
      };

      final a = Announcement.fromJson(json);
      expect(a.id, 1);
      expect(a.title, 'Test Announcement');
      expect(a.body, 'This is a test announcement body.');
      expect(a.category, 'Academic');
      expect(a.priority, 'high');
      expect(a.isPinned, isTrue);
      expect(a.expiresAt, '2026-12-31 23:59:59');
      expect(a.user?['name'], 'Admin User');
      expect(a.createdAt, '2026-08-01 10:00:00');
    });

    test('Announcement.fromJson handles defaults for optional fields', () {
      final json = {
        'id': 2,
        'title': 'Minimal Announcement',
        'body': 'Minimal body',
        'category': 'General',
        'created_at': '2026-08-02 12:00:00',
      };

      final a = Announcement.fromJson(json);
      expect(a.priority, 'medium');
      expect(a.isPinned, isFalse);
      expect(a.expiresAt, isNull);
      expect(a.user, isNull);
    });

    test('Event.fromJson parses correctly with computed fields', () {
      final json = {
        'id': 5,
        'title': 'Hackathon 2026',
        'description': 'Annual student hackathon',
        'location': 'Auditorium A',
        'date': '2026-11-15',
        'time_start': '09:00 AM',
        'category': 'Technology',
        'capacity': 100,
        'rsvp_count': 42,
        'seats_available': 58,
        'is_full': false,
        'is_free': true,
        'organizer': {'id': 2, 'name': 'Prof. Smith'},
      };

      final e = Event.fromJson(json);
      expect(e.id, 5);
      expect(e.title, 'Hackathon 2026');
      expect(e.capacity, 100);
      expect(e.rsvpCount, 42);
      expect(e.seatsAvailable, 58);
      expect(e.isFull, isFalse);
      expect(e.isFree, isTrue);
      expect(e.organizer?['name'], 'Prof. Smith');
    });

    test('ScheduleData and DaySchedule fromJson parse nested lists', () {
      final json = {
        'student': {'id': 1, 'name': 'John Doe', 'student_id': '2026-0001'},
        'weekly_schedule': [
          {
            'day': 'Monday',
            'classes': [
              {
                'subject_code': 'CS301',
                'subject_name': 'Mobile Computing',
                'room': 'Lab 3',
                'time_start': '08:00 AM',
                'time_end': '10:00 AM',
                'instructor': 'Prof. Davis',
              }
            ],
          },
          {
            'day': 'Tuesday',
            'classes': [],
          }
        ],
        'summary': {
          'total_subjects': 1,
          'total_units': 3,
          'school_year': '2026-2027',
          'semester': '1st',
        },
      };

      final s = ScheduleData.fromJson(json);
      expect(s.student['name'], 'John Doe');
      expect(s.weeklySchedule.length, 2);
      expect(s.weeklySchedule[0].day, 'Monday');
      expect(s.weeklySchedule[0].classes.length, 1);
      expect(s.weeklySchedule[0].classes[0]['subject_code'], 'CS301');
      expect(s.weeklySchedule[1].classes, isEmpty);
      expect(s.summary['total_units'], 3);
    });

    test('AppNotification.fromJson parses correctly', () {
      final json = {
        'id': 101,
        'title': 'New Announcement',
        'message': 'Check out the midterm schedule',
        'type': 'academic',
        'is_read': false,
        'read_at': null,
        'created_at': '2026-10-20 14:00:00',
      };

      final n = AppNotification.fromJson(json);
      expect(n.id, 101);
      expect(n.title, 'New Announcement');
      expect(n.type, 'academic');
      expect(n.isRead, isFalse);
      expect(n.readAt, isNull);
    });
  });
}
