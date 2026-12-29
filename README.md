# Product stock — Laravel skills test

A single page with a Bootstrap form (Product name, Quantity in stock, Price per item).
Submissions are sent with Ajax, saved to a JSON file, and listed under the form ordered by
the datetime submitted, with a total value per row (quantity × price) and a sum total in
the last row. Every row can be edited inline.

## Running it

Requires PHP 8.3+ and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate        # creates the SQLite database Laravel uses for sessions
php artisan serve
```

Then open <http://localhost:8000>.

Without PHP installed, the same commands work through Docker:

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 sh -c \
  "composer install && cp -n .env.example .env && php artisan key:generate && php artisan migrate --force"
docker run --rm -p 8000:8000 -v "$PWD":/app -w /app composer:2 \
  php artisan serve --host=0.0.0.0
```

Bootstrap is loaded from a CDN, so there is no front-end build step.

## Where things are

| Path | Purpose |
| --- | --- |
| `routes/web.php` | The page plus the JSON endpoints (`GET/POST /products`, `PUT /products/{id}`) |
| `app/Http/Controllers/ProductController.php` | Returns the page and the table state (rows, row totals, sum total) |
| `app/Http/Requests/ProductRequest.php` | Validation shared by create and edit |
| `app/Services/ProductStore.php` | Reads and writes the JSON file under a file lock |
| `resources/views/products/index.blade.php` | Form, table and the Ajax script |
| `tests/Feature/ProductTest.php` | Feature tests |

Submitted data is saved to `storage/app/products.json` (override with `PRODUCTS_PATH`).

## Tests

```bash
php artisan test
```
