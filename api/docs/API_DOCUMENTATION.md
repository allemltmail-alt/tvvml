# Booking API - Complete Documentation

## Overview

The Booking API is a comprehensive REST API for managing hotel bookings, rooms, services, payments, and user notifications. It provides a complete workflow for users to discover rooms, make reservations, add services, process payments, and receive notifications.

## Architecture

### Technology Stack
- **Framework**: Laravel 11
- **Authentication**: Laravel Sanctum (Token-based)
- **Database**: SQLite / MySQL / PostgreSQL
- **Mail**: Configurable drivers (Log, SMTP, Mailpit)
- **Events**: Laravel Event Broadcasting
- **Queue**: Database queue driver
- **Broadcasting**: Redis Pub/Sub

### Key Components
- **Models**: User, Room, Service, Booking, Payment, Notification
- **Controllers**: REST endpoint handlers with full CRUD operations
- **Requests**: Validation layers for all inputs
- **Policies**: Authorization rules for resource access
- **Events**: Application-level events for real-time updates
- **Services**: Business logic (PaymentService, SbpIntegrationService)
- **Listeners**: Event handlers for notifications and emails

## Authentication & Authorization

### Token-Based Authentication

All protected endpoints require a Sanctum token in the Authorization header:

```
Authorization: Bearer {token}
```

### User Roles

Two roles are supported:

1. **Admin**: Full access to all resources
   - Can create/update/delete rooms and services
   - Can view all bookings, payments, users
   - Can manage user accounts

2. **Guest**: Limited access
   - Can view available rooms and services
   - Can create and manage own bookings
   - Can view own payments and notifications

### Authorization Policies

Policies are enforced at the controller level:

- `BookingPolicy`: Users can only view/update their own bookings (admins can view all)
- `PaymentPolicy`: Users can only view their own payments (admins can view all)

## Endpoint Reference

### Base URL
```
http://localhost:8000/api
```

### Response Format

All responses follow a consistent JSON structure:

**Success Response (2xx)**
```json
{
  "success": true,
  "message": "Operation description",
  "data": { ... }
}
```

**Validation Error (422)**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "field_name": ["Error message"]
  }
}
```

**Error Response (4xx, 5xx)**
```json
{
  "success": false,
  "message": "Error description"
}
```

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| 200  | OK - Request successful |
| 201  | Created - Resource created |
| 400  | Bad Request - Invalid input |
| 401  | Unauthorized - Missing/invalid token |
| 403  | Forbidden - Insufficient permissions |
| 404  | Not Found - Resource doesn't exist |
| 422  | Unprocessable Entity - Validation error |
| 500  | Internal Server Error |

## API Endpoints

### Authentication Endpoints

#### POST /auth/register
Register a new user account.

**Request Body**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "phone": "+1234567890"
}
```

**Response (201)**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "guest"
    },
    "token": "1|ABCDEF..."
  }
}
```

**Validation Rules**
- `name`: Required, string, 2-255 characters
- `email`: Required, valid email, unique
- `password`: Required, minimum 8 characters, must match confirmation
- `phone`: Optional, max 20 characters

---

#### POST /auth/login
Login with email and password.

**Request Body**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response (200)**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "token": "1|ABCDEF..."
  }
}
```

---

#### GET /auth/me
Get current authenticated user profile.

**Headers Required**
```
Authorization: Bearer {token}
```

**Response (200)**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+1234567890",
    "role": "guest"
  }
}
```

---

#### POST /auth/logout
Logout current user and invalidate token.

**Headers Required**
```
Authorization: Bearer {token}
```

**Response (200)**
```json
{
  "success": true,
  "message": "Logout successful"
}
```

---

#### POST /auth/password-reset
Request a password reset token.

**Request Body**
```json
{
  "email": "john@example.com"
}
```

**Response (200)**
```json
{
  "success": true,
  "message": "Password reset link sent to email",
  "data": {
    "reset_token": "reset_token_string"
  }
}
```

---

#### POST /auth/password-reset/confirm
Confirm password reset with token.

**Request Body**
```json
{
  "email": "john@example.com",
  "token": "reset_token_string",
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

**Response (200)**
```json
{
  "success": true,
  "message": "Password reset successfully"
}
```

---

### Room Endpoints

#### GET /rooms
List all available rooms with pagination.

**Query Parameters**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 15)

**Response (200)**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "name": "Deluxe Suite",
        "description": "Spacious room with ocean view",
        "capacity": 4,
        "price_per_night": 150.00,
        "status": "available"
      }
    ],
    "pagination": { ... }
  }
}
```

---

#### GET /rooms/{id}
Get specific room details.

**Response (200)**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Deluxe Suite",
    "description": "Spacious room with ocean view",
    "capacity": 4,
    "price_per_night": 150.00,
    "status": "available"
  }
}
```

