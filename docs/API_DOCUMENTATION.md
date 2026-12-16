# CampusConnect REST API Integration Documentation

> **Version**: 1.0.0
> **Backend Framework**: Laravel 12
> **Database**: MySQL 8.4 (Docker)
> **Authentication**: Laravel Sanctum (Bearer Token)
> **Base Path Prefix**: `/api/v1`

---

## Table of Contents
1. [Overview & Environment Setup](#1-overview--environment-setup)
2. [Global Request & Response Conventions](#2-global-request--response-conventions)
3. [Authentication & Authorization Guide](#3-authentication--authorization-guide)
4. [Roles & Permissions Matrix](#4-roles--permissions-matrix)
5. [Authentication Endpoints](#5-authentication-endpoints)
6. [Announcements Endpoints](#6-announcements-endpoints)
7. [Events & RSVP Endpoints](#7-events--rsvp-endpoints)
8. [Student Schedules Endpoints](#8-student-schedules-endpoints)
9. [Notifications Endpoints](#9-notifications-endpoints)
10. [Chatbot Endpoints](#10-chatbot-endpoints)
11. [Postman Collection & Testing Guide](#11-postman-collection--testing-guide)

---

## 1. Overview & Environment Setup

### Base URL
- **Local Development**: `http://localhost:8000/api/v1` or `http://127.0.0.1:8000/api/v1`

### Required HTTP Headers
Every request sent to the API must include the following headers:
```http
Accept: application/json
Content-Type: application/json
```
For protected endpoints, include the Sanctum bearer token:
```http
Authorization: Bearer <your-sanctum-token>
```

---

## 2. Global Request & Response Conventions

All API responses follow a uniform JSON schema handled via `ApiResponseTrait`:

### Success Response (`200 OK`, `201 Created`)
```json
{
  "success": true,
  "message": "Human-readable operation summary.",
  "data": { ... }
}
```

### Standard Error Response (`401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `409 Conflict`)
```json
{
  "success": false,
  "message": "Error description."
}
```

### Validation Error Response (`422 Unprocessable Content`)
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": [
      "The email has already been taken."
    ]
  }
}
```

---

## 3. Authentication & Authorization Guide

CampusConnect utilizes **Laravel Sanctum** token-based authentication.

1. **Obtaining Tokens**: The client logs in with `/auth/login` or registers with `/auth/register`. A plain-text bearer token is returned in `data.token`.
2. **Single-Device Session Enforcement**: Calling `/auth/login` revokes previous active tokens for that user account to ensure single-device sign-in.
3. **Multi-Device Logout**: Calling `/auth/logout-all` revokes all active tokens for that user account.
4. **Token Security**: Tokens are passed exclusively in the `Authorization` header (`Bearer <token>`). User passwords and tokens are never exposed in user model serialization.

### Seeded Credentials for Testing
| Role | Email | Password | Student ID |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@university.edu` | `admin@2025` | *N/A* |
| **Faculty** | `msantos@university.edu` | `faculty@2025` | *N/A* |
| **Student** | `student@university.edu` | `password123` | `2021-00123` |
| **Student** | `maria@university.edu` | `password123` | `2021-00456` |

---

## 4. Roles & Permissions Matrix

| Endpoint | Student | Faculty | Admin | Middleware Applied |
| :--- | :---: | :---: | :---: | :--- |
| `GET /v1/health` | Public | Public | Public | *None* |
| `POST /v1/auth/register` | Public | Public | Public | *None* |
| `POST /v1/auth/login` | Public | Public | Public | *None* |
| `POST /v1/auth/logout` | Yes | Yes | Yes | `auth:sanctum` |
| `POST /v1/auth/logout-all` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/auth/me` | Yes | Yes | Yes | `auth:sanctum` |
| `PUT /v1/auth/profile` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/announcements` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/announcements/{id}` | Yes | Yes | Yes | `auth:sanctum` |
| `POST /v1/announcements` | No (403) | No (403) | **Yes** | `auth:sanctum`, `EnsureIsAdmin` |
| `PUT /v1/announcements/{id}` | No (403) | No (403) | **Yes** | `auth:sanctum`, `EnsureIsAdmin` |
| `DELETE /v1/announcements/{id}` | No (403) | No (403) | **Yes** | `auth:sanctum`, `EnsureIsAdmin` |
| `GET /v1/events` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/events/{id}` | Yes | Yes | Yes | `auth:sanctum` |
| `POST /v1/events/{id}/rsvp` | **Yes** | **Yes** | **Yes** | `auth:sanctum` |
| `POST /v1/events` | No (403) | **Yes** | **Yes** | `auth:sanctum`, `EnsureIsFaculty` |
| `PUT /v1/events/{id}` | No (403) | **Yes** | **Yes** | `auth:sanctum`, `EnsureIsFaculty` |
| `DELETE /v1/events/{id}` | No (403) | **Yes** | **Yes** | `auth:sanctum`, `EnsureIsFaculty` |
| `GET /v1/schedules` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/notifications` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/notifications/{id}` | Yes | Yes | Yes | `auth:sanctum` (User Scoped) |
| `PATCH /v1/notifications/{id}/read` | Yes | Yes | Yes | `auth:sanctum` (User Scoped) |
| `DELETE /v1/notifications/{id}` | Yes | Yes | Yes | `auth:sanctum` (User Scoped) |
| `POST /v1/chatbot` | Yes | Yes | Yes | `auth:sanctum` |
| `GET /v1/chatbot/history` | Yes | Yes | Yes | `auth:sanctum` |

---

## 5. Authentication Endpoints

### 5.1 System Health Check
- **Route**: `GET /api/v1/health`
- **Auth**: None
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "CampusConnect API is running.",
  "version": "1.0.0",
  "timestamp": "2026-11-18 16:00:00"
}
```

---

### 5.2 User Registration
- **Route**: `POST /api/v1/auth/register`
- **Auth**: None
- **Request Body**:
```json
{
  "name": "Alex Cruz",
  "email": "alex.cruz@university.edu",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "student_id": "2026-00441",
  "role": "student"
}
```
| Field | Type | Validation Rules | Description |
| :--- | :--- | :--- | :--- |
| `name` | string | `required|string|max:255` | Full user name |
| `email` | string | `required|email|max:255|unique:users,email` | Unique institutional email |
| `password` | string | `required|confirmed|min:8` | Password |
| `password_confirmation` | string | `required` | Must match `password` |
| `student_id` | string | `nullable|string|max:20` | Student ID |
| `role` | string | `nullable|in:student,faculty,admin` | Defaults to `student` |

- **Response `201 Created`**:
```json
{
  "success": true,
  "message": "Account created successfully. Welcome to CampusConnect!",
  "data": {
    "user": {
      "id": 11,
      "name": "Alex Cruz",
      "email": "alex.cruz@university.edu",
      "student_id": "2026-00441",
      "role": "student",
      "created_at": "2026-11-18 16:10:00",
      "updated_at": "2026-11-18 16:10:00"
    },
    "token": "12|xJ9P7K8...",
    "token_type": "Bearer"
  }
}
```

---

### 5.3 User Login
- **Route**: `POST /api/v1/auth/login`
- **Auth**: None
- **Request Body**:
```json
{
  "email": "student@university.edu",
  "password": "password123"
}
```
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Login successful. Welcome back, Juan dela Cruz!",
  "data": {
    "user": {
      "id": 6,
      "name": "Juan dela Cruz",
      "email": "student@university.edu",
      "student_id": "2021-00123",
      "role": "student",
      "created_at": "2026-11-18 15:55:00",
      "updated_at": "2026-11-18 15:55:00"
    },
    "token": "13|CLHt90FG...",
    "token_type": "Bearer"
  }
}
```
- **Error Response `401 Unauthorized`**:
```json
{
  "success": false,
  "message": "Invalid credentials. Please check your email and password."
}
```

---

### 5.4 Get Current User Profile
- **Route**: `GET /api/v1/auth/me`
- **Auth**: `Bearer <token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Profile retrieved successfully.",
  "data": {
    "id": 6,
    "name": "Juan dela Cruz",
    "email": "student@university.edu",
    "student_id": "2021-00123",
    "role": "student",
    "created_at": "2026-11-18 15:55:00",
    "updated_at": "2026-11-18 15:55:00"
  }
}
```

---

### 5.5 Update Profile
- **Route**: `PUT /api/v1/auth/profile`
- **Auth**: `Bearer <token>`
- **Request Body**:
```json
{
  "name": "Juan M. dela Cruz",
  "student_id": "2021-00123"
}
```
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Profile updated successfully.",
  "data": {
    "id": 6,
    "name": "Juan M. dela Cruz",
    "email": "student@university.edu",
    "student_id": "2021-00123",
    "role": "student",
    "created_at": "2026-11-18 15:55:00",
    "updated_at": "2026-11-18 16:15:00"
  }
}
```

---

### 5.6 Logout (Current Device)
- **Route**: `POST /api/v1/auth/logout`
- **Auth**: `Bearer <token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Logged out successfully. Your session has been ended.",
  "data": null
}
```

---

### 5.7 Logout All Devices
- **Route**: `POST /api/v1/auth/logout-all`
- **Auth**: `Bearer <token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Logged out from 2 device(s) successfully.",
  "data": null
}
```

---

## 6. Announcements Endpoints

### 6.1 List Announcements
- **Route**: `GET /api/v1/announcements`
- **Auth**: `Bearer <token>`
- **Query Parameters**:
  - `category` (optional, string): Filter by category (`Academic`, `IT Services`, `Events`, `Financial Aid`).
  - `pinned` (optional, boolean): Set to `true` or `1` to filter only pinned announcements.
- **Sorting**: Pinned announcements first (`is_pinned DESC`), then newest first (`created_at DESC`).
- **Visibility**: Automatically applies `active()` scope (excludes announcements where `expires_at` is in the past).
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Announcements retrieved.",
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "title": "Enrollment for Second Semester Now Open",
      "body": "All students are advised that enrollment for AY 2026-2027 Second Semester is now open.",
      "category": "Academic",
      "priority": "high",
      "is_pinned": true,
      "image_url": null,
      "expires_at": "2026-12-30 23:59:59",
      "created_at": "2026-11-18 15:55:00",
      "updated_at": "2026-11-18 15:55:00",
      "user": {
        "id": 1,
        "name": "System Administrator",
        "role": "admin"
      }
    }
  ]
}
```

---

### 6.2 Get Announcement Details
- **Route**: `GET /api/v1/announcements/{id}`
- **Auth**: `Bearer <token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Announcement retrieved.",
  "data": {
    "id": 1,
    "user_id": 1,
    "title": "Enrollment for Second Semester Now Open",
    "body": "All students are advised that enrollment...",
    "category": "Academic",
    "priority": "high",
    "is_pinned": true,
    "image_url": null,
    "expires_at": "2026-12-30 23:59:59",
    "created_at": "2026-11-18 15:55:00",
    "updated_at": "2026-11-18 15:55:00",
    "user": {
      "id": 1,
      "name": "System Administrator",
      "role": "admin"
    }
  }
}
```
- **Error Response `404 Not Found`**:
```json
{
  "success": false,
  "message": "Announcement not found."
}
```

---

### 6.3 Create Announcement (Admin Only)
- **Route**: `POST /api/v1/announcements`
- **Auth**: `Bearer <admin_token>`
- **Request Body**:
```json
{
  "title": "University Convocation 2026",
  "body": "The annual convocation ceremony will take place next Friday.",
  "category": "Events",
  "priority": "medium",
  "is_pinned": true,
  "expires_at": "2026-12-01 17:00:00"
}
```
| Field | Type | Validation Rules | Description |
| :--- | :--- | :--- | :--- |
| `title` | string | `required|string|max:255` | Announcement headline |
| `body` | string | `required|string` | Detailed announcement content |
| `category` | string | `required|string|max:100` | Department / category |
| `priority` | string | `nullable|in:low,medium,high` | Defaults to `medium` |
| `is_pinned` | boolean | `nullable|boolean` | Defaults to `false` |
| `expires_at` | string | `nullable|date|after:now` | ISO date or `Y-m-d H:i:s` |

- **Response `201 Created`**:
```json
{
  "success": true,
  "message": "Announcement created.",
  "data": {
    "id": 8,
    "user_id": 1,
    "title": "University Convocation 2026",
    "body": "The annual convocation ceremony...",
    "category": "Events",
    "priority": "medium",
    "is_pinned": true,
    "expires_at": "2026-12-01 17:00:00",
    "created_at": "2026-11-18 16:20:00",
    "updated_at": "2026-11-18 16:20:00",
    "user": {
      "id": 1,
      "name": "System Administrator",
      "role": "admin"
    }
  }
}
```

---

### 6.4 Update Announcement (Admin Only)
- **Route**: `PUT /api/v1/announcements/{id}`
- **Auth**: `Bearer <admin_token>`
- **Request Body**: Partial updates accepted (`sometimes`)
```json
{
  "title": "University Convocation 2026 (Updated Venue)",
  "priority": "high"
}
```
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Announcement updated.",
  "data": { ... }
}
```

---

### 6.5 Delete Announcement (Admin Only)
- **Route**: `DELETE /api/v1/announcements/{id}`
- **Auth**: `Bearer <admin_token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "\"University Convocation 2026\" deleted.",
  "data": null
}
```

---

## 7. Events & RSVP Endpoints

### 7.1 List Events
- **Route**: `GET /api/v1/events`
- **Auth**: `Bearer <token>`
- **Query Parameters**:
  - `category` (optional, string): Filter by category (`Academic`, `Career`, `University Event`).
  - `status` (optional, string): Filter by `upcoming`, `ongoing`, `past`, `cancelled`.
  - `free` (optional, boolean): Set to `true` or `1` for free events only.
- **Computed Attributes Added to Each Event**:
  - `rsvp_count` (int): Number of confirmed RSVPs.
  - `seats_available` (int): Remaining capacity (`max(0, capacity - rsvp_count)`).
  - `is_full` (boolean): `true` when `rsvp_count >= capacity`.
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Events retrieved.",
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "title": "University Foundation Week 2026",
      "description": "Annual celebration featuring sports, cultural performances, and alumni homecoming.",
      "location": "Main Campus Grounds",
      "date": "2026-12-18",
      "time_start": "08:00:00",
      "time_end": "22:00:00",
      "category": "University Event",
      "status": "upcoming",
      "capacity": 2000,
      "is_free": true,
      "contact_email": "sao@university.edu",
      "image_url": null,
      "registration_deadline": "2026-12-15",
      "created_at": "2026-11-18 15:55:00",
      "updated_at": "2026-11-18 15:55:00",
      "organizer": {
        "id": 1,
        "name": "System Administrator",
        "role": "admin"
      },
      "rsvp_count": 5,
      "seats_available": 1995,
      "is_full": false
    }
  ]
}
```

---

### 7.2 Get Event Details
- **Route**: `GET /api/v1/events/{id}`
- **Auth**: `Bearer <token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Event retrieved.",
  "data": {
    "id": 1,
    "title": "University Foundation Week 2026",
    "organizer": {
      "id": 1,
      "name": "System Administrator",
      "role": "admin"
    },
    "rsvp_count": 5,
    "seats_available": 1995,
    "is_full": false
  }
}
```

---

### 7.3 RSVP to Event
- **Route**: `POST /api/v1/events/{id}/rsvp`
- **Auth**: `Bearer <token>` (Student, Faculty, or Admin)
- **Business Logic Validations**:
  1. **Duplicate RSVP**: Returns `409 Conflict` if the authenticated user has already RSVPed to this event.
  2. **Capacity Validation**: Returns `409 Conflict` if `is_full` is `true`.
  3. **Registration Deadline**: Returns `422 Unprocessable` if `registration_deadline` has passed.
- **Response `201 Created`**:
```json
{
  "success": true,
  "message": "RSVP confirmed for \"University Foundation Week 2026\".",
  "data": {
    "rsvp_id": 6,
    "event_id": 1,
    "event_title": "University Foundation Week 2026",
    "event_date": "2026-12-18",
    "event_location": "Main Campus Grounds",
    "user_name": "Juan dela Cruz",
    "status": "confirmed",
    "rsvp_at": "2026-11-18 16:30:00"
  }
}
```
- **Error Responses**:
  - Duplicate RSVP (`409 Conflict`):
    ```json
    {
      "success": false,
      "message": "You have already RSVPed to this event."
    }
    ```
  - Event Full (`409 Conflict`):
    ```json
    {
      "success": false,
      "message": "This event is fully booked."
    }
    ```
  - Deadline Passed (`422 Unprocessable`):
    ```json
    {
      "success": false,
      "message": "Registration deadline has passed."
    }
    ```

---

### 7.4 Create Event (Faculty or Admin)
- **Route**: `POST /api/v1/events`
- **Auth**: `Bearer <token>` (Faculty or Admin)
- **Request Body**:
```json
{
  "title": "AI & Mobile Computing Workshop",
  "description": "Hands-on workshop on Flutter and Laravel API integration.",
  "location": "IT Building, Lab 4",
  "date": "2026-12-10",
  "time_start": "13:00",
  "time_end": "16:00",
  "category": "Academic",
  "capacity": 50,
  "is_free": true,
  "contact_email": "msantos@university.edu",
  "registration_deadline": "2026-12-08"
}
```
| Field | Type | Rules | Description |
| :--- | :--- | :--- | :--- |
| `title` | string | `required|string|max:255` | Event title |
| `description` | string | `required|string` | Detailed event overview |
| `location` | string | `required|string|max:255` | Venue or room |
| `date` | date | `required|date|after_or_equal:today` | Event date (`Y-m-d`) |
| `time_start` | time | `required|date_format:H:i:s,H:i` | Start time (`13:00`) |
| `time_end` | time | `required|date_format:H:i:s,H:i|after:time_start` | End time (`16:00`) |
| `category` | string | `required|string|max:100` | Category classification |
| `capacity` | int | `required|integer|min:1` | Maximum attendees |
| `is_free` | boolean | `nullable|boolean` | Defaults to `true` |
| `contact_email`| string | `nullable|email` | Contact email |
| `registration_deadline` | date | `nullable|date|before_or_equal:date` | Deadline date |

- **Response `201 Created`**:
```json
{
  "success": true,
  "message": "Event created.",
  "data": {
    "id": 4,
    "user_id": 2,
    "title": "AI & Mobile Computing Workshop",
    "status": "upcoming",
    "capacity": 50,
    "rsvp_count": 0,
    "seats_available": 50,
    "is_full": false,
    "organizer": {
      "id": 2,
      "name": "Prof. Maria Santos",
      "role": "faculty"
    }
  }
}
```

---

### 7.5 Update Event (Faculty or Admin)
- **Route**: `PUT /api/v1/events/{id}`
- **Auth**: `Bearer <token>` (Faculty or Admin)
- **Request Body**: Partial updates accepted (`sometimes`)
```json
{
  "capacity": 60,
  "location": "IT Building, Amphitheater"
}
```
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Event updated.",
  "data": { ... }
}
```

---

### 7.6 Delete Event (Faculty or Admin)
- **Route**: `DELETE /api/v1/events/{id}`
- **Auth**: `Bearer <token>` (Faculty or Admin)
- **Cascade Behavior**: Deleting an event automatically deletes all associated attendee RSVPs in `event_rsvps`.
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "\"AI & Mobile Computing Workshop\" deleted.",
  "data": null
}
```

---

## 8. Student Schedules Endpoints

### 8.1 Get Weekly Schedule
- **Route**: `GET /api/v1/schedules`
- **Auth**: `Bearer <token>`
- **Query Parameters**:
  - `day` (optional, string): Filter by weekday (`Monday`, `Tuesday`, `Wednesday`, `Thursday`, `Friday`, `Saturday`, `Sunday`). Case-insensitive.
- **Behavior**:
  - Automatically filtered by `user_id` of the authenticated user.
  - Automatically filtered to the current semester (`school_year = '2025-2026'`, `semester = '1st'`).
  - Days are ordered Monday first through Sunday using MySQL's native `FIELD()`.
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Schedule retrieved.",
  "data": {
    "student": {
      "id": 6,
      "name": "Juan dela Cruz",
      "student_id": "2021-00123"
    },
    "weekly_schedule": [
      {
        "day": "Monday",
        "classes": [
          {
            "id": 1,
            "subject_code": "IT321",
            "subject_name": "Mobile Computing",
            "instructor": "Prof. Maria Santos",
            "room": "IT Lab 3",
            "day": "Monday",
            "time_start": "07:30:00",
            "time_end": "09:00:00",
            "units": 3,
            "section": "BSIT-3A",
            "type": "Lecture/Laboratory"
          },
          {
            "id": 2,
            "subject_code": "IT322",
            "subject_name": "Web Systems",
            "instructor": "Prof. Jose Reyes",
            "room": "IT Lab 1",
            "day": "Monday",
            "time_start": "09:00:00",
            "time_end": "10:30:00",
            "units": 3,
            "section": "BSIT-3A",
            "type": "Lecture/Laboratory"
          }
        ]
      },
      {
        "day": "Tuesday",
        "classes": [ ... ]
      },
      {
        "day": "Wednesday",
        "classes": [ ... ]
      },
      {
        "day": "Thursday",
        "classes": [ ... ]
      },
      {
        "day": "Friday",
        "classes": [ ... ]
      },
      {
        "day": "Saturday",
        "classes": []
      },
      {
        "day": "Sunday",
        "classes": []
      }
    ],
    "summary": {
      "total_subjects": 5,
      "total_units": 15,
      "school_year": "2025-2026",
      "semester": "1st"
    }
  }
}
```

---

## 9. Notifications Endpoints

### 9.1 List Notifications
- **Route**: `GET /api/v1/notifications`
- **Auth**: `Bearer <token>`
- **Query Parameters**:
  - `unread` (optional, boolean): Set to `true` or `1` to fetch only unread notifications.
  - `type` (optional, string): Filter by type (`info`, `warning`, `success`, `alert`).
- **Data Isolation**: Strictly scoped to the authenticated user's `user_id`.
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Notifications retrieved.",
  "data": {
    "unread_count": 4,
    "notifications": [
      {
        "id": 1,
        "user_id": 6,
        "title": "Enrollment Reminder",
        "message": "Your enrollment deadline is August 30. Complete enrollment immediately.",
        "type": "warning",
        "icon": "school",
        "is_read": false,
        "action_url": "/enrollment",
        "read_at": null,
        "created_at": "2026-11-18 15:55:00",
        "updated_at": "2026-11-18 15:55:00"
      },
      {
        "id": 3,
        "user_id": 6,
        "title": "Grade Released: Mobile Computing",
        "message": "Your IT321 midterm grade has been released.",
        "type": "success",
        "icon": "grade",
        "is_read": true,
        "action_url": "/grades",
        "read_at": "2026-11-18 13:55:00",
        "created_at": "2026-11-18 15:55:00",
        "updated_at": "2026-11-18 15:55:00"
      }
    ]
  }
}
```

