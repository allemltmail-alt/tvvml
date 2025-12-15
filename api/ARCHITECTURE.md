# Booking API - Architecture & Design Document

## Executive Summary

The Booking API is a modern, production-ready REST API built with Laravel 11 that manages hotel bookings, room inventory, services, payments, and user notifications. It implements a complete 3-step booking workflow with integrated payment processing via the Russian SBP (Fast Payment System) and supports real-time updates through event broadcasting.

## Architecture Overview

### Architectural Pattern: MVC + Event-Driven

The application follows the Model-View-Controller (MVC) pattern adapted for API development, with event-driven architecture for asynchronous operations.

```
Request → Route → Middleware → Controller → Request Validation
                                   ↓
                        Business Logic (Services)
                                   ↓
                        Data Access (Models/Eloquent)
                                   ↓
                        Database → Event Dispatch
                                   ↓
                        Listeners (Emails, Notifications)
                                   ↓
Response ← JSON Serialization
```

## Core Components

### 1. Models (Data Layer)

**User** - Application users with role-based access
```php
class User extends Authenticatable {
    hasMany(Booking)
    hasMany(Payment)
    hasMany(Notification)
    role: 'admin' | 'guest'
}
```

**Room** - Available rooms for booking
```php
class Room extends Model {
    hasMany(Booking)
    methods: isAvailable($checkIn, $checkOut)
}
```

**Service** - Optional services (room service, spa, etc.)
```php
class Service extends Model {
    belongsToMany(Booking)
}
```

**Booking** - User reservations
```php
class Booking extends Model {
    status: 'initiated' | 'confirmed' | 'completed' | 'cancelled'
    belongsTo(User)
    belongsTo(Room)
    belongsToMany(Service)
    hasMany(Payment)
    reservation_code: unique identifier
}
```

**Payment** - Payment records with SBP integration
```php
class Payment extends Model {
    status: 'pending' | 'processing' | 'completed' | 'failed' | 'refunded'
    belongsTo(Booking)
    belongs To(User)
    sbp_payment_id: external reference
}
```

**Notification** - User notification log
```php
class Notification extends Model {
    type: 'booking.created' | 'booking.cancelled' | 'payment.processed'
    status: 'unread' | 'read'
    related_entity_type & related_entity_id for polymorphic relations
}
```

### 2. Controllers (HTTP Layer)

**Structure**
```
Http/Controllers/
├── Auth/AuthController.php        (register, login, logout, profile)
├── Auth/PasswordResetController.php (password reset flow)
├── RoomController.php              (CRUD + availability check)
├── ServiceController.php            (CRUD)
├── BookingController.php            (3-step workflow + cancellation)
├── PaymentController.php            (payment creation, verification, webhooks)
├── UserController.php               (admin user management)
└── NotificationController.php       (notification retrieval)
```

**Responsibilities**
- Receive HTTP requests
- Validate input via Request classes
- Call business logic via Services
- Format JSON responses
- Handle authorization via Policies

### 3. Request Validation

All API inputs are validated before processing:

```php
class BookingInitiateRequest extends FormRequest {
    // Validates:
    // - room_id exists and is valid
    // - dates are valid and room is available
    // - guests count is reasonable
    // - services exist and have valid quantities
}
```

**Benefits**
- Early error detection
- Consistent validation rules
- Reusable across endpoints
- Clear error messages to clients

### 4. Services (Business Logic)

**SbpIntegrationService**
```php
class SbpIntegrationService {
    createPayment(array $data)      // Initiate SBP payment
    verifyPayment(string $paymentId) // Check payment status
    refundPayment(string $paymentId) // Process refund
    validateWebhookSignature()       // Security validation
}
```

**PaymentService**
```php
class PaymentService {
    createPayment(Booking $booking, float $amount)
    processPayment(Payment $payment)
    handleWebhookCallback(array $data)
    refundPayment(Payment $payment)
}
```

### 5. Policies (Authorization)

**BookingPolicy**
```php
can view(User $user, Booking $booking) {
    return $user->isAdmin() || $user->id === $booking->user_id
}
```

**PaymentPolicy**
```php
can view(User $user, Payment $payment) {
    return $user->isAdmin() || $user->id === $payment->user_id
}
```

### 6. Events & Listeners

**Event Flow**
```
Action (e.g., create booking) → Event Dispatch → Listeners
                                                      ↓
                                        ├─ Send Email
                                        ├─ Create Notification
                                        ├─ Broadcast via WebSocket
                                        └─ Update related records
```

**Events**
- `BookingCreated` - When booking is initiated
- `BookingConfirmed` - When booking is confirmed
- `BookingCancelled` - When booking is cancelled
- `PaymentProcessed` - When payment completes successfully

**Listeners**
- `SendBookingConfirmationEmail` - Sends confirmation to user
- `SendBookingCancellationEmail` - Sends cancellation notice
- `SendPaymentNotification` - Logs payment notification