---

#### GET /rooms/{id}/availability
Check room availability for date range.

**Query Parameters**
- `check_in_date`: Check-in date (YYYY-MM-DD)
- `check_out_date`: Check-out date (YYYY-MM-DD)

**Response (200)**
```json
{
  "success": true,
  "data": {
    "room_id": 1,
    "check_in_date": "2025-01-20",
    "check_out_date": "2025-01-23",
    "available": true
  }
}
```

---

#### POST /rooms (Admin Only)
Create a new room.

**Request Body**
```json
{
  "name": "Deluxe Suite",
  "description": "Spacious room with ocean view",
  "capacity": 4,
  "price_per_night": 150.00,
  "status": "available"
}
```

**Response (201)**
```json
{
  "success": true,
  "message": "Room created successfully",
  "data": {
    "id": 1,
    "name": "Deluxe Suite",
    ...
  }
}
```

---

#### PUT /rooms/{id} (Admin Only)
Update room details.

**Request Body** (all fields optional)
```json
{
  "name": "Updated Suite",
  "capacity": 6,
  "price_per_night": 200.00,
  "status": "maintenance"
}
```

**Response (200)**
```json
{
  "success": true,
  "message": "Room updated successfully",
  "data": { ... }
}
```

---

#### DELETE /rooms/{id} (Admin Only)
Delete a room.

**Response (200)**
```json
{
  "success": true,
  "message": "Room deleted successfully"
}
```

---

### Service Endpoints

#### GET /services
List all available services.

**Response (200)**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "name": "Room Service",
        "description": "24/7 room service",
        "price": 25.00,
        "category": "service",
        "available": true
      }
    ]
  }
}
```

---

#### POST /services (Admin Only)
Create a new service.

**Request Body**
```json
{
  "name": "Room Service",
  "description": "24/7 room service",
  "price": 25.00,
  "category": "service",
  "available": true
}
```

---

#### PUT /services/{id} (Admin Only)
Update service details.

---

#### DELETE /services/{id} (Admin Only)
Delete a service.

---

### Booking Endpoints

#### POST /bookings (Step 1: Initiate)
Initiate a new booking.

**Request Body**
```json
{
  "room_id": 1,
  "check_in_date": "2025-01-20",
  "check_out_date": "2025-01-23",
  "number_of_guests": 2,
  "special_requests": "Late checkout please",
  "services": [
    {
      "id": 1,
      "quantity": 1
    }
  ]
}
```

**Response (201)**
```json
{
  "success": true,
  "message": "Booking initiated successfully",
  "data": {
    "booking": {
      "id": 1,
      "user_id": 1,
      "room_id": 1,
      "check_in_date": "2025-01-20",
      "check_out_date": "2025-01-23",
      "number_of_guests": 2,
      "total_price": 450.00,
      "status": "initiated",
      "reservation_code": "RES-ABC123DEF"
    },
    "next_step": "confirm"
  }
}
```

**Validation Rules**
- `room_id`: Required, must exist
- `check_in_date`: Required, must be today or later
- `check_out_date`: Required, must be after check_in_date
- `number_of_guests`: Required, 1-10
- Services must exist and have valid quantities

**Workflow Notes**
- Validates room availability for the date range
- Calculates total price (room + services)
- Generates unique reservation code
- Emits `BookingCreated` event
- Sends confirmation email (queued)

---

#### POST /bookings/{id}/confirm (Step 2: Confirm)
Confirm an initiated booking.

**Response (200)**
```json
{
  "success": true,
  "message": "Booking confirmed successfully",
  "data": {
    "booking": {
      "id": 1,
      "status": "confirmed",
      ...
    },
    "next_step": "complete"
  }
}
```

**Requirements**
- Booking must be in 'initiated' status
- User must own the booking or be admin

**Workflow Notes**
- Changes status to 'confirmed'
- Emits `BookingConfirmed` event
- Booking is now ready for payment

---

#### POST /bookings/{id}/complete (Step 3: Complete)
Complete a confirmed booking after payment.

**Response (200)**
```json
{
  "success": true,
  "message": "Booking completed successfully",
  "data": { ... }
}
```

**Requirements**
- Booking must be in 'confirmed' status
- Must have at least one completed payment

---

#### POST /bookings/{id}/cancel
Cancel a booking.

**Response (200)**
```json
{
  "success": true,
  "message": "Booking cancelled successfully",
  "data": { ... }
}
```

**Requirements**
- Cannot cancel 'completed' or 'cancelled' bookings
- User must own the booking or be admin

**Workflow Notes**
- Emits `BookingCancelled` event
- Sends cancellation email
- Payment can be refunded separately

---

#### GET /bookings
List user's bookings (or all for admin).

**Response (200)**
```json
{
  "success": true,
  "data": {
    "data": [ ... ],
    "pagination": { ... }
  }
}
```

---

#### GET /bookings/{id}
Get specific booking details.

**Response (200)**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 1,
    "room": { ... },
    "services": [ ... ],
    ...
  }
}
```

