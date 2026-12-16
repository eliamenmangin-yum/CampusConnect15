<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    use ApiResponseTrait;

    public function register(Request $request): JsonResponse
    {
        // Step 1: Validate all incoming fields
        $validated = $request->validate([
            "name" => ["required", "string", "max:255"],
            "email" => [
                "required",
                "string",
                "email", // must be valid email format
                "max:255",
                "unique:users,email", // must not already exist in users table
            ],
            "password" => ["required", "confirmed", Password::min(8)],
            // confirmed = password_confirmation field must match password
            "student_id" => ["nullable", "string", "max:20"],
            "role" => ["nullable", "string", "in:student,faculty,admin"],
        ]);

        // Step 2: Create the user with a hashed password
        $user = User::create([
            "name" => $validated["name"],
            "email" => $validated["email"],
            "password" => Hash::make($validated["password"]), // bcrypt hash
            "student_id" => $validated["student_id"] ?? null,
            "role" => $validated["role"] ?? "student",
        ]);

        // Step 3: Create a Sanctum token for the new user
        // This means the user does not need a separate login after registration
        $token = $user->createToken("campusconnect-mobile")->plainTextToken;

        // Step 4: Return 201 Created with user data + token
        return $this->createdResponse(
            [
                "user" => $this->formatUser($user),
                "token" => $token,
                "token_type" => "Bearer",
            ],
            "Account created successfully. Welcome to CampusConnect!"
        );
    }

    public function login(Request $request): JsonResponse
    {
        // Step 1: Validate incoming credentials
        $validated = $request->validate([
            "email" => ["required", "email"],
            "password" => ["required", "string"],
        ]);

        // Step 2: Find the user by email
        $user = User::where("email", $validated["email"])->first();

        // Step 3: Verify credentials
        // IMPORTANT: check $user is not null BEFORE calling Hash::check()
        // Hash::check(string, null) would throw a PHP TypeError
        if (!$user || !Hash::check($validated["password"], $user->password)) {
            return $this->errorResponse(
                // Generic message — do NOT say "email not found" or "wrong password"
                // This prevents user enumeration attacks
                "Invalid credentials. Please check your email and password.",
                401
            );
        }

        // Step 4: Revoke all existing tokens (single-session enforcement)
        // This logs the user out of any previously active device
        $user->tokens()->delete();

        // Step 5: Issue a new token
        $token = $user->createToken("campusconnect-mobile")->plainTextToken;

        // Step 6: Return success with user data and token
        return $this->successResponse(
            [
                "user" => $this->formatUser($user),
                "token" => $token,
                "token_type" => "Bearer",
            ],
            "Login successful. Welcome back, {$user->name}!"
        );
    }

    // Single-device logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return $this->successResponse(
            null,
            "Logged out successfully. Your session has been ended."
        );
    }

    // All-devices logout
    public function logoutAll(Request $request): JsonResponse
    {
        $count = $request->user()->tokens()->count();
        $request->user()->tokens()->delete();
        return $this->successResponse(
            null,
            "Logged out from {$count} device(s) successfully."
        );
    }

    // Get current user profile
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            $this->formatUser($request->user()),
            "Profile retrieved successfully."
        );
    }

    // Update profile
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            "name" => ["sometimes", "string", "max:255"],
            "student_id" => ["sometimes", "nullable", "string", "max:20"],
        ]);

        $user->update($validated);

        return $this->successResponse(
            $this->formatUser($user->fresh()), // fresh() reloads from DB
            "Profile updated successfully."
        );
    }

    // formatUser() helper — add this private method last
    private function formatUser(User $user): array
    {
        return [
            "id" => $user->id,
            "name" => $user->name,
            "email" => $user->email,
            "student_id" => $user->student_id,
            "role" => $user->role,
            "created_at" => $user->created_at->toDateTimeString(),
            "updated_at" => $user->updated_at->toDateTimeString(),
        ];
        // NOTE: password is excluded here AND in User::$hidden
        // Double protection — never expose passwords in API responses
    }
}
