<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    /**
     * Test 1: Register new user (POST /api/v1/auth/register)
     * New email only — confirms 201 + token + no password exposed
     */
    public function test_01_register_new_user(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Student',
            'email' => 'test@university.edu',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'student_id' => '2025-00001',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Account created successfully. Welcome to CampusConnect!',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'student_id',
                        'role',
                        'created_at',
                        'updated_at',
                    ],
                    'token',
                    'token_type',
                ],
            ]);

        $this->assertArrayNotHasKey('password', $response->json('data.user'));
        $this->assertEquals('student', $response->json('data.user.role'));
        $this->assertEquals('Bearer', $response->json('data.token_type'));

        $user = User::where('email', 'test@university.edu')->first();
        $this->assertNotNull($user);
        $this->assertTrue(str_starts_with($user->password, '$2y$'));
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));
        $this->assertCount(1, $user->tokens);
    }

    /**
     * Test 1b: Register new faculty user with role specified
     */
    public function test_01b_register_faculty_user(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Faculty Test',
            'email' => 'facultytest_unit@example.com',
            'password' => 'FacultyTest123!',
            'password_confirmation' => 'FacultyTest123!',
            'role' => 'faculty',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals('faculty', $response->json('data.user.role'));

        $user = User::where('email', 'facultytest_unit@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('faculty', $user->role);
    }

    /**
     * Test 2: Register duplicate email (POST /api/v1/auth/register)
     * Same email — confirms 422
     */
    public function test_02_register_duplicate_email(): void
    {
        // First registration
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Student',
            'email' => 'test@university.edu',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'student_id' => '2025-00001',
        ]);

        // Second registration with duplicate email
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Another Student',
            'email' => 'test@university.edu',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test 3: Login with new account (POST /api/v1/auth/login)
     * Confirms 200 + new token
     */
    public function test_03_login_with_new_account(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Student',
            'email' => 'test@university.edu',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'student_id' => '2025-00001',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@university.edu',
            'password' => 'SecurePass123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => 'test@university.edu',
                        'name' => 'Test Student',
                    ],
                    'token_type' => 'Bearer',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
    }

    /**
     * Test 4: Login wrong password (POST /api/v1/auth/login)
     * Confirms 401 with generic message
     */
    public function test_04_login_wrong_password(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials. Please check your email and password.',
            ]);
    }

    /**
     * Test 5: Login with non-existent email (POST /api/v1/auth/login)
     * Confirms 401 with identical generic message (prevents user enumeration)
     */
    public function test_05_login_nonexistent_email(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@university.edu',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials. Please check your email and password.',
            ]);
    }

    /**
     * Test 6: Get profile (GET /api/v1/auth/me)
     * Confirms token works + no password + application/json header
     */
    public function test_06_get_profile_me(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson([
                'success' => true,
                'message' => 'Profile retrieved successfully.',
                'data' => [
                    'email' => 'student@university.edu',
                    'name' => 'Juan dela Cruz',
                    'role' => 'student',
                ],
            ]);

        $this->assertArrayNotHasKey('password', $response->json('data'));
    }

    /**
     * Test 7: Update profile name (PUT /api/v1/auth/profile)
     * Confirms name change persists in DB
     */
    public function test_07_update_profile_name(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->putJson('/api/v1/auth/profile', [
            'name' => 'Juan Updated',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profile updated successfully.',
                'data' => [
                    'name' => 'Juan Updated',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'student@university.edu',
            'name' => 'Juan Updated',
        ]);
    }

    /**
     * Test 8: Admin login (POST /api/v1/auth/login)
     * Confirms admin credentials return admin token and role
     */
    public function test_08_admin_login(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@university.edu',
            'password' => 'admin@2025',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => 'admin@university.edu',
                        'role' => 'admin',
                    ],
                ],
            ]);
    }

    /**
     * Test 9: Student creates announcement (POST /api/v1/announcements)
     * Student token -> 403 Forbidden
     */
    public function test_09_student_cannot_create_announcement(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->postJson('/api/v1/announcements', [
            'title' => 'Student Announcement',
            'body' => 'Should not be allowed.',
            'category' => 'General',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Administrator access required. You do not have permission to perform this action.',
            ]);
    }

    /**
     * Test 10: Admin creates announcement (POST /api/v1/announcements)
     * Admin token -> 201 Created
     */
    public function test_10_admin_creates_announcement(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@university.edu',
            'password' => 'admin@2025',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->postJson('/api/v1/announcements', [
            'title' => 'Admin Announcement',
            'body' => 'Important campus announcement.',
            'category' => 'Campus News',
            'priority' => 'high',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Announcement created.',
                'data' => [
                    'title' => 'Admin Announcement',
                ],
            ]);
    }

    /**
     * Test 11: Faculty login (POST /api/v1/auth/login)
     * Confirms faculty credentials return faculty token and role
     */
    public function test_11_faculty_login(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'msantos@university.edu',
            'password' => 'faculty@2025',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => 'msantos@university.edu',
                        'role' => 'faculty',
                    ],
                ],
            ]);
    }

    /**
     * Test 12: Faculty creates event (POST /api/v1/events)
     * Faculty token -> 201 Created
     */
    public function test_12_faculty_creates_event(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'msantos@university.edu',
            'password' => 'faculty@2025',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->postJson('/api/v1/events', [
            'title' => 'Faculty Seminar',
            'description' => 'Seminar on emerging technologies.',
            'location' => 'Room 401',
            'date' => now()->addDays(7)->toDateString(),
            'time_start' => '10:00',
            'time_end' => '12:00',
            'category' => 'Academic',
            'capacity' => 100,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Event created.',
                'data' => [
                    'title' => 'Faculty Seminar',
                ],
            ]);
    }

    /**
     * Test 13: Student creates event (POST /api/v1/events)
     * Student token -> 403 Forbidden
     */
    public function test_13_student_cannot_create_event(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->postJson('/api/v1/events', [
            'title' => 'Unauthorized Event',
            'description' => 'Should be denied.',
            'location' => 'Quadrangle',
            'date' => '2026-11-21',
            'time_start' => '13:00',
            'time_end' => '15:00',
            'category' => 'Social',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Faculty or administrator access required.',
            ]);
    }

    /**
     * Test 14: Logout (student) (POST /api/v1/auth/logout)
     * Student token -> 200 OK
     */
    public function test_14_logout_student(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('data.token');

        $response = $this->withToken($token)->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully. Your session has been ended.',
            ]);
    }

    /**
     * Test 15: Use revoked token (GET /api/v1/auth/me)
     * Revoked token -> 401 Unauthenticated
     */
    public function test_15_use_revoked_token(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@university.edu',
            'password' => 'password123',
        ]);
        $token = $loginResponse->json('data.token');

        // Logout revokes the token
        $logoutResponse = $this->withToken($token)->postJson('/api/v1/auth/logout');
        $logoutResponse->assertStatus(200);

        // In test environment, flush auth guards so Sanctum re-validates the token against the DB
        $this->app['auth']->forgetGuards();

        // Accessing /me with the revoked token should now fail
        $response = $this->withToken($token)->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    /**
     * Test 16: Logout all (admin) (POST /api/v1/auth/logout-all)
     * Revokes all tokens and reports device count
     */
    public function test_16_logout_all_admin(): void
    {
        $admin = User::where('email', 'admin@university.edu')->first();
        // Create multiple tokens
        $admin->createToken('device-1');
        $token = $admin->createToken('device-2')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/auth/logout-all');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertStringContainsString('Logged out from 2 device(s) successfully.', $response->json('message'));
        $this->assertCount(0, $admin->fresh()->tokens);
    }
}