---

### 9.2 Get Single Notification
- **Route**: `GET /api/v1/notifications/{id}`
- **Auth**: `Bearer <token>`
- **Security (IDOR Protection)**: If the notification ID belongs to another user, the API returns `404 Not Found`.
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Notification retrieved.",
  "data": { ... }
}
```

---

### 9.3 Mark Notification as Read
- **Route**: `PATCH /api/v1/notifications/{id}/read`
- **Auth**: `Bearer <token>`
- **Behavior**: Sets `is_read` to `true` and records the current timestamp in `read_at`.
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Notification marked as read.",
  "data": {
    "id": 1,
    "is_read": true,
    "read_at": "2026-11-18 16:35:12",
    "updated_at": "2026-11-18 16:35:12"
  }
}
```

---

### 9.4 Delete Notification
- **Route**: `DELETE /api/v1/notifications/{id}`
- **Auth**: `Bearer <token>`
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Notification deleted.",
  "data": null
}
```

---

## 10. Chatbot Endpoints

### 10.1 Send Message to Chatbot
- **Route**: `POST /api/v1/chatbot`
- **Auth**: `Bearer <token>`
- **Request Body**:
```json
{
  "message": "When is enrollment?",
  "conversation_id": "conv_673b88a91b"
}
```
| Field | Type | Rules | Description |
| :--- | :--- | :--- | :--- |
| `message` | string | `required|string|max:1000` | User query |
| `conversation_id` | string | `nullable|string|max:100` | Optional session ID. If omitted, the backend auto-generates a unique `conv_...` ID. |

- **Chatbot Keyword Triggers (Rule-Based Engine)**:
  - `enroll`, `enrollment` &rarr; Enrollment deadlines and portal link.
  - `schedule`, `class`, `room` &rarr; Directs user to the Schedule tab.
  - `event`, `activity` &rarr; Directs user to the Events tab.
  - `scholarship`, `financial aid` &rarr; Scholarship deadlines and office submission.
  - `library`, `book` &rarr; Library hours and borrowing rules.
  - `wifi`, `internet` &rarr; Campus SSID and IT helpdesk details.
  - `grade`, `gpa` &rarr; Student portal grade release timelines.
  - `hello`, `hi`, `hey` &rarr; Welcome greeting and suggested topics.

- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Response generated.",
  "data": {
    "id": 14,
    "conversation_id": "conv_673b88a91b",
    "user_message": "When is enrollment?",
    "bot_response": "Enrollment for 1st Semester is open. Deadline: August 30. Visit portal.university.edu.",
    "bot_name": "Campus",
    "response_at": "2026-11-18 16:40:00",
    "powered_by": "Rule-based (AI upgrade in Module 16)",
    "suggestions": [
      "View class schedule",
      "Campus events",
      "Library hours"
    ]
  }
}
```

