# Modern Frameworks Project — Мережа кінотеатрів

Дисципліна «Сучасні фреймворки вебпрограмування» (2026).
Тема: **№9 Кінотеатр**. Лабораторні 1–5 виконані на Symfony та Laravel, фінальний проект — на **Laravel 11**
(гілка `project`, тека `Laravel/`): мережа кінотеатрів із залами, фільмами, акторами, сеансами,
замовленнями квитків, оплатами, промокодами та відгуками.

Кожна лабораторна — окрема гілка; кожна наступна гілка продовжує код попередньої.

| Гілка | Зміст |
|---|---|
| `lab-1` | Встановлення Symfony 6.4 та Laravel 11, тестові контролери, Xdebug |
| `lab-2` | CRUD-операції на Symfony та Laravel |
| `lab-3` | MySQL, 5 таблиць на кожен фреймворк, CRUD для всіх таблиць зі зв'язками |
| `lab-4` | Фільтрація по кожному полю, пагінація з `itemsPerPage` |
| `lab-5` | JWT-автентифікація, ролі Client / Manager / Admin, контроль доступу до CRUD |
| `project` | **Фінальний проект** (Laravel): 13 таблиць, CRUD, фільтри й пагінація, 3 ролі, JWT, власні сервіси, cron |

## Фінальний проект (гілка `project`)

### Відповідність вимогам

| Вимога | Реалізація |
|---|---|
| Самостійно обрана тема | Мережа кінотеатрів: продаж квитків через замовлення з бронюванням місць |
| Фреймворк | Laravel 11 (тека `Laravel/`) |
| Мінімум 10 таблиць | 13 таблиць сутностей + 2 зв'язувальні (`genre_movie`, `actor_movie`) |
| CRUD на всі сутності | 13 REST-ресурсів, у кожного `index / show / store / update / destroy` |
| Фільтри й пагінація на всі сутності | `QueryFilter` + `Paginator`, перелік фільтрів — `FILTERS` у кожній моделі |
| Мінімум 3 ролі | Admin > Manager > Client (middleware `role:`, перевірка власника в контролерах) |
| Security через JWT | `php-open-source-saver/jwt-auth`, guard `api`, роль у payload токена |
| Власні сервіси | `app/Services`: `OrderService`, `PaymentService`, `PricingService`, `SeatService`, `ReservationService`, `ReportService`, `QueryFilter`, `Paginator` |
| Крон-операція | `orders:expire-reservations` кожні 5 хв (+ `promo-codes:deactivate` щодня) |

### Таблиці

| # | Таблиця | Призначення | Зв'язки |
|---|---|---|---|
| 1 | `users` | облікові записи, роль | N → 1 `customers` (для клієнта) |
| 2 | `customers` | профілі покупців | 1 → N `orders`, `tickets`, `reviews` |
| 3 | `cinemas` | кінотеатри мережі (місто, адреса, години роботи) | 1 → N `halls` |
| 4 | `halls` | зали (2D / 3D / IMAX / VIP, ряди × місця) | N → 1 `cinemas`, 1 → N `screenings` |
| 5 | `genres` | жанри | N ↔ N `movies` |
| 6 | `actors` | актори | N ↔ N `movies` (з назвою ролі) |
| 7 | `movies` | фільми | N ↔ N `genres`, `actors`; 1 → N `screenings`, `reviews` |
| 8 | `screenings` | сеанси (фільм, зал, час, базова ціна, мова) | N → 1 `movies`, `halls` |
| 9 | `promo_codes` | промокоди (відсоток / фіксована сума, термін, ліміт) | 1 → N `orders` |
| 10 | `orders` | замовлення: pending → paid / cancelled / expired | N → 1 `customers`, `screenings`, `promo_codes`; 1 → N `tickets`, `payments` |
| 11 | `tickets` | квитки (ряд, місце, ціна, статус) | N → 1 `orders`, `screenings`, `customers` |
| 12 | `payments` | оплати (спосіб, статус, номер транзакції) | N → 1 `orders` |
| 13 | `reviews` | відгуки з оцінкою 1–10 та модерацією | N → 1 `movies`, `customers` |

