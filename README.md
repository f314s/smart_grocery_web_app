# Smart Grocery List Maker

A local-first, hobby-grade web app for Bangladeshi grocery planning. Pick a recipe, scale it to your headcount, and get a per-line ingredient list with estimated prices in BDT — or build a quick manual list from the product catalog. Recipe scaling and price aggregation run on a FastAPI service; the UI is a Laravel app using Livewire and Mary UI. Everything ships via `docker compose` and starts from a one-line clone.

---

## Screenshots

### Home

Two-card landing — jump into the recipe planner or quick list.

![Home page](./docs/screenshots/home.png)

### Recipe Planner

`/recipes/plan` — choose a recipe, enter headcount, get scaled ingredients with per-line and total BDT.

![Recipe Planner](./docs/screenshots/recipes-plan.png)

### Quick List

`/quick-list` — pick a product, enter a quantity, add rows one at a time. Total updates live.

![Quick List](./docs/screenshots/quick-list.png)

### Catalog

`/products` — paginated product browser with category and text filter.

![Product Catalog](./docs/screenshots/products-catalog.png)

### CSV Import

`/products/import` — upload a CSV; per-row validation; upsert by product name.

![CSV Import](./docs/screenshots/csv-import.png)

### 404

Themed 404 page served from `resources/views/errors/404.blade.php`.

![404 page](./docs/screenshots/404.png)

---

## Prerequisites

- Docker Engine with the `docker compose` v2 CLI (any recent Docker Desktop, Docker CE, or Rancher Desktop release).
- That's it. PHP, Python, Node, MySQL all live inside the containers.

---

## Quickstart

```bash
git clone <repo-url> smart_shop_app
cd smart_shop_app

# 1. Root environment file (used by docker-compose for DB creds, app URL, etc.)
cp .env.example .env

# 2. Build images + start the three services (db / app / api).
docker compose up -d
```

The first build pulls MySQL 8, installs PHP extensions and Composer deps for Laravel, runs `npm ci && npm run build` for Tailwind v4 + daisyUI, and builds the FastAPI image. Expect **~60–90 seconds** on a cold cache.

Wait for the Laravel container to finish migrating. Tail the logs:

```bash
docker compose logs -f app
```

Look for:

```text
[entrypoint] APP_KEY not set — generating...
[entrypoint] Running migrations...
```

Then verify the app responds:

```bash
curl -I http://localhost:8000/
```

You should see `HTTP/1.1 200 OK`. Open:

- Laravel UI: <http://localhost:8000/>
- FastAPI docs: <http://localhost:8001/docs>
- Laravel healthcheck: <http://localhost:8000/up>

---

## Seeded defaults

The root `.env` is pre-populated with safe local defaults; you do not need to change anything to boot.

| Service | Host | Port | Credentials / notes |
| --- | --- | --- | --- |
| db | (internal) | 3306 | No host port published. Root `root` / `root`; app user `smart_grocery` / `smart_grocery` (DB `smart_grocery`). |
| app | `localhost` | 8000 | Laravel 11 + Livewire 3 + Mary UI 2 (Apache :80 → host :8000). |
| api | `localhost` | 8001 | FastAPI / Uvicorn, reading the same MySQL. |

Persistence:

