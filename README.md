# Bird Manager

Bird Manager is a Laravel application for tracking pet birds, cage capacity, care activities, and permanent notes.

## Features

- Dashboard with bird, cage, capacity, activity, and note summaries
- Bird and cage CRUD with search, filtering, details, and assignment history
- Capacity-aware bird-to-cage assignment and moves
- Activity scheduling with statuses and FullCalendar month/week/day views
- Notes attached to birds or cages
- Responsive Blade UI with Tailwind CSS, Alpine.js, and dark mode

## Local installation

1. Copy the environment file and configure the database:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

2. Set `DB_*` values in `.env` for MySQL, or leave the default SQLite configuration.

3. Install dependencies and migrate:

   ```bash
   composer install
   php artisan migrate
   ```

4. Start the application:

   ```bash
   php artisan serve
   ```

The application is available at `http://127.0.0.1:8000`.

## Development checks

```bash
vendor/bin/pint
php artisan test
```