```mermaid
erDiagram
    cinemas ||--o{ halls : has
    halls ||--o{ screenings : hosts
    movies ||--o{ screenings : shown
    movies }o--o{ genres : genre_movie
    movies }o--o{ actors : actor_movie
    movies ||--o{ reviews : rated
    customers ||--o{ reviews : writes
    customers ||--o{ orders : places
    customers ||--o| users : account
    screenings ||--o{ orders : for
    promo_codes |o--o{ orders : discounts
    orders ||--o{ tickets : contains
    orders ||--o{ payments : paid_by
    screenings ||--o{ tickets : seat
```

Місце унікальне серед **не скасованих** квитків сеансу: згенерована колонка `seat_lock`
(`1` для активних квитків, `NULL` для скасованих) входить в унікальний індекс, тож звільнене місце можна продати знову.

### Бізнес-логіка в сервісах

| Сервіс | Що робить |
|---|---|
| `OrderService` | створює замовлення в транзакції з блокуванням сеансу, бронює місця на 15 хв, скасовує, звільняє місця |
| `PaymentService` | оплата замовлення (імітація платіжного шлюзу, номер транзакції `TX-…`), повернення коштів |
| `PricingService` | ціна квитка з коефіцієнтом типу залу (2D ×1, 3D ×1.2, IMAX ×1.5, VIP ×2), знижка за промокодом, перевірка промокоду |
| `SeatService` | перевірка місць (межі залу, дублікати, зайнятість), карта вільних місць сеансу |
| `ReservationService` | логіка cron: протерміновані бронювання, вимкнення завершених промокодів |
| `ReportService` | звіт продажів по фільмах за період (замовлення, квитки, виручка) |
| `QueryFilter`, `Paginator` | фільтрація, сортування, пагінація списків (з lab-4) |

Контролери лише валідують запит і викликають сервіси; суми, статуси та лічильник використань промокоду
змінюються тільки через сервіси.

### Cron

| Команда | Розклад | Дія |
|---|---|---|
| `orders:expire-reservations` | кожні 5 хвилин | замовлення `pending`, не оплачені за 15 хв → `expired`, квитки → `cancelled`, використання промокоду повертається |
| `promo-codes:deactivate` | щодня о 00:05 | вимикає промокоди з минулим `valid_until` або вичерпаним `max_uses` |

Розклад описаний у `Laravel/routes/console.php`. На сервері достатньо одного запису crontab:

```cron
* * * * * cd /path/to/Laravel && php artisan schedule:run >> /dev/null 2>&1
```

Локально: `php artisan schedule:work` (або вручну `php artisan orders:expire-reservations`). Вивід пишеться в `storage/logs/scheduler.log`.

### API фінального проекту

Усі ресурси мають стандартний CRUD (`GET/POST /api/{resource}`, `GET/PUT/PATCH/DELETE /api/{resource}/{id}`),
фільтри по полях, `?sort=&order=`, `?page=&itemsPerPage=`.

`{resource}`: `cinemas`, `halls`, `genres`, `actors`, `movies`, `screenings`, `customers`, `promo-codes`,
`orders`, `tickets`, `payments`, `reviews`, `users`.

Додаткові маршрути:

| Метод | Шлях | Доступ | Опис |
|---|---|---|---|
| GET | `/api/screenings/{id}/seats` | усі ролі | карта місць, ціна квитка, кількість вільних |
| POST | `/api/orders` | client / manager | `{"screening_id", "seats": [{"row", "number"}], "promo_code"}` — бронювання на 15 хв |
| POST | `/api/orders/{id}/pay` | власник / manager | `{"method": "card"}` — оплата |
| POST | `/api/orders/{id}/cancel` | власник / manager | скасування (оплачене замовлення повертається) |
| PATCH | `/api/orders/{id}` | manager | `{"status": "paid", "method": "cash"}` або `{"status": "cancelled"}` |
| GET | `/api/reports/sales?from=&to=` | manager | звіт продажів |

Додаткові фільтри фільмів: `?genre_id=3`, `?actor_id=7`; у відповіді — середня оцінка `rating` та `reviews_count`.