---

### Payment Endpoints

#### POST /payments
Create a payment for a booking.

**Request Body**
```json
{
  "booking_id": 1
}
```

**Response (201)**
```json
{
  "success": true,
  "message": "Payment created successfully",
  "data": {
    "id": 1,
    "booking_id": 1,
    "amount": 450.00,
    "status": "pending",
    "sbp_payment_id": "sbp_123456",
    "metadata": {
      "payment_url": "https://payment.sbp.local/pay/..."
    }
  }
}
```

**Workflow Notes**
- Creates payment record
- Integrates with SBP payment gateway
- Returns payment link for user
- Status starts as 'pending'

---

#### POST /payments/{id}/verify
Verify payment status and process if completed.

**Response (200)**
```json
{
  "success": true,
  "message": "Payment verified and processed",
  "data": {
    "id": 1,
    "status": "completed",
    "processed_at": "2025-01-20T10:30:00Z"
  }
}
```

**Workflow Notes**
- Queries SBP for current payment status
- Updates payment status
- If completed:
  - Sets booking to 'confirmed'
  - Emits `PaymentProcessed` event
  - Sends notification

---

#### GET /payments
List user's payments (or all for admin).

---

#### GET /payments/{id}
Get specific payment details.

---

#### POST /webhooks/payment/sbp-callback (Webhook)
Handle SBP payment callbacks.

**Headers Required**
```
X-Webhook-Signature: {HMAC-SHA256 signature}
```

**Request Body**
```json
{
  "payment_id": "sbp_123456",
  "status": "completed",
  "reason": null
}
```

**Response (200)**
```json
{
  "success": true,
  "message": "Webhook processed"
}
```

**Security**
- Signature validation using HMAC-SHA256
- Secret from `SBP_WEBHOOK_SECRET` env var
- Rejects unsigned or invalid requests

---

### User Endpoints (Admin Only)

#### GET /users
List all users.

**Query Parameters**
- `page`: Page number
- `per_page`: Items per page

---

#### GET /users/{id}
Get specific user details.

---

#### PUT /users/{id}
Update user information.

**Request Body** (users can only update their own name/phone)
```json
{
  "name": "Updated Name",
  "phone": "+9876543210"
}
```

**Admin-specific fields**
```json
{
  "role": "admin"
}
```

---

#### DELETE /users/{id}
Delete a user (admin only).

---

### Notification Endpoints

#### GET /notifications
List current user's notifications.

**Query Parameters**
- `page`: Page number
- `per_page`: Items per page

**Response (200)**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "user_id": 1,
        "type": "booking.created",
        "title": "Booking Created",
        "message": "Your booking RES-ABC123 has been created.",
        "status": "unread",
        "read_at": null,
        "created_at": "2025-01-20T10:00:00Z"
      }
    ],
    "pagination": { ... }
  }
}
```

---

#### GET /notifications/{id}
Get specific notification (marks as read).

**Response (200)**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "read",
    "read_at": "2025-01-20T10:05:00Z",
    ...
  }
}
```

**Behavior**
- Automatically marks notification as read when viewed

---

#### GET /users/{user_id}/notifications (Admin Only)
Get notifications for a specific user.

---

## Events & Broadcasting

### Event Broadcasting

The API broadcasts events to WebSocket channels for real-time updates.

**Broadcast Channels**
- `bookings.{user_id}`: Booking events for specific user
- `payments.{user_id}`: Payment events for specific user

**Event Subscription Example (JavaScript)**
```javascript
Echo.private(`bookings.${userId}`)
    .listen('BookingCreated', (e) => {
        console.log('Booking created:', e.booking_id);
    })
    .listen('BookingConfirmed', (e) => {
        console.log('Booking confirmed:', e.booking_id);
    });
```

### Available Events

#### BookingCreated
Emitted when a booking is initiated.

**Payload**
```json
{
  "booking_id": 1,
  "reservation_code": "RES-ABC123",
  "user_id": 1,
  "room_id": 1,
  "status": "initiated"
}
```

#### BookingConfirmed
Emitted when a booking is confirmed.

**Payload**
```json
{
  "booking_id": 1,
  "reservation_code": "RES-ABC123",
  "status": "confirmed"
}
```

#### BookingCancelled
Emitted when a booking is cancelled.