### 7. Database Schema

**Design Principles**
- Normalized structure with proper relationships
- Soft deletes for audit trail
- Polymorphic relations for notifications
- Proper indexing on foreign keys and frequently queried fields

**Key Tables**
1. `users` - User accounts and credentials
2. `rooms` - Room inventory
3. `services` - Available services
4. `bookings` - Main booking records
5. `booking_services` - Many-to-many relationship
6. `payments` - Payment records and SBP integration
7. `notifications` - Notification log
8. `password_reset_tokens` - Password reset flow
9. `jobs` & `failed_jobs` - Queue processing

## Booking Workflow

### Step 1: Initiate (POST /api/bookings)

**Process**
1. Validate request (room exists, dates valid, guests count reasonable)
2. Check room availability for date range
3. Calculate total price (room + services)
4. Create booking record with status='initiated'
5. Generate unique reservation code
6. Dispatch `BookingCreated` event
7. Return booking details with next step

**Validations**
- Check-in date must be today or later
- Check-out date must be after check-in date
- Room must be available for entire date range
- Number of guests must be 1-10
- Services must exist in database

### Step 2: Confirm (POST /api/bookings/{id}/confirm)

**Process**
1. Verify booking exists and belongs to user (or user is admin)
2. Check booking status is 'initiated'
3. Update status to 'confirmed'
4. Dispatch `BookingConfirmed` event
5. Return updated booking

**State Transition**: initiated → confirmed

### Step 3: Complete (POST /api/bookings/{id}/complete)

**Process**
1. Verify booking exists and belongs to user
2. Check booking status is 'confirmed'
3. Verify at least one completed payment exists
4. Update status to 'completed'
5. Return completion confirmation

**State Transition**: confirmed → completed

### Cancellation (POST /api/bookings/{id}/cancel)

**Process**
1. Verify booking belongs to user or user is admin
2. Check booking is not already 'completed' or 'cancelled'
3. Update status to 'cancelled'
4. Dispatch `BookingCancelled` event
5. Optionally trigger refund

**State Transition**: initiated/confirmed → cancelled

## Payment Integration

### SBP (Fast Payment System) Flow

```
1. Create Payment
   ├─ Create payment record (status=pending)
   ├─ Call SBP API to initiate payment
   ├─ Store SBP payment ID
   └─ Return payment URL to user

2. User Payment
   ├─ User visits SBP payment URL
   ├─ Completes payment securely
   └─ SBP processes transaction

3. Webhook Callback
   ├─ SBP sends payment status to API
   ├─ Validate HMAC-SHA256 signature
   ├─ Update payment status
   ├─ If successful:
   │  ├─ Update booking to 'confirmed'
   │  ├─ Dispatch PaymentProcessed event
   │  └─ Send notification
   └─ If failed:
      ├─ Log failure reason
      └─ Keep payment as 'failed'
```

### Security

**Webhook Signature Validation**
```php
// SBP sends: X-Webhook-Signature header
// API validates:
$expectedSignature = hash_hmac(
    'sha256',
    $payload,
    config('services.sbp.webhook_secret')
);
hash_equals($expectedSignature, $signature);
```

## Authentication & Authorization

### Token-Based Authentication

**Flow**
1. User registers → Create user, return Sanctum token
2. User logs in → Authenticate credentials, return token
3. Subsequent requests → Include token in Authorization header
4. API verifies token → Route to protected endpoint

**Token Format**
```
Authorization: Bearer {token}
```

**Token Storage** (by Laravel Sanctum)
- Stored in `personal_access_tokens` table
- Associated with user record
- Can be revoked individually
- Support for multiple tokens per user

### Role-Based Access Control

**Implementation**
```php
// In controller
if (!auth()->user()->isAdmin()) {
    return response()->json(['message' => 'Unauthorized'], 403);
}

// In routes
Route::middleware('can:manage-users')->group(function () {
    // Only for authorized users
});
```

## Email & Notification System

### Email Sending

**Architecture**
- Mailable classes for each email type
- Queued for background processing
- Configurable mail drivers

**Email Types**
1. `BookingConfirmation` - Sent on booking creation
2. `BookingCancellation` - Sent on cancellation
3. `BookingReminder` - Sent days before check-in

**Queue Processing**
```php
// In Mail class:
class BookingConfirmation extends Mailable {
    use Queueable; // Will be queued
}

// Process queue:
php artisan queue:work
```

### In-App Notifications

**Notification Log** (Database)
- Persistent record of all notifications
- Type, title, message stored
- Reference to related entity
- Read/unread status tracking
- Sent via webhook listeners

## Event Broadcasting

### Real-Time Updates

**Channel Structure**
```
bookings.{user_id}  → Booking events for specific user
payments.{user_id}  → Payment events for specific user
```

**Broadcasting Technology**
- Laravel Broadcasting with Redis pub-sub
- Private channels for user isolation
- Events include relevant data payload

