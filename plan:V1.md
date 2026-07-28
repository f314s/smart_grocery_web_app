# Plan: Smart Grocery List Maker — v1

## 1. Intent

Build a Docker-Compose-based, two-service hobby app (Laravel + FastAPI + MySQL) that turns a CSV-imported Bangladeshi grocery catalog and a JSON-seeded recipe book into a recipe-scaled shopping list and a quick manual grocery list, each labeled **Estimated total**.

---

## 2. Schema Design

Database: `smart_grocery` on MySQL 8. All tables use `InnoDB` and `utf8mb4_unicode_ci`. Foreign keys are enforced. Migrations live in Laravel only; FastAPI only reads.

### Table: `products`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK, auto-increment | |
| `name_en` | `VARCHAR(120)` NOT NULL | Used for upsert matching. Unique index below. |
| `category` | `VARCHAR(60)` NULL | Free text (e.g., `Grains`, `Spices`). |
| `base_unit` | `ENUM('g','ml','pc','pk')` NOT NULL | Validation enforced at app layer too. |
| `package_size` | `DECIMAL(10,3)` UNSIGNED NULL | Display hint; not used in math v1. |
| `price_bdt` | `DECIMAL(10,2)` UNSIGNED NOT NULL | Per `price_unit`. |
| `price_unit` | `ENUM('g','kg','ml','L','pc','pk')` NOT NULL | Display label; `g` and `kg` group under same base. |
| `last_updated_at` | `DATE` NOT NULL | |
| `source_note` | `VARCHAR(255)` NULL | e.g., `Manual reference price`. |
| `created_at` | `TIMESTAMP` | Laravel timestamps. |
| `updated_at` | `TIMESTAMP` | Laravel timestamps. |

Indexes:

- `UNIQUE (name_en)` — drives upsert.
- `INDEX (category)` — for future category filtering.

### Table: `recipes`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK, auto-increment | |
| `slug` | `VARCHAR(120)` NOT NULL | URL-safe key, e.g., `biryani`. |
| `name_en` | `VARCHAR(120)` NOT NULL | |
| `description` | `VARCHAR(500)` NULL | |
| `base_servings` | `TINYINT UNSIGNED` NOT NULL | Default 4. |
| `created_at` | `TIMESTAMP` | |
| `updated_at` | `TIMESTAMP` | |

Indexes:

- `UNIQUE (slug)`.

### Table: `recipe_ingredients`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK, auto-increment | |
| `recipe_id` | `BIGINT UNSIGNED` NOT NULL | FK → `recipes.id` ON DELETE CASCADE. |
| `product_id` | `BIGINT UNSIGNED` NOT NULL | FK → `products.id` ON DELETE RESTRICT. |
| `quantity_in_base_unit` | `DECIMAL(12,3)` UNSIGNED NOT NULL | Recipe's base quantity at `base_servings`. |
| `scaling_mode` | `ENUM('linear','fixed','step')` NOT NULL | Per-ingredient scaling. |
| `sort_order` | `INT UNSIGNED` NOT NULL DEFAULT 0 | Display order. |
| `created_at` | `TIMESTAMP` | |
| `updated_at` | `TIMESTAMP` | |

Indexes:

- `INDEX (recipe_id, sort_order)` — fast recipe fetch in display order.
- `UNIQUE (recipe_id, product_id)` — prevents duplicate ingredients in one recipe.

### FK strategy

- `recipe_ingredients.recipe_id` → `recipes.id` cascade delete (delete recipe → drop its rows).
- `recipe_ingredients.product_id` → `products.id` restrict delete (keeps referential integrity; user must clear recipes first if a product is removed).

### Seed data (loadable via Laravel seeder reading `database/seeds/data/products.csv` and `recipes.json`)

- `products.csv`: ~30 common Bangladeshi staples.
- `recipes.json`: 10 recipes, each with an `ingredients` array referencing products by `name_en`.

---

## 3. Existing Files to Modify

The brief requires a clean project tree under a new directory and forbids touching any pre-existing repo files. The `V1-PLAN.md` and `brief:V1.md` files in `/home/faris/smart_shop_app/` are kept as documentation and are **not** modified by the build.

Files outside the new tree to update:

