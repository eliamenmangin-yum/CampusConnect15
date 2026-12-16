<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\ChatbotMessage;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\AnnouncementSeeder;
use Database\Seeders\EventSeeder;
use Database\Seeders\NotificationSeeder;
use Database\Seeders\ScheduleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Module12Test extends TestCase
{
    use RefreshDatabase;

    protected string $studentToken;
    protected string $adminToken;
    protected string $facultyToken;
    protected User $student;
    protected User $admin;
    protected User $faculty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->seed(AnnouncementSeeder::class);
        $this->seed(EventSeeder::class);
        $this->seed(ScheduleSeeder::class);
        $this->seed(NotificationSeeder::class);

        $this->student = User::where('email', 'student@university.edu')->firstOrFail();
        $this->admin = User::where('email', 'admin@university.edu')->firstOrFail();
        $this->faculty = User::where('email', 'msantos@university.edu')->firstOrFail();

        $this->studentToken = $this->student->createToken('student-test')->plainTextToken;
        $this->adminToken = $this->admin->createToken('admin-test')->plainTextToken;
        $this->facultyToken = $this->faculty->createToken('faculty-test')->plainTextToken;
    }

    // ==========================================
    // PART A: Announcement Controller Tests
    // ==========================================

    public function test_a01_student_lists_active_announcements_with_user(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/announcements');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Announcements retrieved.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'body',
                        'category',
                        'priority',
                        'is_pinned',
                        'user' => ['id', 'name', 'role'],
                    ],
                ],
            ]);
    }

    public function test_a02_filter_announcements_by_category(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/announcements?category=Academic');

        $response->assertStatus(200);
        foreach ($response->json('data') as $announcement) {
            $this->assertEquals('Academic', $announcement['category']);
        }
    }

    public function test_a03_filter_announcements_by_pinned(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/announcements?pinned=true');

        $response->assertStatus(200);
        foreach ($response->json('data') as $announcement) {
            $this->assertTrue((bool)$announcement['is_pinned']);
        }
    }

    public function test_a04_student_cannot_create_announcement(): void
    {
        $response = $this->withToken($this->studentToken)
            ->postJson('/api/v1/announcements', [
                'title' => 'Student Post',
                'body' => 'Should be denied',
                'category' => 'Academic',
            ]);

        $response->assertStatus(403);
    }

    public function test_a05_admin_creates_announcement(): void
    {
        $response = $this->withToken($this->adminToken)
            ->postJson('/api/v1/announcements', [
                'title' => 'Module 12 Test Announcement',
                'body' => 'Created during activity.',
                'category' => 'Academic',
                'priority' => 'medium',
                'is_pinned' => false,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Announcement created.',
                'data' => [
                    'title' => 'Module 12 Test Announcement',
                    'user_id' => $this->admin->id,
                    'user' => [
                        'id' => $this->admin->id,
                        'name' => $this->admin->name,
                        'role' => 'admin',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Module 12 Test Announcement',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_a06_to_a09_crud_lifecycle_show_update_delete(): void
    {
        // 1. Create announcement
        $create = $this->withToken($this->adminToken)
            ->postJson('/api/v1/announcements', [
                'title' => 'Lifecycle Announcement',
                'body' => 'Body text',
                'category' => 'Academic',
            ]);
        $id = $create->json('data.id');

        // 2. Show announcement (student)
        $show = $this->withToken($this->studentToken)
            ->getJson("/api/v1/announcements/{$id}");
        $show->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $id,
                    'title' => 'Lifecycle Announcement',
                ],
            ]);

        // 3. Update announcement (admin)
        $update = $this->withToken($this->adminToken)
            ->putJson("/api/v1/announcements/{$id}", [
                'title' => 'Updated Lifecycle Announcement',
            ]);
        $update->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Announcement updated.',
                'data' => [
                    'title' => 'Updated Lifecycle Announcement',
                ],
            ]);

        // 4. Delete announcement (admin)
        $delete = $this->withToken($this->adminToken)
            ->deleteJson("/api/v1/announcements/{$id}");
        $delete->assertStatus(200);

        // 5. Show announcement returns 404 (student)
        $notFound = $this->withToken($this->studentToken)
            ->getJson("/api/v1/announcements/{$id}");
        $notFound->assertStatus(404);
    }

    // ==========================================
    // PART B: Event Controller & RSVP Tests
    // ==========================================

    public function test_b01_student_lists_events_with_computed_accessors(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/events');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Events retrieved.',
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'capacity',
                        'rsvp_count',
                        'seats_available',
                        'is_full',
                        'organizer' => ['id', 'name', 'role'],
                    ],
                ],
            ]);
    }

    public function test_b02_student_cannot_create_event(): void
    {
        $response = $this->withToken($this->studentToken)
            ->postJson('/api/v1/events', [
                'title' => 'Student Event',
                'description' => 'Test event.',
                'location' => 'IT Auditorium',
                'date' => '2026-12-20',
                'time_start' => '09:00:00',
                'time_end' => '17:00:00',
                'category' => 'Academic',
                'capacity' => 50,
            ]);

        $response->assertStatus(403);
    }

    public function test_b03_faculty_creates_event(): void
    {
        $response = $this->withToken($this->facultyToken)
            ->postJson('/api/v1/events', [
                'title' => 'Module 12 Test Event',
                'description' => 'Test event.',
                'location' => 'IT Auditorium',
                'date' => '2026-12-20',
                'time_start' => '09:00:00',
                'time_end' => '17:00:00',
                'category' => 'Academic',
                'capacity' => 50,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Event created.',
                'data' => [
                    'title' => 'Module 12 Test Event',
                    'rsvp_count' => 0,
                    'seats_available' => 50,
                    'is_full' => false,
                ],
            ]);
    }

    public function test_b04_show_event_returns_single_event_with_computed_fields(): void
    {
        $event = Event::first();
        $response = $this->withToken($this->studentToken)
            ->getJson("/api/v1/events/{$event->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $event->id,
                    'rsvp_count' => $event->rsvp_count,
                    'seats_available' => $event->seats_available,
                    'is_full' => $event->is_full,
                ],
            ]);
    }

    public function test_b05_and_b06_three_layer_rsvp_validation(): void
    {
        // Create an upcoming event with capacity 1
        $event = Event::create([
            'user_id' => $this->faculty->id,
            'title' => 'Limited Capacity Workshop',
            'description' => 'Exclusive workshop',
            'location' => 'Room 101',
            'date' => '2026-12-25',
            'time_start' => '10:00:00',
            'time_end' => '12:00:00',
            'category' => 'Workshop',
            'status' => 'upcoming',
            'capacity' => 1,
            'is_free' => true,
            'registration_deadline' => '2026-12-24',
        ]);

        // 1. Successful RSVP
        $rsvp = $this->withToken($this->studentToken)
            ->postJson("/api/v1/events/{$event->id}/rsvp");

        $rsvp->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'event_id' => $event->id,
                    'event_title' => $event->title,
                    'user_name' => $this->student->name,
                    'status' => 'confirmed',
                ],
            ]);

        // 2. CHECK 1: Duplicate RSVP -> 409 Conflict
        $dup = $this->withToken($this->studentToken)
            ->postJson("/api/v1/events/{$event->id}/rsvp");
        $dup->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'You have already RSVPed to this event.',
            ]);

        // 3. CHECK 2: Capacity exceeded -> 409 Conflict for another user
        $this->app['auth']->forgetGuards();
        $anotherUser = User::where('email', 'maria@university.edu')->first();
        $anotherToken = $anotherUser->createToken('maria-test')->plainTextToken;

        $full = $this->withToken($anotherToken)
            ->postJson("/api/v1/events/{$event->id}/rsvp");
        $full->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'This event is fully booked.',
            ]);

        // 4. CHECK 3: Passed registration deadline -> 422 Unprocessable
        $expiredEvent = Event::create([
            'user_id' => $this->faculty->id,
            'title' => 'Past Deadline Event',
            'description' => 'Deadline has passed',
            'location' => 'Room 102',
            'date' => '2026-12-25',
            'time_start' => '10:00:00',
            'time_end' => '12:00:00',
            'category' => 'Seminar',
            'capacity' => 10,
            'registration_deadline' => '2024-01-01', // in past
        ]);

        $passed = $this->withToken($this->studentToken)
            ->postJson("/api/v1/events/{$expiredEvent->id}/rsvp");
        $passed->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Registration deadline has passed.',
            ]);
    }

    public function test_b07_update_and_delete_event(): void
    {
        $event = Event::create([
            'user_id' => $this->faculty->id,
            'title' => 'Event To Update',
            'description' => 'Description',
            'location' => 'Hall',
            'date' => '2026-11-11',
            'time_start' => '08:00:00',
            'time_end' => '10:00:00',
            'category' => 'Sports',
            'capacity' => 30,
        ]);

        $update = $this->withToken($this->facultyToken)
            ->putJson("/api/v1/events/{$event->id}", [
                'title' => 'Event Has Been Updated',
            ]);
        $update->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Event Has Been Updated',
                ],
            ]);

        $delete = $this->withToken($this->facultyToken)
            ->deleteJson("/api/v1/events/{$event->id}");
        $delete->assertStatus(200);

        $get = $this->withToken($this->studentToken)
            ->getJson("/api/v1/events/{$event->id}");
        $get->assertStatus(404);
    }

    // ==========================================
    // PART C: Schedule Controller Tests
    // ==========================================

    public function test_c01_student_schedule_grouped_by_day_monday_first(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/schedules');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Schedule retrieved.',
                'data' => [
                    'student' => [
                        'id' => $this->student->id,
                        'name' => $this->student->name,
                        'student_id' => $this->student->student_id,
                    ],
                    'summary' => [
                        'school_year' => '2025-2026',
                        'semester' => '1st',
                    ],
                ],
            ]);

        $days = collect($response->json('data.weekly_schedule'))->pluck('day')->toArray();
        $this->assertEquals(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], $days);
    }

    public function test_c02_schedule_filter_by_day(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/schedules?day=Monday');

        $response->assertStatus(200);
        $mondayBucket = collect($response->json('data.weekly_schedule'))->firstWhere('day', 'Monday');
        $this->assertNotEmpty($mondayBucket['classes']);
    }

    public function test_c03_admin_has_empty_schedule_user_isolation(): void
    {
        $response = $this->withToken($this->adminToken)
            ->getJson('/api/v1/schedules');

        $response->assertStatus(200);
        foreach ($response->json('data.weekly_schedule') as $bucket) {
            $this->assertEmpty($bucket['classes']);
        }
        $this->assertEquals(0, $response->json('data.summary.total_subjects'));
    }

    // ==========================================
    // PART D: Notification Controller & IDOR Protection Tests
    // ==========================================

    public function test_d01_student_lists_notifications(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/notifications');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Notifications retrieved.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'unread_count',
                    'notifications' => [
                        '*' => ['id', 'title', 'message', 'type', 'is_read'],
                    ],
                ],
            ]);
    }

    public function test_d02_filter_unread_notifications(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/notifications?unread=true');

        $response->assertStatus(200);
        foreach ($response->json('data.notifications') as $notif) {
            $this->assertFalse((bool)$notif['is_read']);
        }
    }

    public function test_d03_filter_notifications_by_type(): void
    {
        $response = $this->withToken($this->studentToken)
            ->getJson('/api/v1/notifications?type=warning');

        $response->assertStatus(200);
        foreach ($response->json('data.notifications') as $notif) {
            $this->assertEquals('warning', $notif['type']);
        }
    }

    public function test_d04_to_d07_mark_as_read_and_delete(): void
    {
        $notif = Notification::where('user_id', $this->student->id)
            ->where('is_read', false)
            ->first();

        // Mark as read
        $patch = $this->withToken($this->studentToken)
            ->patchJson("/api/v1/notifications/{$notif->id}/read");

        $patch->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Notification marked as read.',
                'data' => [
                    'id' => $notif->id,
                    'is_read' => true,
                ],
            ]);
        $this->assertNotNull($patch->json('data.read_at'));

        // Delete notification
        $delete = $this->withToken($this->studentToken)
            ->deleteJson("/api/v1/notifications/{$notif->id}");
        $delete->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Notification deleted.',
            ]);

        // Confirm 404
        $show = $this->withToken($this->studentToken)
            ->getJson("/api/v1/notifications/{$notif->id}");
        $show->assertStatus(404);
    }

    public function test_d08_idor_protection_prevents_other_user_from_accessing_notification(): void
    {
        $studentNotif = Notification::where('user_id', $this->student->id)->first();

        // Admin attempts to view student's notification -> MUST return 404
        $response = $this->withToken($this->adminToken)
            ->getJson("/api/v1/notifications/{$studentNotif->id}");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Notification not found.',
            ]);
    }

    // ==========================================
    // PART E: Chatbot Controller & Persistence Tests
    // ==========================================

    public function test_e01_chatbot_greeting_response_and_persistence(): void
    {
        $response = $this->withToken($this->studentToken)
            ->postJson('/api/v1/chatbot', [
                'message' => 'Hello',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Response generated.',
                'data' => [
                    'user_message' => 'Hello',
                    'bot_name' => 'Campus',
                    'powered_by' => 'Rule-based (AI upgrade in Module 16)',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.conversation_id'));
        $this->assertStringContainsString('Hello! I am Campus', $response->json('data.bot_response'));

        $this->assertDatabaseHas('chatbot_messages', [
            'user_id' => $this->student->id,
            'message' => 'Hello',
        ]);
    }

    public function test_e02_chatbot_rule_based_answers(): void
    {
        // Enrollment query
        $enroll = $this->withToken($this->studentToken)
            ->postJson('/api/v1/chatbot', [
                'message' => 'When is enrollment?',
            ]);
        $enroll->assertStatus(200);
        $this->assertStringContainsString('Enrollment for 1st Semester is open', $enroll->json('data.bot_response'));

        // Events query
        $event = $this->withToken($this->studentToken)
            ->postJson('/api/v1/chatbot', [
                'message' => 'Tell me about events',
            ]);
        $event->assertStatus(200);
        $this->assertStringContainsString('Upcoming events are in the Events section', $event->json('data.bot_response'));
    }

    public function test_e03_chatbot_history_retrieval(): void
    {
        $this->withToken($this->studentToken)->postJson('/api/v1/chatbot', ['message' => 'Message 1']);
        $this->withToken($this->studentToken)->postJson('/api/v1/chatbot', ['message' => 'Message 2']);
        $this->withToken($this->studentToken)->postJson('/api/v1/chatbot', ['message' => 'Message 3']);

        $history = $this->withToken($this->studentToken)
            ->getJson('/api/v1/chatbot/history');

        $history->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Chat history retrieved.',
            ]);

        $this->assertGreaterThanOrEqual(3, count($history->json('data')));
    }

    public function test_e04_chatbot_conversation_id_grouping(): void
    {
        $convId = 'test_conversation_001';

        $this->withToken($this->studentToken)->postJson('/api/v1/chatbot', [
            'message' => 'First message in thread',
            'conversation_id' => $convId,
        ]);

        $this->withToken($this->studentToken)->postJson('/api/v1/chatbot', [
            'message' => 'Second message in thread',
            'conversation_id' => $convId,
        ]);

        $records = ChatbotMessage::where('conversation_id', $convId)->get();
        $this->assertCount(2, $records);
    }
}