**Client Implementation** (JavaScript)
```javascript
Echo.private(`bookings.${userId}`)
    .listen('BookingCreated', (e) => {
        console.log('Booking created:', e.booking_id);
    });
```

## API Response Handling

### Consistent Response Format

**Success (2xx)**
```json
{
  "success": true,
  "message": "Operation description",
  "data": { ... }
}
```

**Error (4xx, 5xx)**
```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    "field": ["Specific error message"]
  }
}
```

### HTTP Status Codes

| Code | Usage |
|------|-------|
| 200  | GET, successful action |
| 201  | Resource created |
| 400  | Bad request |
| 401  | Unauthenticated |
| 403  | Unauthorized (insufficient permissions) |
| 404  | Resource not found |
| 422  | Validation failed |
| 500  | Server error |

## Testing Architecture

### Test Pyramid

```
Feature Tests (Integration)
    ├── AuthTest
    ├── BookingTest
    ├── PaymentTest
    └── AdminTest

Unit Tests (if added)
    └── Service/Model tests
```

### Testing Tools

**Framework**: PHPUnit with Laravel test helpers

**Database**: SQLite in-memory for isolation

**Key Traits**
- `RefreshDatabase` - Migrate and rollback for each test
- `Faker` - Generate realistic test data
- Factories - Consistent model generation

### Test Coverage

| Class | Coverage |
|-------|----------|
| AuthTest | Registration, login, password reset |
| BookingTest | Full booking workflow, availability |
| PaymentTest | Payment creation, webhook handling |
| AdminTest | Admin operations, role enforcement |

## Middleware Stack

**Global Middleware**
- Validate post size
- Convert empty strings to null

**API Route Middleware**
- EnsureFrontendRequestsAreStateful (Sanctum)
- Throttle (rate limiting)
- SubstituteBindings (route model binding)

## Error Handling Strategy

### Exception Handling

**Validation Exceptions** (422)
```
Request validation fails → FormRequest validates
                        → Returns 422 with errors
```

**Authorization Exceptions** (403)
```
Policy check fails → throw AuthorizationException
                  → Returns 403
```

**Not Found Exceptions** (404)
```
Model not found → Eloquent throws ModelNotFoundException
               → Returns 404
```

**Business Logic Errors** (422)
```
Invalid operation → Return error response with message
```

## Deployment Considerations

### Environment-Specific Configuration

**Development**
- `APP_DEBUG=true`
- `MAIL_DRIVER=log`
- SQLite database
- Sync queue

**Production**
- `APP_DEBUG=false`
- `MAIL_DRIVER=smtp` or SES
- MySQL/PostgreSQL
- Redis/AWS SQS for queues
- HTTPS enforced

### Security Measures

1. **Password Hashing**: bcrypt
2. **API Token**: Sanctum (secure HTTP-only cookies or bearer tokens)
3. **Webhook Validation**: HMAC-SHA256 signatures
4. **Input Validation**: All user inputs validated
5. **SQL Injection Prevention**: Eloquent ORM prevents SQL injection
6. **CORS**: Can be configured if needed
7. **Rate Limiting**: Built-in throttling middleware

## Extensibility Points

### Adding New Features

**New Resource Type**
1. Create Model with relationships
2. Create Migration for table
3. Create Controller with CRUD
4. Create Request validation classes
5. Create Policy for authorization
6. Add routes
7. Write tests

**New Events/Listeners**
1. Create Event class
2. Create Listener class
3. Register in EventServiceProvider
4. Dispatch event from appropriate location

**New Payment Methods**
1. Create integration service (similar to SbpIntegrationService)
2. Update PaymentService to support new method
3. Add webhook handler for new method
4. Update configuration

## Performance Considerations

### Database Optimization

- Indexes on foreign keys and frequently queried fields
- Eager loading relations to prevent N+1 queries
- Pagination for large result sets

### Caching Opportunities

- Room/Service lists (static content)
- User profile data
- Notification counts

### Queue Processing

- Email sending (background)
- Notification creation (async)
- Report generation (if added)

## Monitoring & Logging

**Log Channels**
- `stack` - Multiple destinations
- `single` - Single file
- `daily` - Daily rotation

**Log Levels**
- `debug` - Development details
- `info` - General information
- `warning` - Unexpected issues
- `error` - Application errors
- `critical` - System-level issues

## Conclusion

The Booking API is built with modern Laravel best practices, emphasizing:
- **Separation of Concerns** - Clear responsibility boundaries
- **DRY Principle** - Reusable components (traits, services)
- **SOLID Principles** - Especially dependency injection
- **Testability** - Comprehensive test coverage
- **Scalability** - Queue processing, caching opportunities
- **Security** - Input validation, authorization, secure payments
- **Documentation** - Inline comments, API docs, examples

This architecture supports growth and maintenance while keeping the codebase manageable and secure.