#### PaymentProcessed
Emitted when a payment is successfully processed.

**Payload**
```json
{
  "payment_id": 1,
  "booking_id": 1,
  "amount": 450.00,
  "status": "completed"
}
```

## Email Notifications

The API sends queued emails for important events.

### Booking Confirmation Email
Sent when a booking is created.

**Recipient**: User's email
**Subject**: "Booking Confirmation - RES-ABC123"
**Content**: Booking details, dates, total price, next steps

### Booking Cancellation Email
Sent when a booking is cancelled.

**Recipient**: User's email
**Subject**: "Booking Cancelled - RES-ABC123"
**Content**: Cancellation confirmation, refund information

### Booking Reminder Email
Sent days before check-in (can be scheduled).

**Recipient**: User's email
**Subject**: "Booking Reminder - RES-ABC123"
**Content**: Check-in details, reservation code, hotel information

## Payment Integration

### SBP Payment Gateway

The API integrates with the Russian SBP (Fast Payment System) for secure payments.

#### Flow

1. **Create Payment**
   - User initiates payment for booking
   - API creates payment record and contacts SBP
   - Returns payment URL to user

2. **User Payment**
   - User is redirected to SBP portal
   - Completes payment securely
   - Returns to application

3. **Webhook Callback**
   - SBP sends payment status to webhook
   - API validates signature
   - Updates payment status
   - Completes booking if payment successful

#### Security

- HMAC-SHA256 signature validation
- Secret rotation recommended
- Webhook signature verification required
- Payment records encrypted

#### Testing

Test mode credentials (no real payments):
```
SBP_API_KEY=test_key
SBP_API_SECRET=test_secret
SBP_MERCHANT_ID=test_merchant
SBP_WEBHOOK_SECRET=test_webhook_secret
```

## Error Handling

### Validation Errors

Requests that don't pass validation return a 422 status with error details:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["Email already exists"],
    "password": ["Password must be at least 8 characters"]
  }
}
```

### Authorization Errors

Requests from unauthorized users return 403:

```json
{
  "success": false,
  "message": "Unauthorized"
}
```

### Not Found Errors

Requests for non-existent resources return 404:

```json
{
  "success": false,
  "message": "Not Found"
}
```

### Business Logic Errors

Invalid operations return appropriate error messages:

```json
{
  "success": false,
  "message": "Only initiated bookings can be confirmed"
}
```

## Testing Guide

### Running Tests

```bash
# All tests
php artisan test

# Specific test class
php artisan test tests/Feature/BookingTest.php

# With coverage
php artisan test --coverage

# Specific test method
php artisan test tests/Feature/AuthTest.php --filter test_user_can_register
```

### Test Coverage

- **AuthTest**: Registration, login, password reset, authentication
- **BookingTest**: Booking workflow, services, availability checks
- **PaymentTest**: Payment creation, verification, webhook handling
- **AdminTest**: Admin operations, role-based access control

### Example Test Request

```php
public function test_user_can_create_booking()
{
    $user = User::factory()->create();
    $room = Room::factory()->create();
    $token = $user->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/bookings', [
            'room_id' => $room->id,
            'check_in_date' => now()->addDays(1)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'number_of_guests' => 2,
        ]);

    $response->assertStatus(201);
}
```

## Rate Limiting (Future)

Rate limiting can be implemented using Laravel's built-in throttling:

```php
Route::middleware('throttle:60,1')->group(function () {
    // Limited endpoints
});
```

## Pagination

List endpoints support pagination with default 15 items per page:

**Response**
```json
{
  "success": true,
  "data": {
    "data": [ ... ],
    "links": {
      "first": "...",
      "last": "...",
      "prev": "...",
      "next": "..."
    },
    "meta": {
      "current_page": 1,
      "from": 1,
      "last_page": 5,
      "per_page": 15,
      "to": 15,
      "total": 72
    }
  }
}
```

## Database Schema

### Key Relationships

```
User
  ├── hasMany(Booking)
  ├── hasMany(Payment)
  └── hasMany(Notification)

Room
  └── hasMany(Booking)

Service
  └── belongsToMany(Booking) [through booking_services]

Booking
  ├── belongsTo(User)
  ├── belongsTo(Room)
  ├── belongsToMany(Service)
  └── hasMany(Payment)

Payment
  ├── belongsTo(Booking)
  └── belongsTo(User)

Notification
  └── belongsTo(User)
```

## Conclusion

This API provides a complete, secure, and scalable solution for managing hotel bookings. All endpoints are thoroughly tested, well-documented, and follow REST best practices.

For more information, refer to the [README.md](../README.md) and [INSTALLATION.md](./INSTALLATION.md) files.
