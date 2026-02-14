# Arrivo Savings API

> **Arrivo MVP Backend** — A secure, scalable REST API for personal and group savings management.  
> Built with: PHP 8.2 · Laravel 11 · PostgreSQL · JWT · Swagger/OpenAPI

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Tech Stack](#tech-stack)
3. [Setup & Installation](#setup--installation)
4. [Database Setup](#database-setup)
5. [Running the API](#running-the-api)
6. [API Endpoints Reference](#api-endpoints-reference)
7. [Authentication & Roles](#authentication--roles)
8. [Security Decisions](#security-decisions)
9. [Performance Decisions](#performance-decisions)
10. [Testing](#testing)
11. [Swagger Documentation](#swagger-documentation)
12. [Sample Requests & Responses](#sample-requests--responses)

---

## Architecture Overview

```
app/
├── Http/
│   ├── Controllers/Api/V1/          # Thin controllers — only request/response handling
│   │   ├── Auth/AuthController.php
│   │   ├── PersonalSavingsController.php
│   │   ├── GroupSavingsController.php
│   │   ├── FriendController.php
│   │   ├── InvitationController.php
│   │   └── Admin/
│   │       ├── AdminController.php
│   │       └── SuperAdminController.php
│   ├── Middleware/                  # JWT, RBAC, Security Headers
│   └── Requests/                   # Form Requests (validation per endpoint)
├── Services/                        # Business logic layer
│   ├── AuthService.php
│   ├── PersonalSavingsService.php
│   ├── GroupSavingsService.php
│   ├── FriendshipService.php
│   └── InvitationService.php
├── Models/                          # Eloquent models with UUIDs & relationships
├── Traits/
│   ├── ApiResponder.php             # Consistent JSON response envelope
│   └── AuditLogger.php             # Writes to audit_logs table
└── Exceptions/Handler.php           # Global API error handler
```

**Design Principles:**
- **Service Layer Pattern** — Controllers are thin. All business logic lives in Services.
- **Form Request Validation** — Input is validated and sanitized before reaching controllers.
- **UUID Primary Keys** — All entities use UUIDs, preventing ID enumeration attacks.
- **Soft Deletes** — Users and savings are soft-deleted to preserve data integrity.
- **Audit Logging** — Every sensitive operation is logged to `audit_logs`.

---

## Tech Stack

| Layer        | Technology           |
|--------------|----------------------|
| Runtime      | PHP 8.2+             |
| Framework    | Laravel 11           |
| Database     | PostgreSQL 15+       |
| Auth         | JWT (tymon/jwt-auth) |
| API Docs     | Swagger (L5-Swagger) |
| Testing      | PHPUnit 11           |

---

## Setup & Installation

### Prerequisites

- PHP 8.2+
- Composer 2+
- PostgreSQL 15+
- Node.js (optional, for assets)

### 1. Clone the repository

```bash
git clone https://github.com/your-username/arrivo-savings-api.git
cd arrivo-savings-api
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set your PostgreSQL credentials:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=arrivo_db
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

### 4. Generate JWT Secret

```bash
php artisan jwt:secret
```

---

## Database Setup

### Create the database (PostgreSQL)

```sql
CREATE DATABASE arrivo_db;
CREATE USER arrivo_user WITH PASSWORD 'your_password';
GRANT ALL PRIVILEGES ON DATABASE arrivo_db TO arrivo_user;
```

### Run migrations

```bash
php artisan migrate
```

### Seed test data

```bash
php artisan db:seed
```

**Seeded credentials for testing:**

| Role        | Email                    | Password        |
|-------------|--------------------------|-----------------|
| Super Admin | superadmin@arrivo.app    | SuperAdmin@123  |
| Admin       | admin@arrivo.app         | Admin@123456    |
| User        | ada@example.com          | User@123456     |
| User        | chidi@example.com        | User@123456     |

---

## Running the API

### Development server

```bash
php artisan serve
# API available at http://localhost:8000/api/v1
```

### With Docker (optional)

```bash
docker-compose up -d
```

---

## API Endpoints Reference

All endpoints are prefixed with `/api/v1`.

### Authentication

| Method | Endpoint               | Auth Required | Rate Limit | Description              |
|--------|------------------------|---------------|------------|--------------------------|
| POST   | /auth/register         | No            | 5/min      | Register new user        |
| POST   | /auth/login            | No            | 5/min      | Login, get JWT token     |
| POST   | /auth/logout           | Yes (JWT)     | 60/min     | Invalidate JWT           |
| POST   | /auth/refresh          | Yes (JWT)     | 60/min     | Refresh JWT token        |
| GET    | /auth/me               | Yes (JWT)     | 60/min     | Get current user profile |
| PUT    | /auth/profile          | Yes (JWT)     | 60/min     | Update profile           |
| PUT    | /auth/change-password  | Yes (JWT)     | 10/min     | Change password          |

### Personal Savings

| Method | Endpoint                          | Auth | Description              |
|--------|-----------------------------------|------|--------------------------|
| GET    | /savings/personal                 | JWT  | List my savings          |
| POST   | /savings/personal                 | JWT  | Create savings plan      |
| GET    | /savings/personal/{id}            | JWT  | Get savings plan         |
| PUT    | /savings/personal/{id}            | JWT  | Update savings plan      |
| DELETE | /savings/personal/{id}            | JWT  | Delete savings plan      |
| POST   | /savings/personal/{id}/deposit    | JWT  | Deposit funds            |

### Group Savings

| Method | Endpoint                                   | Auth | Description              |
|--------|--------------------------------------------|------|--------------------------|
| GET    | /savings/groups                            | JWT  | List public groups       |
| POST   | /savings/groups                            | JWT  | Create group             |
| GET    | /savings/groups/mine                       | JWT  | My created groups        |
| GET    | /savings/groups/memberships                | JWT  | Groups I'm a member of   |
| GET    | /savings/groups/{id}                       | JWT  | Get group details        |
| PUT    | /savings/groups/{id}                       | JWT  | Update group (creator)   |
| DELETE | /savings/groups/{id}                       | JWT  | Delete group (creator)   |
| POST   | /savings/groups/{id}/contribute            | JWT  | Contribute to group      |
| DELETE | /savings/groups/{id}/members/{memberId}    | JWT  | Remove member            |

### Friends

| Method | Endpoint                          | Auth | Description              |
|--------|-----------------------------------|------|--------------------------|
| GET    | /friends                          | JWT  | List accepted friends    |
| GET    | /friends/pending                  | JWT  | Pending received requests|
| POST   | /friends/request                  | JWT  | Send friend request      |
| PUT    | /friends/{friendshipId}/respond   | JWT  | Accept/decline request   |
| DELETE | /friends/{friendId}               | JWT  | Remove friend            |

### Invitations

| Method | Endpoint                                      | Auth | Description              |
|--------|-----------------------------------------------|------|--------------------------|
| GET    | /invitations                                  | JWT  | My pending invitations   |
| POST   | /savings/groups/{groupId}/invitations         | JWT  | Send group invitation    |
| POST   | /invitations/{token}/respond                  | JWT  | Accept/decline invite    |
| DELETE | /invitations/{id}                             | JWT  | Cancel invitation        |

### Admin Endpoints (role: admin, super_admin)

| Method | Endpoint                          | Auth              | Description              |
|--------|-----------------------------------|-------------------|--------------------------|
| GET    | /admin/dashboard                  | JWT + admin       | Platform statistics      |
| GET    | /admin/users                      | JWT + admin       | List all users           |
| GET    | /admin/users/{id}                 | JWT + admin       | View user details        |
| PUT    | /admin/users/{id}/suspend         | JWT + admin       | Suspend user             |
| PUT    | /admin/users/{id}/reactivate      | JWT + admin       | Reactivate user          |
| GET    | /admin/savings/personal           | JWT + admin       | All personal savings     |
| GET    | /admin/savings/groups             | JWT + admin       | All group savings        |

### Super Admin Endpoints (role: super_admin only)

| Method | Endpoint                          | Auth              | Description              |
|--------|-----------------------------------|-------------------|--------------------------|
| GET    | /super-admin/admins               | JWT + super_admin | List all admins          |
| POST   | /super-admin/admins               | JWT + super_admin | Promote user to admin    |
| DELETE | /super-admin/admins/{id}          | JWT + super_admin | Demote admin             |
| DELETE | /super-admin/users/{id}           | JWT + super_admin | Hard delete user         |
| GET    | /super-admin/audit-logs           | JWT + super_admin | View audit logs          |

---

## Authentication & Roles

### JWT Flow

1. Client sends `POST /api/v1/auth/login` with email/password
2. Server validates credentials and returns `access_token` (JWT)
3. Client sends `Authorization: Bearer <token>` header on all protected requests
4. Token expires after `JWT_TTL` minutes (default: 60)
5. Client can refresh via `POST /api/v1/auth/refresh`
6. On logout, the JWT is blacklisted

### Roles

| Role        | Permissions                                     |
|-------------|-------------------------------------------------|
| `user`      | Own CRUD, groups, friends, invitations          |
| `admin`     | User above + all user/savings management        |
| `super_admin` | Admin above + role management + hard delete  |

---

## Security Decisions

### 1. JWT with Blacklisting
Tokens are invalidated on logout by adding the JWT's `jti` claim to a blacklist. This prevents token reuse after logout.

### 2. Rate Limiting
Three tiers of rate limiting to prevent brute-force and abuse:
- **`throttle:auth`** — 5 req/min per IP for login/register (prevents brute-force)
- **`throttle:api`** — 60 req/min per user for general endpoints
- **`throttle:strict`** — 10 req/min per user for sensitive writes (deposit, friend request)

### 3. Account Lockout
After 5 consecutive failed login attempts, an account is locked for 15 minutes. This is tracked in the database, not in-memory, so it survives restarts.

### 4. UUID Primary Keys
All entities use `uuid()` primary keys instead of auto-incrementing integers. This prevents resource enumeration attacks (e.g., `/api/users/1`, `/api/users/2`).

### 5. SQL Injection Prevention
All database queries use Eloquent ORM with parameterized queries. Raw SQL is avoided throughout the codebase.

### 6. XSS Prevention
- All incoming data is validated and sanitized via Form Requests before storage.
- API responses are always `Content-Type: application/json`, not HTML, eliminating most XSS vectors.
- `X-Content-Type-Options: nosniff` header is applied globally.

### 7. CSRF Protection
CSRF tokens are not required for stateless JWT APIs. The API relies on the `Authorization: Bearer` header which cannot be injected via CSRF attacks (only cookies are CSRF-vulnerable). The `SameSite=Strict` cookie policy is in place for session cookies if used.

### 8. Security Headers
Applied via `SecurityHeaders` middleware globally:
- `X-Frame-Options: DENY`
- `X-Content-Type-Options: nosniff`
- `Strict-Transport-Security`
- `Content-Security-Policy`
- Server fingerprinting headers removed (`Server`, `X-Powered-By`)

### 9. Password Policy
Passwords require: uppercase, lowercase, number, special character, minimum 8 chars. This is enforced via regex validation in `RegisterRequest`.

### 10. Soft Deletes + Audit Logging
Users and savings plans are soft-deleted (not hard-deleted by default) to preserve referential integrity and audit trails. All sensitive operations are logged to `audit_logs` with IP address and user agent.

### 11. Ownership Enforcement
Every resource retrieval (e.g., personal savings) filters by `user_id = auth()->id()` at the query level, not just in controller logic. Users cannot access other users' resources.

---

## Performance Decisions

### 1. Database Indexes
Every frequently queried field has an index defined in the migration:
- `users`: index on `email`, `status`, `role`, `(email, status)` composite
- `personal_savings`: index on `(user_id, status)`, `(user_id, created_at)`
- `group_savings`: index on `invite_code`, `(created_by, status)`
- `savings_transactions`: index on `reference`, `(user_id, created_at)`
- `friendships`: index on `(requester_id, status)`, `(addressee_id, status)`

### 2. Eager Loading
All relationship data is eager-loaded via `with()` to prevent N+1 queries. Controllers never lazy-load.

### 3. Pagination
All list endpoints are paginated (default 15/20 per page) with a consistent `meta` + `links` structure. No endpoint returns unbounded collections.

### 4. UUID Storage as CHAR(36)
PostgreSQL `uuid` column type is used natively for optimal index performance.

### 5. Selective Columns
Admin list queries use `select('id', 'first_name', ...)` to avoid fetching unnecessary fields. Passwords are never selected in queries that don't need them.

---

## Testing

### Run all tests

```bash
php artisan test
```

### Run with coverage

```bash
php artisan test --coverage
```

### Run specific suite

```bash
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

### Test database setup

Create a separate test database:

```sql
CREATE DATABASE arrivo_test;
GRANT ALL PRIVILEGES ON DATABASE arrivo_test TO arrivo_user;
```

Set `DB_DATABASE=arrivo_test` in `phpunit.xml` (already configured).

### Test Coverage Areas

- **Auth**: Registration, login, logout, refresh, profile update, account locking
- **Personal Savings**: CRUD, deposit, ownership enforcement, auto-completion
- **Invitations**: Send, accept, decline, expire, cancel, ownership
- **Admin**: RBAC enforcement, user management, dashboard
- **Super Admin**: Role promotion, demotion, audit logs

---

## Swagger Documentation

After setup, generate and access the Swagger UI:

```bash
php artisan l5-swagger:generate
```

Access at: `http://localhost:8000/api/documentation`

The Swagger JSON is also available at: `http://localhost:8000/docs/api-docs.json`

### Authentication in Swagger UI

1. Open the Swagger UI
2. Click **Authorize**
3. In the `bearerAuth` section, enter your JWT token
4. All authenticated endpoints will include the `Authorization` header

---

## Sample Requests & Responses

### Register

**Request:**
```json
POST /api/v1/auth/register
{
  "first_name": "Ada",
  "last_name": "Okonkwo",
  "email": "ada@example.com",
  "phone": "+2348012345678",
  "password": "Secure@123",
  "password_confirmation": "Secure@123"
}
```

**Response (201):**
```json
{
  "status": "success",
  "message": "Registration successful.",
  "data": {
    "user": {
      "id": "01941abc-def0-7xxx-8xxx-xxxxxxxxxxxx",
      "first_name": "Ada",
      "last_name": "Okonkwo",
      "email": "ada@example.com",
      "role": "user",
      "status": "active"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

### Create Personal Savings

**Request:**
```json
POST /api/v1/savings/personal
Authorization: Bearer <token>

{
  "title": "Emergency Fund",
  "target_amount": 500000,
  "frequency": "monthly",
  "contribution_amount": 25000,
  "start_date": "2025-03-01",
  "target_date": "2026-02-28",
  "auto_save": true
}
```

**Response (201):**
```json
{
  "status": "success",
  "message": "Savings plan created.",
  "data": {
    "id": "01941abc-xxxx-7xxx-xxxx-xxxxxxxxxxxx",
    "title": "Emergency Fund",
    "target_amount": "500000.00",
    "current_amount": "0.00",
    "status": "active",
    "frequency": "monthly",
    "start_date": "2025-03-01",
    "target_date": "2026-02-28"
  }
}
```

### Validation Error

**Response (422):**
```json
{
  "status": "error",
  "message": "Validation failed.",
  "errors": {
    "target_amount": ["The target amount must be at least 100."],
    "frequency": ["The selected frequency is invalid."]
  }
}
```

### Rate Limit Exceeded

**Response (429):**
```json
{
  "status": "error",
  "message": "Too many requests. Maximum 60 requests per minute.",
  "retry_after": 60
}
```