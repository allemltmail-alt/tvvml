# Quick Start Guide

Get the Booking API running in 5 minutes.

## Prerequisites

- PHP 8.2+
- Composer
- Git

## Installation

### 1. Clone & Navigate
```bash
cd api
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Setup Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Database
```bash
# Create SQLite database
touch database/database.sqlite

# Run migrations
php artisan migrate

# (Optional) Seed test data
php artisan db:seed
```

### 5. Start Server
```bash
php artisan serve
```

API is now running at `http://localhost:8000`

## First Request

### Register a User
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

Response includes your API token.

### Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

Save the token from response.

### Get Your Profile
```bash
curl -X GET http://localhost:8000/api/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

## Complete Booking Flow

### 1. Check Available Rooms
```bash
curl -X GET http://localhost:8000/api/rooms \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Note the room ID.

### 2. Check Availability
```bash
curl -X GET "http://localhost:8000/api/rooms/1/availability?check_in_date=2025-02-01&check_out_date=2025-02-05" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 3. Create Booking (Step 1)
```bash
curl -X POST http://localhost:8000/api/bookings \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "room_id": 1,
    "check_in_date": "2025-02-01",
    "check_out_date": "2025-02-05",
    "number_of_guests": 2,
    "special_requests": "Room with a view"
  }'
```

Note the booking ID and reservation code.

### 4. Confirm Booking (Step 2)
```bash
curl -X POST http://localhost:8000/api/bookings/1/confirm \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 5. Create Payment
```bash
curl -X POST http://localhost:8000/api/payments \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "booking_id": 1
  }'
```

Response includes payment link.

### 6. Complete Booking (Step 3)
(After payment is verified)
```bash
curl -X POST http://localhost:8000/api/bookings/1/complete \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Testing

### Run All Tests
```bash
php artisan test
```

### Run Specific Test
```bash
php artisan test tests/Feature/BookingTest.php
```

### Watch Test Output
```bash
php artisan test --verbose
```

## Admin Operations

### Create Admin User (Seed)
```bash
php artisan db:seed
# Uses admin@example.com / password123
```

Or manually:
```bash
php artisan tinker
>>> $user = new User;
>>> $user->name = 'Admin';
>>> $user->email = 'admin@example.com';
>>> $user->password = bcrypt('password123');
>>> $user->role = 'admin';
>>> $user->save();
```

### Create Room (Admin)
```bash
curl -X POST http://localhost:8000/api/rooms \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -d '{
    "name": "Deluxe Suite",
    "description": "Spacious ocean view room",
    "capacity": 4,
    "price_per_night": 150.00,
    "status": "available"
  }'
```

### Create Service (Admin)
```bash
curl -X POST http://localhost:8000/api/services \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -d '{
    "name": "Room Service",
    "description": "24/7 room service",
    "price": 25.00,
    "category": "service",
    "available": true
  }'
```

### View All Users (Admin)
```bash
curl -X GET http://localhost:8000/api/users \
  -H "Authorization: Bearer ADMIN_TOKEN"
```

## Postman Collection

Import the provided Postman collection for easy testing:

1. File → Import
2. Select `docs/BookingAPI.postman_collection.json`
3. Set variables:
   - `base_url`: `http://localhost:8000`
   - `token`: Your user token
   - `admin_token`: Admin token
4. Start testing endpoints

## Queue Processing

### Process Email Queue
```bash
php artisan queue:work
```

Emails are queued by default. Without queue worker, they log to file.

## Clearing Cache

```bash
# Clear all cache
php artisan cache:clear

# Clear config cache
php artisan config:clear

# Optimize (production)
php artisan optimize
```

## Database

### Fresh Database
```bash
# Reset and seed
php artisan migrate:fresh --seed
```

### Database Migrations
```bash
# Run migrations
php artisan migrate

# Rollback last batch
php artisan migrate:rollback

# Rollback all
php artisan migrate:reset
```

### Tinker (Interactive Shell)
```bash
php artisan tinker
>>> User::all()
>>> Booking::with('room', 'user')->get()
>>> exit()
```

## Common Issues

### Port 8000 Already in Use
```bash
# Use different port
php artisan serve --port=8001
```

### Database File Not Found
```bash
# Create it
touch database/database.sqlite
php artisan migrate
```

### Key Not Generated
```bash
php artisan key:generate
```

### Migration Errors
```bash
# Check migrations
php artisan migrate:status

# Rollback and try again
php artisan migrate:reset
php artisan migrate
```

## Configuration

### Change Mail Driver
Edit `.env`:
```
MAIL_DRIVER=log          # Log to file
MAIL_DRIVER=smtp         # SMTP server
MAIL_DRIVER=mailpit      # Local testing UI
```

### Change Database
```
# MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=booking_api
DB_USERNAME=root
DB_PASSWORD=

# PostgreSQL
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_DATABASE=booking_api
DB_USERNAME=postgres
```

## Documentation

- [README.md](./README.md) - Full API reference
- [API_DOCUMENTATION.md](./docs/API_DOCUMENTATION.md) - Complete endpoint docs
- [INSTALLATION.md](./INSTALLATION.md) - Detailed setup guide
- [ARCHITECTURE.md](./ARCHITECTURE.md) - System design

## Next Steps

1. ✅ API running
2. ✅ First booking created
3. Read [API Documentation](./docs/API_DOCUMENTATION.md)
4. Explore [Postman Collection](./docs/BookingAPI.postman_collection.json)
5. Review [Architecture](./ARCHITECTURE.md)
6. Check [Code Examples](./README.md#usage-examples)

## Support

Check the `storage/logs/laravel.log` for debugging:

```bash
tail -f storage/logs/laravel.log
```

## Production Deployment

When ready for production:

1. Set `APP_ENV=production`
2. Set `APP_DEBUG=false`
3. Configure proper database (MySQL/PostgreSQL)
4. Set up mail service (SMTP or SES)
5. Use Redis for queue and cache
6. Set strong SBP credentials
7. Enable HTTPS
8. Run: `php artisan optimize`
9. Start queue worker: `php artisan queue:work`

## Command Cheat Sheet

```bash
# Server
php artisan serve                    # Start dev server
php artisan serve --port=8001        # Use different port

# Database
php artisan migrate                  # Run migrations
php artisan migrate:fresh --seed     # Reset with seed
php artisan tinker                   # Interactive shell
php artisan db:seed                  # Run seeders

# Testing
php artisan test                     # Run tests
php artisan test --coverage          # With coverage
php artisan test tests/Feature/AuthTest.php  # Specific test

# Queue
php artisan queue:work               # Process jobs
php artisan queue:failed             # View failed jobs

# Cache & Config
php artisan cache:clear              # Clear cache
php artisan config:clear             # Clear config cache
php artisan optimize                 # Optimize for production

# Utilities
php artisan make:model Name          # Create model
php artisan make:migration table      # Create migration
php artisan make:controller Name     # Create controller
php artisan list                     # List all commands

# Cleanup
php artisan storage:link             # Create storage symlink
php artisan view:clear               # Clear view cache
```

---

**Happy coding!** 🚀

For more details, see the complete documentation in this directory.