- None. The project tree is added under a new directory without modifying the host repo.

Files within the new project tree that ship as first-class files (these are *new*, but referenced as foundation in the next section):

- `docker-compose.yml` (new)
- `laravel/Dockerfile` (new)
- `python/Dockerfile` (new)
- `laravel/.env.example` (new)
- `.gitignore` (new — repo-root level)

---

## 4. New Files to Create

### Project root

- `docker-compose.yml`
- `.gitignore` (ignores `vendor/`, `node_modules/`, `.env`, `__pycache__/`, `.venv/`, `*.sqlite`, `.idea/`, `.vscode/`)
- `LICENSE` (MIT)
- `README.md`

### Database / seeds

- `laravel/database/seeds/data/products.csv` (template + ~30 starter rows)
- `laravel/database/seeds/data/products.template.csv` (downloadable template, header + one example row)
- `laravel/database/seeds/data/recipes.json` (10 recipes)

### Migrations

- `laravel/database/migrations/2026_07_26_000001_create_products_table.php`
- `laravel/database/migrations/2026_07_26_000002_create_recipes_table.php`
- `laravel/database/migrations/2026_07_26_000003_create_recipe_ingredients_table.php`

### Eloquent models

- `laravel/app/Models/Product.php`
- `laravel/app/Models/Recipe.php`
- `laravel/app/Models/RecipeIngredient.php`

### Controllers

- `laravel/app/Http/Controllers/ProductCatalogController.php` (catalog browse)
- `laravel/app/Http/Controllers/RecipePlannerPageController.php` (page wrapper)
- `laravel/app/Http/Controllers/QuickListPageController.php` (page wrapper)
- `laravel/app/Http/Controllers/CsvImportController.php` (upload + validation report)
- `laravel/app/Http/Controllers/CsvTemplateController.php` (downloads `products.template.csv`)

### Livewire components

- `laravel/app/Livewire/RecipePlanner.php`
- `laravel/app/Livewire/QuickGroceryList.php`
- `laravel/app/Livewire/CsvImporter.php`
- `laravel/app/Livewire/ProductCatalogTable.php`

### Blade views

- `laravel/resources/views/layouts/app.blade.php` (Mary UI shell, header/nav, footer)
- `laravel/resources/views/pages/home.blade.php` (two-card landing)
- `laravel/resources/views/pages/products/index.blade.php`
- `laravel/resources/views/pages/products/import.blade.php`
- `laravel/resources/views/pages/recipes/plan.blade.php`
- `laravel/resources/views/pages/recipes/_result.blade.php` (partial rendered by Livewire)
- `laravel/resources/views/pages/quick-list.blade.php`
- `laravel/resources/views/errors/404.blade.php` (Mary UI-styled)

### Service for FastAPI client

- `laravel/app/Services/FastApiClient.php` (HTTP client to FastAPI; reads `FASTAPI_URL` env)

### Routes

- `laravel/routes/web.php`
- `laravel/routes/console.php`

### Seeders

- `laravel/database/seeders/DatabaseSeeder.php`
- `laravel/database/seeders/ProductSeeder.php` (loads `products.csv`)
- `laravel/database/seeders/RecipeSeeder.php` (loads `recipes.json`)

### FastAPI service (`python/`)

- `python/Dockerfile`
- `python/pyproject.toml` (or `requirements.txt`)
- `python/app/main.py`
- `python/app/db.py` (SQLAlchemy engine bound to MySQL via env)
- `python/app/models.py` (SQLAlchemy mirror tables)
- `python/app/schemas.py` (Pydantic)
- `python/app/scaling.py` (pure functions: scale, format, round)
- `python/app/pricing.py` (price aggregation)
- `python/app/routers/scale.py` (POST `/scale-recipe`)
- `python/app/routers/quick.py` (POST `/price-quick-list`)
- `python/app/routers/health.py` (GET `/health`)
- `python/tests/test_scaling.py`
- `python/tests/test_pricing.py`
- `python/tests/test_formatting.py`

### Config

- `laravel/config/services.php` (add `fastapi` entry)
- `laravel/config/maryui.php` (if present after install)
- `laravel/tailwind.config.js`
- `laravel/postcss.config.js`

---

## 5. Query Strategy

