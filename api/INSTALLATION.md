# Installation Guide

## Prerequisites

- PHP 8.2 or higher
- Composer
- Git
- SQLite (included in PHP) or MySQL/PostgreSQL

## Step-by-Step Setup

### 1. Clone the Repository

```bash
git clone <repository-url>
cd api
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

Copy the environment file and generate the application key:

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure Database

By default, the API uses SQLite. To change the database:

**For SQLite (default):**
```bash
# The database file will be created automatically
touch database/database.sqlite
```

**For MySQL:**
Update your `.env` file:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=booking_api
DB_USERNAME=root
DB_PASSWORD=your_password
```

**For PostgreSQL:**
Update your `.env` file:
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=booking_api
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

### 5. Run Migrations

```bash
php artisan migrate
```

This will create all necessary tables in your database.

### 6. Seed Initial Data (Optional)

```bash
php artisan db:seed
```

This will create:
- 1 admin user: `admin@example.com` (password: `password123`)
- 10 regular users
- 5 sample rooms
- 8 sample services

### 7. Start Development Server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## Configuring Services

### SBP Payment Gateway

Update your `.env` file with SBP credentials:

```
SBP_API_KEY=your_api_key
SBP_API_SECRET=your_api_secret
SBP_MERCHANT_ID=your_merchant_id
SBP_WEBHOOK_SECRET=your_webhook_secret
```

### Mail Configuration

Configure your preferred mail driver:

**Using Log (Development):**
```
MAIL_DRIVER=log
MAIL_FROM_ADDRESS=noreply@booking.local
```

**Using Mailpit (Local Testing):**
```
MAIL_DRIVER=mailpit
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS=noreply@booking.local
```

**Using SMTP:**
```
MAIL_DRIVER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@booking.local
```

### Queue Configuration

By default, queues use the database driver for simplicity:

```
QUEUE_CONNECTION=database
```

To process queued jobs:

```bash
php artisan queue:work
```

For production, consider using Redis or AWS SQS.

## Running Tests

Run the test suite to verify everything is working:

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/AuthTest.php

# Run with coverage report
php artisan test --coverage
```

## Troubleshooting

### Permission Issues

If you encounter permission issues, ensure the `storage` and `bootstrap/cache` directories are writable:

```bash
chmod -R 775 storage bootstrap/cache
```

### Database Connection Error

Ensure your database credentials are correct in `.env` and the database server is running.

### Missing Dependencies

If you get missing class errors, run:

```bash
composer dump-autoload
```

### Clear Cache

If you make configuration changes and things don't work:

```bash
php artisan config:clear
php artisan cache:clear
```

## Testing the API

You can use the provided Postman collection to test the API:

1. Import `docs/BookingAPI.postman_collection.json` into Postman
2. Set the `base_url` variable to `http://localhost:8000`
3. Register or login to get a token
4. Use the token in the `token` variable
5. Test each endpoint

Or use cURL:

```bash
# Register
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'

# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'
```

## Production Deployment

For production:

1. Set `APP_DEBUG=false` in `.env`
2. Set `APP_ENV=production`
3. Use a production database (MySQL/PostgreSQL)
4. Configure a mail service (SendGrid, AWS SES, etc.)
5. Set up a queue worker for background jobs
6. Configure proper logging
7. Use HTTPS and set `APP_URL` to your domain
8. Set strong `SBP_WEBHOOK_SECRET` and other credentials

## Additional Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Sanctum Documentation](https://laravel.com/docs/sanctum)
- [API README](./README.md)
