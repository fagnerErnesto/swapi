# Lawn Starter Application

A modern Laravel 12 application with Vue 3, Inertia.js, and TypeScript, providing a seamless single-page application experience with server-side power.

## 📋 Overview

Lawn Starter is a full-stack web application that demonstrates modern web development practices with a complete authentication system and external API integrations. Built with **Test-Driven Development (TDD)** principles, it showcases clean architecture, SOLID principles, and best practices for both backend and frontend development.

### What It Does

- **🔐 User Authentication**: Complete session-based authentication system with registration, login, and secure logout functionality
- **🌟 Star Wars API Integration**: Browse Star Wars characters and films through a beautifully integrated SWAPI (Star Wars API) interface
- **📚 RESTful API**: Fully documented REST API with OpenAPI/Swagger specification for easy integration and testing
- **⚡ Real-time SPA Experience**: Lightning-fast single-page application using Inertia.js for seamless navigation without page reloads
- **✅ Production-Ready**: Comprehensive test coverage with both backend (PHPUnit) and frontend (Vitest) testing

### Key Features

- **Authentication & Authorization**: Registration, login, logout with bcrypt password hashing, CSRF protection, and session management
- **SWAPI Integration**: Search and browse Star Wars people and films with pagination, filtering, and extended details
- **API Documentation**: Interactive Swagger UI with complete endpoint documentation at `/api/documentation`
- **Responsive Design**: Mobile-first design using Tailwind CSS 4 with a clean, modern interface
- **Type Safety**: Full TypeScript implementation on the frontend with strict type checking
- **Docker Support**: One-command deployment with Docker Compose for consistent development environments

## Tech Stack

- **Backend**: Laravel 12 (PHP 8.4)
- **Frontend**: Vue 3 with TypeScript & Composition API
- **UI**: Tailwind CSS 4
- **State**: Inertia.js for SPA experience
- **Database**: MySQL 8.0
- **Auth**: Laravel Passport (OAuth2)
- **Testing**: PHPUnit (backend), Vitest (frontend)

---

## 🚀 Quick Start (Recommended: Docker)

### Prerequisites

- Docker & Docker Compose installed
- Ensure ports **8000** (web), **3307** (MySQL), **8025** (Mailhog), and **1025** (SMTP) are available
- **No manual configuration needed** - `.env.example` contains all correct settings

### 1. Start the Application

```bash
# Clone the repository (if you haven't already)
git clone <repository-url>
cd lawn-starter

# Start all services - that's it!
docker compose up -d
```

**What happens automatically:**
- ✅ Copies `.env.example` to `.env` (with correct database credentials already configured)
- ✅ Installs Composer dependencies
- ✅ Installs NPM dependencies  
- ✅ Builds frontend assets (Vite + Vue)
- ✅ Generates application key
- ✅ Waits for MySQL to be ready
- ✅ Runs database migrations
- ✅ Generates Passport OAuth keys and creates personal access client
- ✅ Generates API documentation

**First startup takes 2-3 minutes** while dependencies install and assets build. Subsequent restarts are nearly instant (~5-10 seconds) thanks to cached named volumes.

> **Note:** If you encounter 419 errors on login/logout, clear your browser cookies for `localhost:8000` to resolve stale session issues.

### 2. Access the Application

- **Web Application**: http://localhost:8000
- **API Documentation**: http://localhost:8000/api/documentation
- **Mailhog (Email Testing)**: http://localhost:8025

### 3. Verify Everything Works

```bash
# Check all containers are running and healthy
docker ps --filter "name=lawnapp" --format "table {{.Names}}\t{{.Status}}"
# Expected: lawnapp-php shows "(healthy)", all containers show "Up"

# View setup logs (helpful if first startup takes longer than expected)
docker compose logs php

# Run backend tests (PHPUnit)
docker compose exec php php artisan test

# Run frontend tests (Vitest)
docker compose exec php npm run test
```

**Expected output:** All tests should pass ✅

### Port Conflicts?

If you have port conflicts, you can change them in `.env` before starting:

```env
NGINX_PORT=8000      # Change to any available port (e.g., 8001)
MYSQL_PORT=3307      # External MySQL port (default 3307 to avoid conflicts)
MAILHOG_WEB_PORT=8025
MAILHOG_SMTP_PORT=1025
```

Then restart: `docker compose down && docker compose up -d`

### Troubleshooting

**Assets not loading (blank page)?**
```bash
# Rebuild with fresh volumes
docker compose down -v && docker compose up -d --build
```

**419 CSRF errors on forms?**
Clear browser cookies for `localhost:8000` or use incognito mode.

**Container won't start?**
```bash
# Check logs for errors
docker compose logs php --tail 50
```

---

## 🧪 Running Tests

### Backend Tests (PHPUnit)

```bash
# Run all backend tests
docker compose exec php php artisan test

# Run with coverage
docker compose exec php php artisan test --coverage

# Run specific test file
docker compose exec php php artisan test tests/Feature/Auth/LoginTest.php

# Run specific test method
docker compose exec php php artisan test --filter=test_user_can_login
```

### Frontend Tests (Vitest)