### Catalog browse

```sql
SELECT id, name_en, category, base_unit, price_bdt, price_unit
FROM products
ORDER BY category, name_en;
```

Livewire component paginates 25/page. Filter param `?q=` performs `WHERE name_en LIKE ?` — case-insensitive, no fuzzy.

### CSV upsert (bulk)

A transaction is **not** used; the importer instead writes valid rows one-by-one via Eloquent:

```php
Product::updateOrCreate(
    ['name_en' => $row['name_en']],
    [
        'category' => $row['category'] ?? null,
        'base_unit' => $row['base_unit'],
        'price_bdt' => $row['price_bdt'],
        'price_unit' => $row['price_unit'],
        'last_updated_at' => $row['last_updated_at'],
        'source_note' => $row['source_note'] ?? null,
    ]
);
```

Validation errors are collected row-by-row and returned alongside successes.

### Recipe planner (called by FastAPI, not Laravel)

FastAPI endpoint:

```
POST /scale-recipe
{
  "recipe_slug": "biryani",
  "people": 6
}
```

SQL assembled by FastAPI:

```sql
SELECT
  ri.recipe_id,
  ri.product_id,
  ri.quantity_in_base_unit,
  ri.scaling_mode,
  p.name_en,
  p.base_unit,
  p.price_bdt,
  p.price_unit
FROM recipe_ingredients ri
JOIN products p ON p.id = ri.product_id
WHERE ri.recipe_id = ?
ORDER BY ri.sort_order;
```

Then Python applies scaling:

```text
factor = people / recipe.base_servings
quantity = base * factor       # for linear
quantity = base               # for fixed
quantity = ceil(base * factor) # for step
```

Price per row:

```text
price_bdt_per_base = price_bdt / factor_for_price_unit_to_base_unit
item_price = quantity_in_base_unit * price_bdt_per_base
```

Total = sum of item prices.

### Quick grocery list (FastAPI)

```
POST /price-quick-list
{
  "items": [
    {"product_id": 12, "quantity": 1500, "unit": "g"},
    {"product_id": 5, "quantity": 3, "unit": "pc"}
  ]
}
```

SQL:

```sql
SELECT id, name_en, base_unit, price_bdt, price_unit
FROM products WHERE id IN (?...);
```

Python maps incoming `unit` → base unit (`g` and `kg` both normalize to `g`), then applies pricing:

```text
converted_quantity = to_base_unit(quantity, unit)
item_price = converted_quantity * price_bdt_per_base_unit
```

Returns each line item + grand total.

### Display formatting (Python)

- `g` ≥ 1000 → kg with 1 decimal (e.g., `1.5 kg`); else `g` integer if whole, else up to 1 decimal.
- `ml` ≥ 1000 → L with 1 decimal; else `ml`.
- `pc` / `pk` always whole-number ≥ 1.

---

## 6. Test Plan

### Laravel feature tests (`tests/Feature/`)

1. `HomePageTest.php` — home loads with two cards (Plan by recipe / Quick grocery list).
2. `ProductCatalogTest.php` — table renders, pagination works, `q=` filter narrows results.
3. `CsvImportTest.php`:
   - Upload valid CSV → products imported, response shows N successes / 0 failures.
   - Upload CSV with one bad `base_unit` → only the bad row rejected; rest imported.
   - Upload CSV with missing required columns → import rejected, missing column names listed.
   - Upload non-CSV file → request rejected.
   - Re-uploading same CSV → update-by-name behavior (no duplicates).
   - Downloads `/products/template.csv` → response is `text/csv` with the correct header.
4. `RecipePlannerTest.php` — page renders; submits `people=6, slug=biryani` → renders scaled list with ≥ 1 row, totals present.
5. `QuickListTest.php` — page renders; adds an item → row appears in DOM, total updates.
6. `FourOhFourTest.php` — unknown route renders Mary UI-styled 404.

### Laravel unit tests

- `tests/Unit/FormatQuantityTest.php` — if Laravel mirrors the formatter, otherwise skip.

### FastAPI unit tests

- `python/tests/test_scaling.py`:
  - linear scaling at 4 → 4 base, 4 → 8 base; correct at boundaries.
  - `fixed` quantity stays constant.
  - `step` rounds up `2.3` → `3`.