Права доступу:

| Ресурс | Client | Manager | Admin |
|---|---|---|---|
| `cinemas`, `halls`, `genres`, `actors`, `movies`, `screenings` | перегляд | + створення, зміна | + видалення |
| `customers`, `promo-codes` | — | перегляд, створення, зміна | + видалення |
| `orders`, `tickets`, `payments` | тільки свої: перегляд, купівля, оплата, скасування | усі + зміна, оплата в касі | + видалення |
| `reviews` | схвалені + свої; створення та зміна своїх (повертаються на модерацію) | модерація (`is_approved`) | + видалення будь-яких |
| `reports` | — | перегляд | перегляд |
| `users` | — | — | повний CRUD |

### Запуск фінального проекту

```bash
git checkout project
cd Laravel
composer install
cp .env.example .env && php artisan key:generate && php artisan jwt:secret
php artisan migrate:fresh --seed     # 3 кінотеатри, 8 залів, 30 фільмів, 80 сеансів, 120 замовлень, ...
php artisan serve --port=8001
php artisan schedule:work            # в окремому терміналі — cron
```

Тести працюють з окремою БД (`CREATE DATABASE cinema_laravel_test; GRANT ALL ON cinema_laravel_test.* TO 'cinema'@'localhost';`),
12 сценаріїв: CRUD, фільтри, ролі, замовлення, оплата, промокоди, cron, звіт:

```bash
php artisan test
```

Готові запити — `http/laravel.http` (розділ «Фінальний проект»).

---

# Лабораторні роботи 1–5

## Структура

```
Symfony/   — Symfony 6.4
Laravel/   — Laravel 11
```

## Запуск

```bash
# Symfony
cd Symfony && composer install && symfony server:start

# Laravel
cd Laravel && composer install && cp .env.example .env && php artisan key:generate && composer run dev
```

Вимоги: PHP 8.2+, Composer, Symfony CLI, MySQL.

## База даних (з lab-3)

MySQL, окрема БД на кожен фреймворк: `cinema_symfony` та `cinema_laravel` (користувач `cinema` / `cinema`).

```sql
CREATE USER 'cinema'@'localhost' IDENTIFIED BY 'cinema';
CREATE DATABASE cinema_symfony CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE cinema_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL ON cinema_symfony.* TO 'cinema'@'localhost';
GRANT ALL ON cinema_laravel.* TO 'cinema'@'localhost';
```

Міграції: `php bin/console doctrine:migrations:migrate` (Symfony), `php artisan migrate` (Laravel).

| Таблиця | Поля | Зв'язки |
|---|---|---|
| `movies` | назва, опис, жанр, тривалість, дата виходу, віковий рейтинг | 1 → N `screenings` |
| `halls` | назва (унікальна), тип (2D/3D/IMAX/VIP), к-сть рядів, місць у ряду | 1 → N `screenings` |
| `screenings` | початок, ціна, мова | N → 1 `movies`, N → 1 `halls`, 1 → N `tickets` |
| `customers` | ім'я, прізвище, email (унікальний), телефон, дата народження | 1 → N `tickets` |
| `tickets` | ряд, місце, ціна, статус (reserved/paid/cancelled), час покупки | N → 1 `screenings`, N → 1 `customers`; місце на сеансі унікальне |

## API

Для кожної таблиці — окремий контролер з повним CRUD (однаково на Symfony `:8000` та Laravel `:8001`):

| Метод | Шлях | Дія |
|---|---|---|
| GET | `/api/{resource}` | Список |
| GET | `/api/{resource}/{id}` | Один запис |
| POST | `/api/{resource}` | Створити |
| PUT / PATCH | `/api/{resource}/{id}` | Оновити (PATCH — частково) |
| DELETE | `/api/{resource}/{id}` | Видалити |

`{resource}`: `movies`, `halls`, `screenings`, `customers`, `tickets`.
Зв'язки передаються через id: Symfony — `movieId`, `hallId`, `screeningId`, `customerId`; Laravel — `movie_id`, `hall_id`, `screening_id`, `customer_id`.

