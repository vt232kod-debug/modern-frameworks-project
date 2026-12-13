# Library REST API (Symfony 6.4)

JSON-only REST API for a library: catalog of categories, authors and books, user registration with JWT authentication, and book loans with business rules.

## Stack

- PHP 8.1+, Symfony 6.4
- Doctrine ORM + Doctrine Migrations, PostgreSQL 16
- lexik/jwt-authentication-bundle (JWT)
- symfony/validator (DTO validation, custom constraints)

## Getting started

### 1. Install dependencies

```bash
composer install
```

### 2. Configure the environment

Create `.env.local` (it is not committed) and set your database connection and JWT passphrase:

```dotenv
DATABASE_URL="postgresql://app:app@127.0.0.1:5432/library?serverVersion=16&charset=utf8"
JWT_PASSPHRASE=your_secret_passphrase
```

### 3. Create the database and run migrations

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

Migrations create the schema and seed 5 categories, 10 authors and 30 books.

### 4. Generate JWT keys

```bash
php bin/console lexik:jwt:generate-keypair
```

Keys are written to `config/jwt/` and are ignored by git.

### 5. Create the test admin

```bash
php bin/console app:create-admin admin@library.test Admin12345
```

### 6. Start the server

```bash
symfony server:start
# or
php -S 127.0.0.1:8000 -t public
```

## Test credentials

| Role  | Email                | Password     | How it is created                     |
|-------|----------------------|--------------|---------------------------------------|
| Admin | `admin@library.test` | `Admin12345` | `app:create-admin` (step 5)           |
| User  | any                  | min 8 chars  | `POST /api/register`                  |

Get a token with `POST /api/login` and send it as `Authorization: Bearer <token>`.

## Routes

| Method | Route                     | Access                      | Success |
|--------|---------------------------|-----------------------------|---------|
| POST   | `/api/register`           | public                      | 201     |
| POST   | `/api/login`              | public                      | 200     |
| GET    | `/api/me`                 | ROLE_USER                   | 200     |
| GET    | `/api/categories`         | public                      | 200     |
| GET    | `/api/categories/{id}`    | public                      | 200     |
| POST   | `/api/categories`         | ROLE_ADMIN                  | 201     |
| PATCH  | `/api/categories/{id}`    | ROLE_ADMIN                  | 200     |
| DELETE | `/api/categories/{id}`    | ROLE_ADMIN                  | 204     |
| GET    | `/api/authors`            | public                      | 200     |
| GET    | `/api/authors/{id}`       | public                      | 200     |
| POST   | `/api/authors`            | ROLE_ADMIN                  | 201     |
| PATCH  | `/api/authors/{id}`       | ROLE_ADMIN                  | 200     |
| DELETE | `/api/authors/{id}`       | ROLE_ADMIN                  | 204     |
| GET    | `/api/books`              | public                      | 200     |
| GET    | `/api/books/{id}`         | public                      | 200     |
| POST   | `/api/books`              | ROLE_ADMIN                  | 201     |
| PATCH  | `/api/books/{id}`         | ROLE_ADMIN                  | 200     |
| DELETE | `/api/books/{id}`         | ROLE_ADMIN                  | 204     |
| POST   | `/api/books/{id}/borrow`  | ROLE_USER                   | 201     |
| POST   | `/api/loans/{id}/return`  | ROLE_USER (own) / ROLE_ADMIN| 200     |
| GET    | `/api/me/loans`           | ROLE_USER                   | 200     |
| GET    | `/api/loans`              | ROLE_ADMIN                  | 200     |

Full list: `php bin/console debug:router`.

### Book list parameters (`GET /api/books`)

| Parameter      | Description                                             |
|----------------|---------------------------------------------------------|
| `title`        | partial match, case-insensitive                         |
| `categoryId`   | category id                                             |
| `authorId`     | author id                                               |
| `yearFrom`     | published year from (inclusive)                         |
| `yearTo`       | published year to (inclusive)                           |
| `available`    | `true` returns only books with available copies         |
| `page`         | page number, default 1                                  |
| `itemsPerPage` | default 10, max 50                                      |
| `sort`         | `title`, `publishedYear` or `createdAt` (default)       |
| `order`        | `asc` or `desc` (default)                               |

Example: `GET /api/books?title=the&categoryId=5&yearFrom=1950&available=true&sort=title&order=asc&page=1&itemsPerPage=5`

Loan lists (`/api/loans`, `/api/me/loans`) accept `page`, `itemsPerPage`, `status` (`active`, `returned`, `overdue`) and, for admins, `userId`.

Paginated response:

```json
{"items": [], "total": 57, "page": 2, "itemsPerPage": 10, "totalPages": 6}
```

## Loan rules

- A loan lasts 14 days; borrowing takes one available copy, returning gives it back.
- A book with no available copies cannot be borrowed (409).
- A user cannot borrow the same book twice without returning it (409).
- A user can have at most 3 open loans (409).
- A loan can be returned once (409 on the second attempt). Users return only their own loans (403), admins return any loan.
- Active loans past their due date get the `overdue` status when loans are read.

## Errors

All errors are JSON.

| Code | Meaning                              | Body                                          |
|------|--------------------------------------|-----------------------------------------------|
| 400  | invalid JSON or invalid query params | `{"code": 400, "message": "..."}`             |
| 401  | missing or invalid token             | `{"code": 401, "message": "..."}`             |
| 403  | not enough permissions               | `{"code": 403, "message": "..."}`             |
| 404  | resource not found                   | `{"code": 404, "message": "..."}`             |
| 409  | business rule conflict               | `{"code": 409, "message": "..."}`             |
| 422  | validation failed                    | `{"errors": {"isbn": ["..."], "title": ["..."]}}` |

## Project structure

```
src/
  Command/         app:create-admin
  Controller/      thin controllers per module (Auth, Category, Author, Book, Loan)
  Dto/             request DTOs with #[Assert\...] constraints
  Entity/          Doctrine entities
  EventListener/   ApiExceptionListener (kernel.exception -> JSON)
  Exception/       domain exceptions (404, 409, 422)
  Repository/      QueryBuilder queries, filters, pagination
  Service/         business logic (AuthService, BookService, LoanService, ...)
  Validator/       custom constraints: ValidIsbn, UniqueIsbn
```

## Postman

Import `postman/library-api.postman_collection.json`. Run "Login as admin" and "Login as user" first: the tokens are saved to collection variables automatically.