- `python/tests/test_pricing.py`:
  - Price aggregation across multiple ingredients matches expected sum.
  - Missing product → response 404.
  - Unit conversion (`kg` → `g`) multiplies correctly.
- `python/tests/test_formatting.py`:
  - `950 g` → `950 g`, `1000 g` → `1 kg`, `1500 g` → `1.5 kg`, `999 ml` → `999 ml`, `1000 ml` → `1 L`, `pc`/`pk` always whole.
  - Sub-1 display (`0.4 g`) preserved; not silently zeroed.

### Manual smoke test (acceptance)

```bash
docker compose up --build
# Visit http://localhost:8000 — home loads.
# Visit /products — empty state, then import.
# Upload products.template.csv → green success banner.
# Visit /recipes/plan → choose "Chicken Biryani", enter 6 → scaled list renders.
# Visit /quick-list → pick product, qty 1.5, choose kg → row appears with BDT price.
# Curl /health on FastAPI returns `{"status":"ok"}`.
```

### Responsive acceptance pass

Resize to 375px wide: nav collapses to a menu, tables scroll horizontally or stack to cards, totals remain readable, touch targets ≥ 44px.

---

## 7. Risks and Assumptions

### Risks

- **MySQL container readiness race**: Laravel may run migrations before MySQL accepts connections. Mitigation: Compose `healthcheck` on MySQL + `depends_on: condition: service_healthy`.
- **Livewire + Mary UI version drift**: Mary UI's Livewire version requirement may mismatch a freshly installed Laravel 11. Mitigation: pin Livewire to the version Mary UI states in its docs and document that constraint in the README.
- **CSV parsing locale issues**: Decimal commas (e.g., `95,00`) in user CSV could be misparsed. Mitigation: enforce dot decimal in validation, reject commas with a clear error message.
- **Double-charging on upsert**: A flaky CSV with the same `name_en` could cause confusion. Mitigation: explicit `updateOrCreate` by `name_en` + a per-row "inserted" or "updated" tag in the response.
- **FastAPI container cold start**: First request may be slow; mitigated by uvicorn workers + simple, idempotent SQL.
- **Seeding order**: Recipes reference products by `name_en`; if `RecipeSeeder` runs before `ProductSeeder`, inserts will fail. Mitigation: `DatabaseSeeder` calls `ProductSeeder` before `RecipeSeeder`.
- **Timezone drift in `last_updated_at`**: Users in BD will upload CSVs with local dates. Mitigation: treat as date-only; parse with `Carbon::createFromFormat('Y-m-d', …)`; no time conversion.
- **CSV upload size**: Very large CSVs could OOM the PHP request. v1 mitigation: cap at 1 MB; surface clear error otherwise.
- **Tailwind 4 vs Mary UI**: Mary UI's preset for Tailwind 4 may be incomplete in some versions. Mitigation: follow Mary UI docs at install time and lock Tailwind to the version Mary UI explicitly supports.

### Assumptions

- The user runs Docker Desktop (or compatible) locally.
- Port `8000`, `8001`, `3306` are free.
- Recipes always reference at least one ingredient.
- `base_servings` is at least 1.
- Product `price_bdt > 0`.
- Users are on desktop or modern mobile browsers (no IE/legacy support).
- `name_en` is the user-facing canonical product name; v1 has no aliasing.
- The exact 10 recipes and ~30 starter products are picked by the agent (we agreed on this in the grilling session).
- The 4 canonical units are stable; we will not add `tbsp`/`tsp`/`cup` in v1.

---

## 8. Task List (vertical slices)

Each phase ends in something runnable / inspectable.

### Phase 0 — Repo bootstrap

1. Create `docker-compose.yml` with three services (`app`, `api`, `db`) and shared network.
2. Create `laravel/Dockerfile` based on `php:8.3-apache` with required PHP extensions.
3. Create `python/Dockerfile` based on `python:3.12-slim` with uvicorn.
4. Add repo-root `.gitignore` and `LICENSE` (MIT).
5. Add `.env.example` for both Laravel and Python with safe defaults (no real secrets).

**Done when:** `docker compose config` succeeds with no errors.