- MySQL data → named volume `smart_shop_app_db_data`.
- Composer vendor dir → named volume `smart_shop_app_vendor` (named volume prevents the host bind mount from shadowing the image's `vendor/`).

Seeded content (idempotent, upsert by `name_en`):

- ~30 starter products from `laravel/database/seeds/data/products.csv`.
- 10 Bangladeshi recipes from `laravel/database/seeds/data/recipes.json` (each with 5–10 ingredients).

Migrations in `laravel/database/migrations/` run on every container boot (`php artisan migrate --force`). No telemetry, no external HTTP calls.

---

## Testing

Both test suites are wired through `docker compose exec`; no host-side PHP or Python needed.

**FastAPI** (51 tests, runs against the live MySQL inside the `api` container):

```bash
docker compose exec api pytest -q
```

**Laravel** (32 tests, PHPUnit 11):

```bash
docker compose exec app vendor/bin/phpunit
```

---

## Project layout

```text
smart_shop_app/
├── laravel/                       # Laravel 11 app (PHP, Blade, Livewire, Mary UI)
│   ├── app/
│   │   ├── Http/Controllers/      # Page + CSV controllers
│   │   ├── Livewire/              # Catalog, Recipe Planner, Quick List, CSV Importer
│   │   ├── Models/                # Product, Recipe, RecipeIngredient
│   │   └── Services/              # FastApiClient + FastApiException
│   ├── database/
│   │   ├── migrations/            # products / recipes / recipe_ingredients
│   │   └── seeders/data/          # products.csv, recipes.json, products.template.csv
│   ├── resources/views/           # Blade layouts, pages, error pages
│   ├── routes/web.php             # All web routes
│   ├── Dockerfile
│   └── docker-entrypoint.sh       # APP_KEY generate + migrate on boot
├── python/                        # FastAPI service
│   ├── app/
│   │   ├── main.py                # FastAPI app factory
│   │   ├── routers/               # health, scale, quick
│   │   ├── scaling.py             # Pure scaling math (3 modes)
│   │   ├── pricing.py             # Pure pricing + unit conversion
│   │   └── formatting.py          # BDT / qty formatters
│   ├── tests/                     # pytest suite
│   ├── Dockerfile
│   ├── pytest.ini
│   └── requirements.txt
├── docker-compose.yml             # Three services on a shared bridge network
├── .env.example                   # Copy to .env for local config
├── .gitignore
├── LICENSE
└── README.md                      # This file
```

Routes wired in `laravel/routes/web.php`:

```php
GET  /                       # Home (two-card landing)
GET  /products               # Product catalog
GET  /products/import        # CSV import form (Livewire)
POST /products/import        # CSV import handler (Livewire)
GET  /products/template.csv  # Downloadable CSV template
GET  /recipes/plan           # Recipe planner (Livewire)
GET  /quick-list             # Quick grocery list (Livewire)
GET  /up                     # Laravel 11 built-in healthcheck (Laravel 11 built-in)
```

404 / 500 / 503 render from `resources/views/errors/<code>.blade.php` (themed, not Laravel's default).

---

## Tech stack

- **Backend (web)** — Laravel 11 (PHP 8.3), Livewire 3.5, Mary UI 2.9.7, Tailwind v4, daisyUI 5.7.4, PHPUnit 11.
- **Backend (pricing)** — FastAPI 0.115, Uvicorn, Pydantic 2, SQLAlchemy 2.0, mysqlclient 2.2, httpx (client-internal only).
- **Database** — MySQL 8.0, shared by Laravel and FastAPI over the `smart-grocery-net` bridge network.
- **Frontend** — Blade templates + Livewire components; Tailwind v4 + daisyUI compiled into `public/build/` at image build time.
- **Packaging** — Docker Compose v2. One network (`smart-grocery-net`), two named volumes (`db_data`, `vendor`).

High-level request flow for the recipe planner:

```text
Browser  ──HTTP──▶  Laravel (:8000)  ──HTTP (FASTAPI_URL)──▶  FastAPI (:8001)  ──SQL──▶  MySQL 8 (db)
                    Blade + Livewire                         reads products / recipe_ingredients
                    renders scaled list                      returns scaled + priced rows
```

---

## Extending

### Add a product

Two paths, both upsert by `name_en` (case-insensitive):

1. **In-app CSV import** — open `/products/import`, upload a CSV. Required columns: `name_en,category,base_unit,package_size,price_bdt,price_unit,last_updated_at,source_note`. Row-level validation (unit whitelist, numeric price, valid date); valid rows upsert, invalid rows are reported with row numbers. Don't have a CSV handy? Download `/products/template.csv`.
2. **Seed file** — append rows to `laravel/database/seeds/data/products.csv`, then:

   ```bash
   docker compose exec app php artisan db:seed
   ```

### Add a recipe

Edit `laravel/database/seeds/data/recipes.json` (follow the existing schema: `slug, name_en, description, base_servings, ingredients[]` with `name_en, quantity_in_base_unit, scaling_mode, sort_order`). The `scaling_mode` is one of `linear`, `fixed`, or `step`:

- **`linear`** — quantity × `(people / base_servings)`. The default.
- **`fixed`** — quantity never changes regardless of headcount. Use for things like a couple of bay leaves where one pinch is enough.
- **`step`** — `ceil(quantity × factor)`. Use for countable items so you never under-purchase.

Then reseed:

```bash
docker compose exec app php artisan db:seed
```

### Change prices

Use the CSV import flow at `/products/import` — upload a CSV with the same `name_en` values and new `price_bdt` figures; the import upserts by name and the catalog picks up the new price on the next pricing call.

To reset to seed prices entirely (destructive — drops all tables, dev only):

```bash
docker compose exec app php artisan migrate:fresh --seed
```

---

## License

MIT. See [LICENSE](./LICENSE).
