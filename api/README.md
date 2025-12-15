# Booking API

A comprehensive REST API built with Laravel for managing room bookings, payments, and user notifications.

## Features

- **Authentication & Authorization**: User registration, login, password reset using Laravel Sanctum tokens
- **Role-Based Access Control**: Admin and guest roles with policy-based authorization
- **Room Management**: CRUD operations for rooms with availability checking
- **Service Management**: CRUD operations for ancillary services
- **Booking Workflow**: 3-step booking process (initiate, confirm, complete)
- **Payment Processing**: SBP payment gateway integration with webhook support
- **Notifications**: User notification logging and retrieval
- **Mail Support**: Queued emails for booking confirmations, cancellations, and reminders
- **Event Broadcasting**: Real-time booking and payment events via WebSocket
- **API Documentation**: OpenAPI/Swagger documentation

## Technology Stack

- **Framework**: Laravel 11
- **Authentication**: Laravel Sanctum
- **Database**: SQLite (default), MySQL, PostgreSQL
- **Mail**: Configurable mail driver (log, SMTP, etc.)
- **Queue**: Database queue driver
- **Broadcasting**: Redis Pub/Sub
- **API Documentation**: OpenAPI/Swagger

## Installation

### Requirements

- PHP 8.2+
- Composer
- SQLite or MySQL/PostgreSQL

### Setup

1. Clone the repository and navigate to the api directory:
```bash
cd /api
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Run database migrations:
```bash
php artisan migrate
```

6. Seed test data (optional):
```bash
php artisan db:seed
```

7. Start the development server:
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## API Endpoints

### Authentication

```
POST   /api/auth/register           - Register new user
POST   /api/auth/login              - Login user
GET    /api/auth/me                 - Get current user profile
POST   /api/auth/logout             - Logout user
POST   /api/auth/password-reset     - Request password reset
POST   /api/auth/password-reset/confirm - Confirm password reset
```

### Rooms

```
GET    /api/rooms                   - List all rooms
POST   /api/rooms                   - Create room (admin only)
GET    /api/rooms/{id}              - Get room details
PUT    /api/rooms/{id}              - Update room (admin only)
DELETE /api/rooms/{id}              - Delete room (admin only)
GET    /api/rooms/{id}/availability - Check room availability
```

### Services

```
GET    /api/services                - List all services
POST   /api/services                - Create service (admin only)
GET    /api/services/{id}           - Get service details
PUT    /api/services/{id}           - Update service (admin only)
DELETE /api/services/{id}           - Delete service (admin only)
```

### Bookings

```
GET    /api/bookings                - List user's bookings (or all for admin)
POST   /api/bookings                - Initiate new booking (Step 1)
GET    /api/bookings/{id}           - Get booking details
POST   /api/bookings/{id}/confirm   - Confirm booking (Step 2)
POST   /api/bookings/{id}/complete  - Complete booking (Step 3)
POST   /api/bookings/{id}/cancel    - Cancel booking
```

### Payments

```
GET    /api/payments                - List payments
POST   /api/payments                - Create payment for booking
GET    /api/payments/{id}           - Get payment details
POST   /api/payments/{id}/verify    - Verify payment status
POST   /api/webhooks/payment/sbp-callback - SBP webhook (no auth required)
```

### Users (Admin)

```
GET    /api/users                   - List all users
GET    /api/users/{id}              - Get user details
PUT    /api/users/{id}              - Update user
DELETE /api/users/{id}              - Delete user
```

### Notifications

```
GET    /api/notifications           - List notifications for current user
GET    /api/notifications/{id}      - Get notification details
GET    /api/users/{id}/notifications - Get user notifications (admin only)
```

## Usage Examples

### Register a New User

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890"
  }'
```

### Login

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### Create a Room (Admin)

```bash
curl -X POST http://localhost:8000/api/rooms \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "name": "Deluxe Suite",
    "description": "Spacious room with ocean view",
    "capacity": 4,
    "price_per_night": 150.00,
    "status": "available"
  }'
```

### Initiate a Booking (Step 1)

```bash
curl -X POST http://localhost:8000/api/bookings \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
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
  }'
```

### Confirm Booking (Step 2)

```bash
curl -X POST http://localhost:8000/api/bookings/1/confirm \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Create Payment

```bash
curl -X POST http://localhost:8000/api/payments \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "booking_id": 1
  }'