```bash
# Run all frontend tests
docker compose exec php npm run test

# Run tests in watch mode
docker compose exec php npm run test -- --watch

# Run specific test file
docker compose exec php npm run test -- resources/js/tests/Pages/Auth/Login.test.ts

# Run with coverage
docker compose exec php npm run test -- --coverage
```

### Run All Tests

```bash
# Backend + Frontend tests in sequence
docker compose exec php bash -c "php artisan test && npm run test"
```

---

## 💻 Local Development (Without Docker)

### Prerequisites

- PHP 8.4+ with extensions: pdo, mysql, mbstring, xml, bcmath, curl
- Composer 2.x
- Node.js 20.x+ and NPM
- MySQL 8.0+

### Setup

```bash
# 1. Install dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Update .env with your database credentials
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=lawnapp
# DB_USERNAME=your_username
# DB_PASSWORD=your_password

# 4. Run migrations
php artisan migrate

# 5. Setup Passport
php artisan passport:keys
php artisan passport:client --personal

# 6. Build frontend
npm run build
```

### Development Servers

```bash
# Terminal 1: Start Laravel
php artisan serve
# Available at: http://localhost:8000

# Terminal 2: Start Vite (for hot reload)
npm run dev
# Vite dev server at: http://localhost:5173
```

### Testing Locally

```bash
# Backend tests
php artisan test

# Frontend tests  
npm run test
```

---

## 📁 Project Structure

```
lawn-starter/
├── app/                    # Laravel application code
│   ├── Http/Controllers/   # API & Web controllers
│   ├── Models/             # Eloquent models
│   ├── Services/           # Business logic services
│   └── Policies/           # Authorization policies
├── resources/
│   ├── js/                 # Vue 3 frontend
│   │   ├── Pages/          # Inertia pages
│   │   ├── components/     # Reusable Vue components
│   │   └── tests/          # Vitest frontend tests
│   └── css/                # Tailwind styles
├── tests/                  # PHPUnit backend tests
│   ├── Feature/            # Feature tests
│   └── Unit/               # Unit tests
├── routes/
│   ├── api.php             # API routes
│   └── web.php             # Web routes
└── database/
    ├── migrations/         # Database migrations
    └── seeders/            # Database seeders
```

---

## 🛠️ Common Commands

### Docker Commands

```bash
# View running containers
docker ps

# View logs
docker compose logs -f php

# Access PHP container shell
docker compose exec php bash

# Restart services
docker compose restart

# Stop services
docker compose down

# Rebuild containers
docker compose up -d --build
```

### Laravel Artisan Commands

```bash
# Run migrations
docker compose exec php php artisan migrate

# Rollback migrations
docker compose exec php php artisan migrate:rollback

# Create new migration
docker compose exec php php artisan make:migration create_example_table

# Create new controller
docker compose exec php php artisan make:controller ExampleController

# Generate API documentation (after adding OpenAPI annotations to controllers)
docker compose exec php php artisan l5-swagger:generate

# Clear caches
docker compose exec php php artisan cache:clear
docker compose exec php php artisan config:clear
docker compose exec php php artisan route:clear
```

### Code Quality

```bash
# Format code with Laravel Pint
docker compose exec php ./vendor/bin/pint

# Run static analysis (if installed)
docker compose exec php ./vendor/bin/phpstan analyse
```

---

## 📚 API Documentation

The project uses L5-Swagger (OpenAPI 3.0) for API documentation. To add API documentation:

1. **Add OpenAPI annotations to your controllers:**

```php
use OpenApi\Attributes as OA;

class ExampleController extends Controller
{
    #[OA\Get(
        path: '/api/v1/examples',
        tags: ['Examples'],
        summary: 'Get all examples',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Successful operation'),
            new OA\Response(response: 401, description: 'Unauthorized')
        ]
    )]
    public function index()
    {
        // Your code here
    }
}
```

2. **Generate the documentation:**

```bash
docker compose exec php php artisan l5-swagger:generate
```

3. **Access the documentation at:** http://localhost:8000/api/documentation

The base OpenAPI configuration is in [app/OpenApi.php](app/OpenApi.php).

---

## 🏗️ Features

### User Authentication

Complete authentication system with:
- User registration with validation
- Login/logout with session management
- Password hashing with bcrypt
- CSRF protection
- XSS and SQL injection prevention

**Test Coverage:**
- 15 backend tests (81 assertions)
- 32 frontend component tests

---

## 📖 Development Guidelines

This project follows the [Lawn Starter Constitution](.specify/memory/constitution.md):

- ✅ **Test-Driven Development**: Tests written before implementation
- ✅ **Explicit Imports**: All classes imported at file top
- ✅ **Laravel Standards**: PSR-12 code style with Laravel Pint
- ✅ **SOLID Principles**: Applied throughout the codebase
- ✅ **Vue 3 Best Practices**: Composition API with TypeScript
- ✅ **Simplicity First**: Readable, maintainable code

---

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b 001-feature-name`
3. Write tests first (TDD approach)
4. Implement the feature
5. Run tests: `php artisan test && npm run test`
6. Format code: `./vendor/bin/pint`
7. Commit changes: `git commit -am 'Add feature'`
8. Push to branch: `git push origin 001-feature-name`
9. Create a Pull Request

---

## 📄 License

This project is open-sourced software licensed under the MIT license.

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