---

### 10.2 Get Chat History
- **Route**: `GET /api/v1/chatbot/history`
- **Auth**: `Bearer <token>`
- **Behavior**: Retrieves up to the 50 most recent exchanges for the authenticated student, sorted newest first (`created_at DESC`).
- **Response `200 OK`**:
```json
{
  "success": true,
  "message": "Chat history retrieved.",
  "data": [
    {
      "id": 14,
      "user_id": 6,
      "message": "When is enrollment?",
      "response": "Enrollment for 1st Semester is open. Deadline: August 30. Visit portal.university.edu.",
      "conversation_id": "conv_673b88a91b",
      "tokens_used": null,
      "created_at": "2026-11-18 16:40:00",
      "updated_at": "2026-11-18 16:40:00"
    }
  ]
}
```

---

## 11. Postman Collection & Testing Guide

The repository includes a ready-to-run Postman test collection:
`CampusConnect_Module12.postman_collection.json`

### Importing into Postman
1. Open Postman.
2. Click **Import** &rarr; select `CampusConnect_Module12.postman_collection.json`.
3. The collection **CampusConnect - Module 12 REST API Collection** will appear with 5 folders:
   - `0. Authentication & Setup`
   - `Part A - Announcements`
   - `Part B - Events & RSVP`
   - `Part C - Schedule`
   - `Part D - Notifications`
   - `Part E - Chatbot`

### Configuring Collection Variables
The collection contains dynamic variables that are populated automatically during test execution:

| Variable | Initial Value | Auto-Populated By |
| :--- | :--- | :--- |
| `base_url` | `http://127.0.0.1:8000/api/v1` | Pre-configured |
| `student_token` | *(empty)* | `0. Authentication & Setup -> Login - Student` |
| `admin_token` | *(empty)* | `0. Authentication & Setup -> Login - Admin` |
| `faculty_token` | *(empty)* | `0. Authentication & Setup -> Login - Faculty` |
| `announcement_id`| *(empty)* | `Part A -> A5. POST /announcements` |
| `event_id` | *(empty)* | `Part B -> B3. POST /events` |
| `conversation_id`| *(empty)* | `Part E -> E5. POST /chatbot` |

### Running the Tests via Collection Runner
1. Start the Laravel development server:
   ```bash
   php artisan serve --port=8000
   ```
2. In Postman, click on the **CampusConnect - Module 12** collection name.
3. Click **Run**.
4. Keep the default execution order (Folder `0` runs first to authenticate and set tokens for subsequent folders).
5. Click **Run CampusConnect - Module 12 REST API Collection**.
6. All 34+ automated assertions will run and pass sequentially.