### Phase 1 — Laravel skeleton + DB connectivity

1. Generate Laravel app inside `laravel/` (or scaffold a minimal `public/index.php` + composer manifest if no internet).
2. Configure Apache + `.env` to point at the `db` service.
3. Add `mysqli`/`pdo_mysql` PHP extensions if missing.
4. Run `php artisan key:generate` inside the container entrypoint.

**Done when:** `docker compose up` brings Laravel up and hitting `/` returns 200.

### Phase 2 — Schema + migrations

1. Add the three migrations listed above.
2. Add Eloquent models.
3. Run `php artisan migrate` on first boot via entrypoint.

**Done when:** `SHOW TABLES` returns `products`, `recipes`, `recipe_ingredients`.

### Phase 3 — FastAPI service

1. Implement SQLAlchemy mirror models.
2. Implement `scaling.py` + `pricing.py` + display formatting.
3. Wire up `/health`, `/scale-recipe`, `/price-quick-list`.
4. Add `requirements.txt`.

**Done when:** `curl http://localhost:8001/health` returns `{"status":"ok"}`.

### Phase 4 — Mary UI + Tailwind

1. Install Mary UI per its Laravel preset (Tailwind 4 compatible release).
2. Configure `tailwind.config.js` with `content` globs covering Livewire views.
3. Create the base `layouts/app.blade.php` with a header (logo, nav) and footer.

**Done when:** Home page renders with Mary UI components and Tailwind classes resolve.

### Phase 5 — CSV import (happy path)

1. Author `products.template.csv` and `products.csv` (30 starter rows).
2. Build `CsvImporter` Livewire component: file input, parse, validate per row, upsert.
3. Build `/products/template.csv` download route.
4. Render `/products/import` page.

**Done when:** Upload of `products.csv` returns N successes and `GET /products` lists them.

### Phase 6 — CSV import (edge cases)

1. Reject unsupported `base_unit`.
2. Reject missing required columns.
3. Reject non-CSV MIME.
4. Show row-level errors.

**Done when:** A CSV with `base_unit=cup` is imported partially, with that row marked invalid.

### Phase 7 — Seeders

1. `ProductSeeder` reads `products.csv`, upserts on `name_en`.
2. `RecipeSeeder` reads `recipes.json`, resolves ingredients by `name_en`, populates `recipe_ingredients`.
3. `DatabaseSeeder` runs them idempotently on first boot via entrypoint.

**Done when:** `SELECT COUNT(*) FROM products` ≈ 30 and recipes have populated ingredients.

### Phase 8 — Recipe planner UI

1. Build `RecipePlanner` Livewire: dropdown of recipes, numeric servings, submit button.
2. On submit, call `FastApiClient::scale($slug, $people)`.
3. Render result table with formatted quantities and Estimated total.

**Done when:** Choosing `biryani` + 6 people produces a scaled table with totals.

### Phase 9 — Quick grocery list UI

1. Build `QuickGroceryList` Livewire with one row at a time.
2. Product select, quantity input, unit select (`g` / `kg` / `ml` / `L` / `pc` / `pk`).
3. Add calls `FastApiClient::quick($items)` on each add.

**Done when:** Adding 3 items shows a live total.

### Phase 10 — Error & responsive polish

1. Mary UI-styled 404.
2. Validation messages for empty servings / 0 servings.
3. Mobile responsive pass: collapse nav, stack tables, verify touch targets ≥ 44px.
4. Empty states on `/products`, `/recipes/plan`, `/quick-list`.

**Done when:** Lighthouse mobile view shows no horizontal scroll at 375px.

### Phase 11 — Tests + docs

1. Write FastAPI pytest suite.
2. Write Laravel feature tests for the happy paths and CSV edge cases.
3. Run both suites in CI-ready commands.
4. Author `README.md` with setup, screenshots placeholders, and extension notes.

**Done when:** Both test suites pass, README walks a new user from `git clone` to a working app.

### Phase 12 — Self-review

1. Run `simplify` skill against the diff.
2. Run `code-review` skill against the diff.
3. Address findings.
4. Hand back to user for final sign-off.

**Done when:** Both skills report without blocking issues.

---

**Status:** Plan saved. Awaiting user initiation before implementation begins.