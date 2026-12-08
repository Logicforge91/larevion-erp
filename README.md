# larevion-erp

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run dev
```

In a separate terminal, start the Laravel development server:

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`.

## Testing

```bash
php artisan test
```

## Project

sumandev