```

### Complete Booking (Step 3 - After Payment)

```bash
curl -X POST http://localhost:8000/api/bookings/1/complete \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Check Room Availability

```bash
curl -X GET 'http://localhost:8000/api/rooms/1/availability?check_in_date=2025-01-20&check_out_date=2025-01-23' \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Booking Workflow

The booking workflow consists of 3 steps:

1. **Initiate Booking** - Create a reservation with room and service details
   - Validates room availability
   - Calculates total price
   - Generates reservation code
   - Status: `initiated`

2. **Confirm Booking** - Lock in the booking
   - Can only confirm initiated bookings
   - Status: `confirmed`

3. **Complete Booking** - Finalize after payment
   - Requires completed payment
   - Status: `completed`

Users can cancel bookings at any time before completion.

## Payment Processing

The API integrates with SBP (Russian payment system) for payment processing:

1. **Create Payment** - Initialize payment with booking total
2. **Payment Processing** - User completes payment on SBP portal
3. **Webhook Callback** - SBP sends payment status to `/api/webhooks/payment/sbp-callback`
4. **Status Update** - Payment status is updated, booking can be completed

### Webhook Signature Validation

The API validates webhook signatures using HMAC-SHA256:

```php
$signature = $request->header('X-Webhook-Signature');
$payload = $request->getContent();
$expectedSignature = hash_hmac('sha256', $payload, config('services.sbp.webhook_secret'));
```

## Events

The API emits events that can be broadcast via WebSocket or pub-sub:

- `BookingCreated` - When a booking is initiated
- `BookingConfirmed` - When a booking is confirmed
- `BookingCancelled` - When a booking is cancelled
- `PaymentProcessed` - When a payment is completed

Events are broadcast to private channels:
- `bookings.{user_id}` - Booking events for specific user
- `payments.{user_id}` - Payment events for specific user

## Database

### Key Tables

- **users** - User accounts with roles (admin/guest)
- **rooms** - Room inventory with pricing
- **services** - Ancillary services available for booking
- **bookings** - Booking records with workflow status
- **booking_services** - Pivot table linking services to bookings
- **payments** - Payment records with SBP integration
- **notifications** - User notifications log

## Testing

Run the test suite:

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/AuthTest.php

# Run with coverage
php artisan test --coverage
```

### Test Coverage

- **AuthTest.php** - Registration, login, password reset, authentication
- **BookingTest.php** - Booking creation, confirmation, cancellation, services
- **AdminTest.php** - Admin operations, role-based access control

## Configuration

### Environment Variables

Key configuration variables in `.env`:

```
APP_NAME=BookingAPI
APP_URL=http://localhost:8000

DB_CONNECTION=sqlite
DB_DATABASE=database.sqlite

MAIL_DRIVER=log
MAIL_FROM_ADDRESS=noreply@booking.local

SBP_API_KEY=your_sbp_key
SBP_API_SECRET=your_sbp_secret
SBP_MERCHANT_ID=your_merchant_id
SBP_WEBHOOK_SECRET=your_webhook_secret
```

## Authorization Policies

The API uses Laravel policies for authorization:

- **BookingPolicy** - View/update own bookings or all if admin
- **PaymentPolicy** - View own payments or all if admin

## Error Handling

All API responses follow a consistent format:

**Success Response:**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

**Error Response:**
```json
{
  "success": false,
  "message": "Error description",
  "errors": { ... }
}
```

HTTP Status Codes:
- `200` - OK
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Unprocessable Entity (Validation Error)
- `500` - Internal Server Error

## Mail Configuration

The API supports multiple mail drivers:

1. **log** - Log emails to file (development)
2. **mailpit** - Local mail testing (includes UI)
3. **smtp** - Production SMTP
4. **ses** - AWS SES

Configure in `.env`:
```
MAIL_DRIVER=mailpit
MAIL_HOST=mailpit
MAIL_PORT=1025
```

## WebSocket Integration

Events are published to Redis pub-sub for real-time WebSocket updates:

```php
// In your WebSocket server, subscribe to channels:
$redis->subscribe('bookings.*', 'payments.*');
```

## API Documentation

Generate OpenAPI/Swagger documentation:

```bash
php artisan swagger:generate
```

Documentation will be available at `/api/documentation`

## Contributing

When adding new features:

1. Create models and migrations
2. Implement controllers and request validation
3. Define policies for authorization
4. Add feature tests
5. Update documentation

## License

MIT License
