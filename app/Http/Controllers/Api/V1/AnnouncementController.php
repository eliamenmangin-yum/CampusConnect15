<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $query = Announcement::with("user:id,name,role") // eager load
            ->active(); // scope filter

        if ($request->has("category")) {
            $query->byCategory($request->query("category"));
        }

        if ($request->boolean("pinned")) {
            $query->pinned();
        }

        $announcements = $query
            ->orderByDesc("is_pinned") // pinned first
            ->orderByDesc("created_at") // newest first
            ->get();

        return $this->successResponse($announcements, "Announcements retrieved.");
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            "title" => "required|string|max:255",
            "body" => "required|string",
            "category" => "required|string|max:100",
            "priority" => "nullable|in:low,medium,high",
            "is_pinned" => "nullable|boolean",
            "expires_at" => "nullable|date|after:now",
        ]);

        $announcement = Announcement::create([
            'user_id' => $request->user()->id, // ALWAYS from token — never from body
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => $validated['category'],
            'priority' => $validated['priority'] ?? 'medium',
            'is_pinned' => $validated['is_pinned'] ?? false,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        $announcement->load("user:id,name,role");

        return $this->createdResponse($announcement, "Announcement created.");
    }

    public function show(string $id): JsonResponse
    {
        $ann = Announcement::with("user:id,name,role")->find($id);
        if (!$ann) return $this->notFoundResponse("Announcement");
        return $this->successResponse($ann, "Announcement retrieved.");
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $ann = Announcement::find($id);
        if (!$ann) return $this->notFoundResponse("Announcement");

        $validated = $request->validate([
            "title" => "sometimes|string|max:255",
            "body" => "sometimes|string",
            "category" => "sometimes|string|max:100",
            "priority" => "sometimes|in:low,medium,high",
            "is_pinned" => "sometimes|boolean",
            "expires_at" => "sometimes|nullable|date",
        ]);

        $ann->update($validated);
        $ann->load("user:id,name,role");

        return $this->successResponse($ann, "Announcement updated.");
    }

    public function destroy(string $id): JsonResponse
    {
        $ann = Announcement::find($id);
        if (!$ann) return $this->notFoundResponse("Announcement");
        $title = $ann->title;
        $ann->delete();
        return $this->successResponse(null, "\"{$title}\" deleted.");
    }
}