## Фільтрація, сортування, пагінація (з lab-4)

`GET /api/{resource}` приймає фільтр **по кожному полю** таблиці (Symfony — camelCase, Laravel — snake_case):

| Тип поля | Приклад | Як працює |
|---|---|---|
| рядок | `?title=the` | входження, без урахування регістру |
| число / ціна | `?price=250`, `?price[gte]=100&price[lte]=300` | точне значення або діапазон (`gte`, `lte`, `gt`, `lt`) |
| дата | `?releaseDate[gte]=2024-01-01` | `Y-m-d`, точне значення або діапазон |
| дата-час | `?startsAt=2026-09-20`, `?startsAt[gte]=2026-09-20%2018:00` | день цілком, `Y-m-d H:i` або діапазон |
| enum | `?status=paid`, `?type=IMAX` | точне значення |
| зв'язок | `?movieId=3` / `?movie_id=3` | id пов'язаного запису |

- Пагінація: `?page=2&itemsPerPage=20` (за замовчуванням 10, максимум 100).
- Сортування: `?sort=<поле>&order=asc|desc` (за замовчуванням `id asc`).
- Неправильні параметри → `400` з поясненням.

Відповідь списку:

```json
{
  "data": [ ... ],
  "meta": { "page": 2, "itemsPerPage": 20, "totalItems": 150, "totalPages": 8 }
}
```

Логіка винесена в сервіси: `Symfony/src/Service/{QueryFilter,Paginator}.php`, `Laravel/app/Services/{QueryFilter,Paginator}.php`;
перелік фільтрів кожної сутності — `FILTERS` у репозиторіях (Symfony) та моделях (Laravel).

Тестові дані (30 фільмів, 5 залів, 60 сеансів, 50 клієнтів, 150 квитків):

```bash
# Symfony
php bin/console doctrine:schema:drop --full-database --force && php bin/console doctrine:migrations:migrate -n && php bin/console doctrine:fixtures:load -n
# Laravel
php artisan migrate:fresh --seed
```

## Автентифікація та ролі (з lab-5)

JWT: Symfony — `lexik/jwt-authentication-bundle` (RS256), Laravel — `php-open-source-saver/jwt-auth` (HS256).
Усі запити до `/api/*`, крім входу й реєстрації, потребують заголовка `Authorization: Bearer <token>`.

| Метод | Шлях | Доступ | Опис |
|---|---|---|---|
| POST | `/api/auth/register` | усі | реєстрація клієнта (створює користувача + клієнта), повертає токен |
| POST | `/api/auth/login` | усі | `{"email", "password"}` → `{"token"}` |
| GET | `/api/auth/me` | з токеном | поточний користувач |
| POST | `/api/auth/logout`, `/api/auth/refresh` | з токеном | тільки Laravel: відкликати / оновити токен |

Ролі (ієрархія **Admin > Manager > Client** — старша роль має всі права молодшої):

| Ресурс | Client | Manager | Admin |
|---|---|---|---|
| `movies`, `halls`, `screenings` | перегляд | + створення, зміна | + видалення |
| `customers` | — | перегляд, створення, зміна | + видалення |
| `tickets` | тільки **свої**: перегляд, купівля (клієнт, ціна й статус підставляються автоматично) | усі: перегляд, створення, зміна | + видалення |
| `users` | — | — | повний CRUD, призначення ролей |

Без токена або з недійсним токеном → `401`, недостатньо прав → `403`.

Тестові облікові записи (створюються фікстурами / сидером):

| Роль | Email | Пароль |
|---|---|---|
| Admin | `admin@cinema.test` | `admin123` |
| Manager | `manager@cinema.test` | `manager123` |
| Client | `client@cinema.test` | `client123` |

Налаштування після клонування:

```bash
# Symfony — ключі JWT не зберігаються в git
php bin/console lexik:jwt:generate-keypair
# Laravel
php artisan jwt:secret
```

Готові запити для PhpStorm HTTP Client — `http/symfony.http` та `http/laravel.http` (спочатку виконайте запит «Вхід» — токен підставиться в усі інші).
