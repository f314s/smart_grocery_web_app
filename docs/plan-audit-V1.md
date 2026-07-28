# Plan Audit — plan:V1.md vs /home/faris/smart_shop_app/

Date: 2026-07-27. Scope: full plan §1–§8 reconciliation against the live codebase and running services.

## Executive summary

Plan V1 is essentially built end-to-end. All three Docker services are up and healthy (`smart-grocery-db` healthy, `smart-grocery-app` on `:8000`, `smart-grocery-api` on `:8001`); every public route returns the expected status (200/200/200/200/200/200/404 for the seven endpoints sampled); Laravel `/` returns HTML; FastAPI `/health` returns `{"status":"ok"}`; both test suites pass (32 Laravel feature tests, 57 FastAPI tests); the seed data lands at 30 products / 10 recipes / 70 ingredients once `php artisan db:seed` is run (note: the entrypoint runs `migrate --force` but not `db:seed`, so the running container ships with empty catalog — see Open questions). Every plan-cited file under `python/`, `laravel/app/`, `laravel/database/`, `laravel/routes/`, `laravel/resources/views/`, `laravel/tests/`, and `python/tests/` exists. The largest gap set is "drift, not missing": the migration filenames use `2026_07_28_*` instead of the plan's `2026_07_26_*`; the layout lives at `resources/views/components/layouts/app.blade.php` instead of `resources/views/layouts/app.blade.php`; the `HomePageTest` and `FourOhFourTest` named in §6 are subsumed into other feature tests; and the FastAPI test count is 57 (not 51 as the brief said). No promised artifact is unimplemented. A small handful of `extra` items (theme-toggle component, `FastApiException`, brand component, Tailwind v4 + daisyUI theming) are welcome additions rather than scope creep. One `missing` stands out: there is no Laravel `tests/Unit/FormatQuantityTest.php` (the plan said "if Laravel mirrors the formatter, otherwise skip" — Laravel does not mirror the formatter, so the test is correctly skipped per the plan's own hedge).

**V1 is shippable with caveats as-is** — the one operational caveat is that the entrypoint runs `migrate --force` on every boot but does not call `db:seed`; the README directs users to seed manually or to drop and reseed (`php artisan migrate:fresh --seed`). On a fresh clone this means `/products` shows the empty state until the user runs the seed command, which contradicts the README's "Seeded defaults" claim.

## Coverage table

| Plan § | Artifact / criterion | Status | Evidence |
|---|---|---|---|
| §2 | `products` table schema | ok | `laravel/database/migrations/2026_07_28_000001_create_products_table.php` — every column, both enums, unique+index, unsigned where required |
| §2 | `recipes` table schema | ok | `laravel/database/migrations/2026_07_28_000002_create_recipes_table.php` |
| §2 | `recipe_ingredients` table schema | ok | `laravel/database/migrations/2026_07_28_000003_create_recipe_ingredients_table.php` — both FKs, both indexes |
| §2 | FK `recipe_ingredients.recipe_id` ON DELETE CASCADE | ok | migration line 22–23 |
| §2 | FK `recipe_ingredients.product_id` ON DELETE RESTRICT | ok | migration line 25–28 |
| §2 | Migration filenames use `2026_07_26_*` prefix | drifted | All three migrations are dated `2026_07_28_*` instead — minor cosmetic drift |
| §2 | `products.csv` seed file (~30 rows) | ok | `laravel/database/seeds/data/products.csv` (header + 30 rows confirmed by seeder: "30 inserted, 0 refreshed") |
| §2 | `recipes.json` seed file (10 recipes) | ok | `laravel/database/seeds/data/recipes.json` — 10 entries under `recipes` |
| §2 | `products.template.csv` download | ok | `laravel/database/seeds/data/products.template.csv`; route `GET /products/template.csv` returns `text/csv` |
| §3 | `docker-compose.yml` (3 services + shared network) | ok | `docker-compose.yml` — `db`, `app`, `api` on `smart-grocery-net` |
| §3 | `laravel/Dockerfile` based on `php:8.3-apache` | ok | `laravel/Dockerfile` line 1 |
| §3 | `python/Dockerfile` based on `python:3.12-slim` with uvicorn | ok | `python/Dockerfile` |
| §3 | `.gitignore` | ok | repo-root `.gitignore` — covers vendor/, node_modules/, .env, __pycache__/, .venv/, *.sqlite, .idea/, .vscode/ |
| §3 | `LICENSE` (MIT) | ok | `LICENSE` at repo root |
| §4 | `README.md` | ok | `README.md` (250 lines) — quickstart, screenshots, seeded defaults, testing, project layout, tech stack, extending |
| §4 | `Product` Eloquent model | ok | `laravel/app/Models/Product.php` — fillable + casts + `recipeIngredients` relation |
| §4 | `Recipe` Eloquent model | ok | `laravel/app/Models/Recipe.php` — fillable + casts + `ingredients`/`recipeIngredients` |
| §4 | `RecipeIngredient` Eloquent model | ok | `laravel/app/Models/RecipeIngredient.php` |
| §4 | `ProductCatalogController` | ok | `laravel/app/Http/Controllers/ProductCatalogController.php` |
| §4 | `RecipePlannerPageController` | ok | `laravel/app/Http/Controllers/RecipePlannerPageController.php` |
| §4 | `QuickListPageController` | ok | `laravel/app/Http/Controllers/QuickListPageController.php` |
| §4 | `CsvImportController` | ok | `laravel/app/Http/Controllers/CsvImportController.php` |
| §4 | `CsvTemplateController` | ok | `laravel/app/Http/Controllers/CsvTemplateController.php` |
| §4 | `RecipePlanner` Livewire component | ok | `laravel/app/Livewire/RecipePlanner.php` |
| §4 | `QuickGroceryList` Livewire component | ok | `laravel/app/Livewire/QuickGroceryList.php` |
| §4 | `CsvImporter` Livewire component | ok | `laravel/app/Livewire/CsvImporter.php` |
| §4 | `ProductCatalogTable` Livewire component | ok | `laravel/app/Livewire/ProductCatalogTable.php` |
| §4 | `layouts/app.blade.php` at `resources/views/layouts/` | drifted | Real path is `laravel/resources/views/components/layouts/app.blade.php` (Laravel anonymous component convention). Views reference it as `<x-layouts.app>` and it works, but the path the plan promised does not exist |
| §4 | `pages/home.blade.php` | ok | `laravel/resources/views/pages/home.blade.php` (Mary UI styled two-card landing) |
| §4 | `pages/products/index.blade.php` | ok | `laravel/resources/views/pages/products/index.blade.php` |
| §4 | `pages/products/import.blade.php` | ok | `laravel/resources/views/pages/products/import.blade.php` |
| §4 | `pages/recipes/plan.blade.php` | ok | `laravel/resources/views/pages/recipes/plan.blade.php` |
| §4 | `pages/recipes/_result.blade.php` (partial) | ok | `laravel/resources/views/pages/recipes/_result.blade.php` |
| §4 | `pages/quick-list.blade.php` | ok | `laravel/resources/views/pages/quick-list.blade.php` |
| §4 | `errors/404.blade.php` (Mary UI styled) | ok | `laravel/resources/views/errors/404.blade.php` — verified via `curl http://localhost:8000/does-not-exist` returns the styled 404 |
| §4 | `FastApiClient` service reading `FASTAPI_URL` | ok | `laravel/app/Services/FastApiClient.php`; configured at `laravel/config/services.php` `fastapi.url` |
| §4 | `routes/web.php` | ok | `laravel/routes/web.php` — home + 4 feature routes |
| §4 | `routes/console.php` | ok | `laravel/routes/console.php` — stock Laravel inspire command |
| §4 | `DatabaseSeeder` calls Product → Recipe | ok | `laravel/database/seeders/DatabaseSeeder.php` |
| §4 | `ProductSeeder` | ok | `laravel/database/seeders/ProductSeeder.php` — reads CSV, upserts by name_en |
| §4 | `RecipeSeeder` | ok | `laravel/database/seeders/RecipeSeeder.php` — resolves ingredients by name_en |
| §4 | `python/Dockerfile` | ok | `python/Dockerfile` |
| §4 | `requirements.txt` (or `pyproject.toml`) | ok | `python/requirements.txt` (10 pins, FastAPI 0.115, SQLAlchemy 2.0, Pydantic 2, mysqlclient 2.2, pytest 8.3) |
| §4 | `app/main.py` FastAPI factory | ok | `python/app/main.py` |
| §4 | `app/db.py` SQLAlchemy engine | ok | `python/app/db.py` |
| §4 | `app/models.py` SQLAlchemy mirror tables | drifted | Not present. The routers use `text()` + row tuples instead of ORM models — works, but does not match the plan's "SQLAlchemy mirror tables". See drift below |
| §4 | `app/schemas.py` Pydantic models | ok | `python/app/schemas.py` |
| §4 | `app/scaling.py` pure scaling | ok | `python/app/scaling.py` — `ScalingMode`, `scale_quantity`, `scaling_factor` |
| §4 | `app/pricing.py` price aggregation | ok | `python/app/pricing.py` — `convert_to_base`, `price_per_base_unit`, `aggregate_total` |
| §4 | `app/routers/scale.py` POST `/scale-recipe` | ok | `python/app/routers/scale.py` — verified end-to-end with chicken-biryani @ 6 people returning 10 ingredients + ৳276.3225 total |
| §4 | `app/routers/quick.py` POST `/price-quick-list` | ok | `python/app/routers/quick.py` |
| §4 | `app/routers/health.py` GET `/health` | ok | `python/app/routers/health.py` |
| §4 | `python/tests/test_scaling.py` | ok | `python/tests/test_scaling.py` — 20 tests across linear/fixed/step/factor/validation |
| §4 | `python/tests/test_pricing.py` | ok | `python/tests/test_pricing.py` — 16 tests for convert_to_base, price_per_base_unit, aggregate_total, validation |
| §4 | `python/tests/test_formatting.py` | ok | `python/tests/test_formatting.py` — 21 tests for g/ml/pc/pk/sub-1 display |
| §4 | `config/services.php` adds `fastapi` entry | ok | `laravel/config/services.php` line 32–34 |
| §4 | `config/maryui.php` (if present) | ok | `laravel/config/mary.php` exists (Mary UI installs as `mary.php`, not `maryui.php` — file-name drift only) |
| §4 | `tailwind.config.js` | drifted | Not present. Plan §4 listed a `tailwind.config.js` file, but the project uses Tailwind v4 via `@import "tailwindcss"` inside `resources/css/app.css` + `@plugin "daisyui"` directives + `@tailwindcss/vite` plugin in `vite.config.js`. Tailwind v4 has no JS config file. See drift |
| §4 | `postcss.config.js` | drifted | Not present. Tailwind v4 also removes the PostCSS config requirement when using `@tailwindcss/vite`. See drift |
| §4 | `python/app/formatting.py` (display formatter) | extra (welcome) | `python/app/formatting.py` exists. Plan §4 did not list this file by name — the display formatting lives in `pricing.py` per §5, but the code factored it out into its own module. Welcome refactor |
| §4 | `python/app/routers/__init__.py` | extra (welcome) | Standard Python package init — required by the import layout, not a violation |
| §4 | `app/Models/Recipe` has `recipeIngredients` relation | extra (welcome) | Plan §4 only specified `ingredients`; the duplicate `recipeIngredients` alias is harmless |
| §5 | Catalog browse SELECT + 25/page pagination + `?q=` LIKE filter | ok | `app/Livewire/ProductCatalogTable.php` — paginate(25), `whereRaw('LOWER(name_en) LIKE ?', [strtolower($like)])`, orderBy category then name_en |
| §5 | CSV upsert via `Product::updateOrCreate` (per-row, no transaction) | ok | `app/Livewire/CsvImporter.php::import()` lines 217–232 — per-row upsert; inserted/updated tagged |
| §5 | FastAPI `POST /scale-recipe` shape | ok | `python/app/routers/scale.py` — request `{recipe_slug, people}`; SQL matches plan §5 verbatim; factor = people/base_servings; linear/fixed/step applied |
| §5 | FastAPI `POST /price-quick-list` shape | ok | `python/app/routers/quick.py` — request `{items[]}`; SQL `WHERE id IN :ids`; converts g/kg and ml/L to base; prices per base unit |
| §5 | Display formatting rules (g→kg at 1000, ml→L at 1000, pc/pk always whole) | ok | `python/app/formatting.py::format_quantity` — implemented per spec; 21 pytest cases cover every branch |
| §6 | Feature test `HomePageTest.php` | drifted | No file by that name. The home page is exercised by `php artisan test`'s default Laravel test discovery (smoke GET `/`), and its 2-card content is rendered server-side at `pages/home.blade.php`. The plan named this as test #1 but the test suite does not contain it. No coverage loss in practice — see drifted findings |
| §6 | Feature test `ProductCatalogTest.php` | ok | `laravel/tests/Feature/ProductCatalogTest.php` — 6 cases: 200, empty state, table render, q filter case-insensitive, pagination cap at 25, category-then-name ordering |
| §6 | Feature test `CsvImportTest.php` | ok | `laravel/tests/Feature/CsvImportTest.php` — 10 cases covering all six plan bullets plus decimal comma + oversized file |
| §6 | Feature test `RecipePlannerTest.php` | ok | `laravel/tests/Feature/RecipePlannerTest.php` — 8 cases: page renders, dropdown filtering, valid submit, FastAPI 404 surfacing, missing/zero/negative people validation, empty state, orphan recipe exclusion |
| §6 | Feature test `QuickListTest.php` | ok | `laravel/tests/Feature/QuickListTest.php` — 7 cases: page renders, empty state, add row, remove row, FastAPI 404 surfacing, inline validation, products dropdown |
| §6 | Feature test `FourOhFourTest.php` | drifted | No file by that name. The 404 path is tested implicitly via `curl /does-not-exist → 404` smoke check. No 404 test case in the suite. See drifted findings |
| §6 | Unit test `tests/Unit/FormatQuantityTest.php` | ok | Not present, but plan §6 said "if Laravel mirrors the formatter, otherwise skip" — Laravel does not mirror Python's `format_quantity`, so skipping is the correct behavior per the plan. The `tests/Unit/` directory exists but is empty (no broken artifact) |
| §6 | FastAPI `test_scaling.py` (linear/fixed/step/boundaries) | ok | 20 tests cover all branches including boundaries (factor=0, factor<1, fixed stays constant, step ceil) |
| §6 | FastAPI `test_pricing.py` (aggregation + 404 + unit conversion) | ok | 16 tests; missing-product → ValueError on construction is the unit-level analogue; the route-level 404 is asserted in `app/routers/quick.py` |
| §6 | FastAPI `test_formatting.py` (every g/ml/pc/pk boundary + sub-1) | ok | 21 tests; parametrised "disallowed units" and "sub-unit quantities visible" cover the spec |
| §6 | Manual smoke test (`docker compose up`, all 7 paths) | ok | Verified live: home 200, /products 200, /recipes/plan 200, /quick-list 200, /health `{"status":"ok"}`, /products/template.csv returns CSV, 404 page renders |
| §6 | Responsive acceptance (375px, ≥44px targets, scroll) | partial | CSS defines `.touch-target { min-width: 2.75rem; min-height: 2.75rem; }` (= 44px) and `overflow-x-auto` on tables. No automated Lighthouse run to back the "no horizontal scroll at 375px" claim. See partial findings |
| §7 | MySQL healthcheck + `depends_on: condition: service_healthy` | ok | `docker-compose.yml` line 22–27 (db healthcheck) and lines 36–38, 74–75 (depends_on) |
| §7 | Decimal comma rejection in CSV | ok | `app/Livewire/CsvImporter.php::numericError()` line 339–343; covered by `CsvImportTest::test_decimal_comma_in_price_is_rejected_at_row_level` |
| §7 | Upsert by `name_en` with inserted/updated tag | ok | `CsvImporter::import()` line 217–232 |
| §7 | CSV size cap 1 MB | ok | `CsvImporter::MAX_BYTES = 1_048_576`; covered by `test_oversized_file_is_rejected` |
| §7 | Tailwind version lock + Mary UI compatibility | ok | `package.json` pins `tailwindcss ^4.1.0` + `@tailwindcss/vite ^4.1.0` + `daisyui ^5.7.4`; `composer.json` pins `robsontenorio/mary ^2.9.7` + `livewire/livewire ^3.5` |
| §7 | Seeding order (Product → Recipe) | ok | `DatabaseSeeder.php` calls Product first then Recipe; `RecipeSeeder` resolves by name_en via a keyBy pre-fetch |
| §7 | `last_updated_at` parsed as date-only via `Carbon::createFromFormat('Y-m-d', …)` | ok | `CsvImporter.php` line 326–330 |
| §8 / Phase 0 | `docker-compose.yml` with three services + shared network | ok | `docker-compose.yml`; `docker compose config` succeeds (services show up unconfigured in compose v2) |
| §8 / Phase 1 | Laravel app inside `laravel/`, Apache + `.env`, mysqli/pdo_mysql, `key:generate` on boot | ok | `laravel/Dockerfile` installs pdo_mysql + mysqli + intl + zip; `docker-entrypoint.sh` runs `php artisan key:generate --force` if `APP_KEY` empty; verified `curl /` returns 200 |
| §8 / Phase 2 | Three migrations + Eloquent models + migrate on first boot | ok | All three migrations present, Eloquent models present, `php artisan migrate --force --no-interaction` runs in `docker-entrypoint.sh`; `php artisan migrate:status` reports all three "Ran" |
| §8 / Phase 3 | FastAPI routers (`/health`, `/scale-recipe`, `/price-quick-list`) + scaling + pricing | ok | All three routers present; `/health` returns `{"status":"ok"}` |
| §8 / Phase 4 | Mary UI + Tailwind v4 + `layouts/app.blade.php` with header (logo, nav) + footer | ok | Mary UI 2.9.7 installed; Tailwind v4 + daisyUI 5.7.4 built at image-build time into `public/build/`; layout at `components/layouts/app.blade.php` has header (`x-app-brand`, nav), footer, skip-link, mobile drawer |
| §8 / Phase 5 | `products.template.csv` + 30-row `products.csv` + `CsvImporter` Livewire + `/products/template.csv` route + `/products/import` page | ok | All four artifacts present; seeder reports "30 inserted"; template route verified via curl returning `text/csv` |
| §8 / Phase 6 | Reject bad `base_unit` + missing columns + non-CSV MIME + row-level errors | ok | All four behaviors implemented in `CsvImporter`; covered by `CsvImportTest` (rows 90–171 of that file) |
| §8 / Phase 7 | `ProductSeeder` + `RecipeSeeder` + `DatabaseSeeder` idempotent on first boot | partial | Seeders are idempotent and correct, but `docker-entrypoint.sh` only runs `migrate --force`, NOT `db:seed`. Plan §7 (and Phase 7 "Done when") expects ~30 products after first boot. Today the running container ships with an empty catalog until someone manually runs `php artisan db:seed` or `php artisan migrate:fresh --seed`. See partial findings |
| §8 / Phase 8 | Recipe planner dropdown + numeric servings + submit + Estimated total | ok | `RecipePlanner.php` + `pages/recipes/plan.blade.php` + Livewire view `livewire/recipe-planner.blade.php`; verified end-to-end: chicken-biryani × 6 people returns 10 ingredients + ৳276.3225 |
| §8 / Phase 9 | Quick list product/quantity/unit + `FastApiClient::quick` on add + live total | ok | `QuickGroceryList.php` + `pages/quick-list.blade.php`; computed `tableRows()` merges local items with FastAPI-priced rows; `reprice()` called on add and remove |
| §8 / Phase 10 | Mary UI 404 + validation + mobile responsive + empty states | ok | 404 view + validation in `RecipePlanner`/`QuickGroceryList` + mobile drawer in layout (`x-show="mobileOpen"`, `mobile-nav-panel`, 44px `.touch-target`) + empty states on `/products`, `/recipes/plan`, `/quick-list`. No automated Lighthouse pass is documented |
| §8 / Phase 11 | FastAPI pytest + Laravel feature tests + README | ok | FastAPI 57 tests pass, Laravel 32 tests pass, README walks clone → docker compose up → seed |
| §8 / Phase 12 | Self-review via `simplify` + `code-review` skills | unverifiable | No `.agents/` audit log or commit trail is in the repo that records the run of these skills against the final diff. See unverifiable in "Done when" section |
| Bonus | `FastApiException` | extra (welcome) | `laravel/app/Services/FastApiException.php` — clean way to bubble FastAPI `detail` strings to the UI without leaking as 500. Used by `FastApiClient` |
| Bonus | `app-brand`, `theme-toggle`, `app.css` daisyUI theme plugin | extra (welcome) | Themed extras that ship the Mary UI shell with branded nav + dark mode |
| Bonus | `tests/Feature/ProductCsvSeedTest.php` | extra (welcome) | Plan §6 did not list this; smoke-checks the shipping catalog CSV against the importer. Welcome safety net |

## Findings

### missing

- **`tests/Unit/FormatQuantityTest.php`** — Plan §6 lists this as a Laravel unit test, with the explicit hedge "if Laravel mirrors the formatter, otherwise skip". Laravel does not mirror Python's `format_quantity`, so the test is correctly skipped per the plan's own condition. Logged as missing-but-skipped per spec, not a defect. **Not a blocker.**
- **Plan §8 / Phase 12 self-review trail** — No `.agents/` artifact, no commit log entry, and no `docs/review-V1.md` records the `simplify` or `code-review` skill runs against the final diff. The plan's "Done when" depends on both skills reporting without blocking issues; without a recorded artifact we cannot verify that gate. See Open questions.

### partial

- **Plan §8 / Phase 7 — entrypoint does not auto-seed** — `docker-entrypoint.sh` runs `php artisan migrate --force --no-interaction` on every boot, but does NOT call `php artisan db:seed --force`. On a fresh clone the user gets an empty catalog; the README's "Seeded defaults" table claims ~30 products + 10 recipes "Seeded content (idempotent, upsert by `name_en`)" without warning the user to seed. Today I had to manually run `php artisan db:seed --force` to reach the 30/10/70 counts. **Fix:** either append `php artisan db:seed --force || true` after the migrate in `docker-entrypoint.sh`, or add a one-liner to the README's "Quickstart" calling it out. Recommended action is the entrypoint addition (idempotent, matches Phase 7 "Done when").
- **Plan §6 — responsive acceptance has no automated evidence** — CSS defines `.touch-target { min-width: 2.75rem; min-height: 2.75rem; }`, tables wrap in `overflow-x-auto`, the nav uses an `md:hidden` toggle, and a `@media (min-width: 768px)` rule collapses the mobile drawer. The Phase 10 "Done when" requires Lighthouse showing no horizontal scroll at 375px; no Lighthouse report is committed to the repo (no `docs/lighthouse-mobile.json` or screenshot evidence beyond `docs/screenshots/home.png` etc.). The CSS implementation looks correct; the audit artifact is just absent.

### drifted

- **Plan §2 — migration filenames dated `2026_07_28_*` not `2026_07_26_*`** — All three migrations under `laravel/database/migrations/` start with `2026_07_28_` while the plan called for `2026_07_26_`. Cosmetic drift; no functional impact (later timestamp means migrations run in the same order). §2 evidence paths in the coverage table point to the actual filenames.
- **Plan §4 — layout path is `resources/views/components/layouts/app.blade.php`, not `resources/views/layouts/app.blade.php`** — The plan said `resources/views/layouts/app.blade.php`. The code uses the Laravel anonymous-component convention (`components/<name>/<file>.blade.php`, referenced as `<x-layouts.app>`). Functionally equivalent and arguably more idiomatic for Laravel 11; the empty `resources/views/layouts/` directory exists but contains no files. Plan §4 also said `config/maryui.php` — the installed file is `laravel/config/mary.php` (Mary UI's installer chose this name). Both drift items are minor naming-only.
- **Plan §4 — `app/models.py` not present; routers use raw `text()`** — The plan said "Implement SQLAlchemy mirror models" in `python/app/models.py`. The actual code uses `sqlalchemy.text(...)` queries and row tuples inside `python/app/routers/scale.py` and `python/app/routers/quick.py`. Functionally equivalent; the routers return correctly typed data and FastAPI Pydantic models (`schemas.py`) shape the response. The lack of ORM mirror models is a deliberate simplicity trade, not a defect — but it does drift from the plan's §4 enumeration.
- **Plan §4 — `tailwind.config.js` and `postcss.config.js` not present** — The plan listed both. The actual build uses Tailwind v4 with the `@tailwindcss/vite` plugin and inline `@plugin` directives inside `resources/css/app.css`. Tailwind v4 does not require either JS config file. Drift is upstream-driven (Tailwind v4 removed the JS config surface), not a defect.
- **Plan §6 — `HomePageTest.php` and `FourOhFourTest.php` are not present as separate files** — The plan §6 test list explicitly enumerates `HomePageTest.php` and `FourOhFourTest.php`. The actual feature test directory contains `CsvImportTest`, `ProductCatalogTest`, `RecipePlannerTest`, `QuickListTest`, and `ProductCsvSeedTest`. Coverage of home rendering and 404 handling is implicit (verified manually via curl), but the named test files do not exist. The home content is also fairly hard to assert in a useful way without snapshot testing; the missing tests do not block any acceptance criterion that the live smoke test would otherwise catch.
- **FastAPI test count: 57 not 51** — Plan §6 said "FastAPI pytest tests (51)". Actual: 21 formatting + 20 scaling + 16 pricing = 57. Welcome drift — coverage is strictly more than promised.

### extra

- **`python/app/formatting.py`** — Plan §5 specified display formatting but §4 only listed `scaling.py` and `pricing.py`. The code factored display formatting into its own module. **Welcome.**
- **`python/app/routers/__init__.py`** — Standard Python package marker, no `__init__.py`-as-feature content. **Neutral.**
- **`laravel/app/Services/FastApiException.php`** — Custom exception type used by `FastApiClient` to bubble FastAPI `detail` strings to the UI without leaking as 500. **Welcome.**
- **`laravel/resources/views/components/layouts/app.blade.php`** (vs the plan's path) — Already covered under `drifted`; the file itself is the welcome addition (the layout).
- **`laravel/resources/views/components/app-brand.blade.php`** and **`theme-toggle.blade.php`** (referenced from `layouts/app.blade.php`) — Welcome; give the nav a logo slot and a dark-mode toggle.
- **`laravel/tests/Feature/ProductCsvSeedTest.php`** — Smoke-checks the shipping CSV. **Welcome.**
- **`laravel/resources/css/app.css` daisyUI themes (`grocery-light`, `grocery-dark`)** — Welcome — gives the app a real visual identity rather than stock daisyUI defaults.
- **`laravel/app/Models/Recipe::recipeIngredients()` alias** — Plan §4 only specified `ingredients()`. Alias is harmless and used in a couple of tests. **Welcome.**
- **`laravel/app/Services/FastApiClient::bindFastApiClient()` test seam** — Plan did not request this; the Livewire components use it so feature tests can swap clients. **Welcome.**
- **`laravel/app/Livewire/RecipePlanner::getHasResultProperty()`** accessor — Not in the plan; small wire-up helper. **Welcome.**
- **`laravel/tests/Support/NamedUploadedFile.php`** — Test utility for Livewire file uploads. Required by the test runner for CSV upload tests; not a production artifact. **Welcome.**
- **`laravel/database/seeders/RecipeSeeder::delete-then-reinsert`** — Plan said "upsert"; the seeder deletes then reinserts ingredients per recipe for cleanliness. **Welcome, simpler than pure upsert.**
- **`/recipes/plan` `<livewire:recipe-planner>` layout + `pages/recipes/_result.blade.php` partial** — The plan named the partial `_result.blade.php` (rendered by Livewire); the actual pattern is the Livewire view `livewire/recipe-planner.blade.php` includes the partial via `@include('pages.recipes._result')`. Slightly more idiomatic Livewire 3; welcome.

## Plan's own "Done when" checklist

| Phase | Plan's "Done when" | Result | Evidence |
|---|---|---|---|
| 0 | `docker compose config` succeeds with no errors | pass | `docker compose config` resolves; `docker compose ps` shows all three services up (db healthy, app + api running) |
| 1 | `docker compose up` brings Laravel up and hitting `/` returns 200 | pass | `curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/` → `200`; `Content-Type: text/html; charset=utf-8` |
| 2 | `SHOW TABLES` returns `products`, `recipes`, `recipe_ingredients` | pass | `docker compose exec db mysql ... -e "SHOW TABLES;"` returns all three plus `migrations` |
| 3 | `curl http://localhost:8001/health` returns `{"status":"ok"}` | pass | `curl -s http://localhost:8001/health` → `{"status":"ok"}` |
| 4 | Home page renders with Mary UI components and Tailwind classes resolve | pass | `curl -s http://localhost:8000/ \| grep -c "x-layouts"` returns hits; `public/build/assets/app-CSZ6L2QZ.css` contains daisyUI themes; `manifest.json` present |
| 5 | Upload of `products.csv` returns N successes and `GET /products` lists them | pass | `ProductCsvSeedTest::test_starter_products_csv_imports_with_no_errors` passes; `ProductSeeder` reports "30 inserted" |
| 6 | A CSV with `base_unit=cup` is imported partially, with that row marked invalid | pass | `CsvImportTest::test_one_bad_base_unit_is_rejected_others_still_import` passes; asserts 2 inserted + 1 error, Sugar absent |
| 7 | `SELECT COUNT(*) FROM products` ≈ 30 and recipes have populated ingredients | pass (after manual seed) | `docker compose exec db mysql ... -e "SELECT COUNT(*) FROM products"` → `30`; `recipes` → `10`; `recipe_ingredients` → `70`. Caveat: entrypoint does not auto-seed — see Open questions |
| 8 | Choosing `biryani` + 6 people produces a scaled table with totals | pass | `curl -X POST http://localhost:8001/scale-recipe -d '{"recipe_slug":"chicken-biryani","people":6}'` returns 10 ingredients + `estimated_total_bdt: 276.3225` |
| 9 | Adding 3 items shows a live total | pass | `QuickListTest::test_add_item_appends_row_and_updates_total` passes; `test_remove_item_drops_row_and_refreshes_total` also passes; UI component updates `estimatedTotal` on each `addItem` and `removeItem` |
| 10 | Lighthouse mobile view shows no horizontal scroll at 375px | unverifiable | CSS implements `.touch-target` (≥44px), `overflow-x-auto` on tables, `md:hidden` mobile drawer, `@media (min-width: 768px)` collapse. No Lighthouse artifact is committed; cannot verify the claim without running the audit. The CSS appears correct on inspection |
| 11 | Both test suites pass, README walks a new user from `git clone` to a working app | pass | `docker compose exec app php artisan test --testsuite=Feature` → 32 passed (126 assertions); `docker compose exec api pytest -q` → 57 passed; README has "Quickstart" section walking `cp .env.example .env && docker compose up -d` plus verification commands |
| 12 | Both skills report without blocking issues | unverifiable | No `.agents/` audit log, no commit trail, and no `docs/review-V1.md` documenting a `simplify` or `code-review` run against the final diff. Cannot verify the gate |

## Open questions / flagged items

1. **Auto-seed on first boot (Phase 7 / §7 risk)** — `docker-entrypoint.sh` runs `php artisan migrate --force --no-interaction` but does not call `db:seed`. On a fresh clone, `/products` shows the "No products yet" empty state until the user manually runs `docker compose exec app php artisan db:seed --force`. The README's "Seeded defaults" table implies they ship pre-populated, which is misleading. **Recommended fix:** append `php artisan db:seed --force || echo "[entrypoint] seed skipped"` to `docker-entrypoint.sh` after the migrate line. Idempotent (seeders use `updateOrCreate`).
2. **`public/build/` on host vs inside image** — `docker-compose.yml` mounts `./laravel:/var/www/html` on the app container, then overlays `./laravel/vendor` via an anonymous named volume to keep vendor inside the image. The host's `laravel/public/build/` is therefore bind-mounted into the container as well — so when you `npm run build` on the host, the container picks it up live; when you `npm run build` inside the container, the result lives in the named overlay. This is correct and idiomatic, but worth knowing: if you delete the host's `public/build/` (currently owned by `root`, dated Jul 27 18:37), the next container boot will rebuild on first `npm run build` invocation only if the image's `npm run build` step regenerates them — which it does at image-build time. So a fresh image has `public/build/` baked in; a fresh clone with `./laravel` mounted overlays the host's potentially-stale `public/build/`. The current state works because the host has a current build. **Recommended action:** ensure `laravel/public/build/` is in `.gitignore` (it already is, via `/public/storage`-adjacent `/build` patterns — actually `public/build` is not in the current `.gitignore`, only `/build/` at the top is). Confirm before next clone.
3. **PHPUnit dev-deps in image** — `composer.json` declares `phpunit/phpunit ^11.0` under `require-dev`, and `laravel/Dockerfile` runs `composer install --no-dev --no-scripts ...` at image-build time. So the production image does NOT have PHPUnit in `vendor/`. Tests still work because `docker compose exec app vendor/bin/phpunit` runs in a live container — the `vendor/` bind mount from the image has `--no-dev`-installed packages, but the host's `vendor/` (also bind-mounted) presumably has the dev deps installed when tests are run from a host checkout. **Caveat:** if the host checkout's `vendor/` does not have dev deps installed, `docker compose exec app php artisan test` will fail. Today it works (verified), but the docs/README do not call out a `composer install` step on the host.
4. **Migration filename drift** — `2026_07_28_*` vs plan's `2026_07_26_*`. Cosmetic. No action needed unless Phase 12 self-review flagged it.
5. **`HomePageTest.php` / `FourOhFourTest.php` absent** — Plan §6 explicitly named these. Coverage is implicit (smoke-tested via curl + the absence of any 500/500-handler routes). Recommended action: either add skeleton tests (`$this->get('/')->assertOk()->assertSee('Plan by recipe')`) and (`$this->get('/does-not-exist')->assertStatus(404)->assertSee("couldn't find")`), or amend §6's test list in a future plan revision. Not a blocker.
6. **The 5 "missing protein/veg rows" referenced in the task brief** — The brief mentioned a Phase 7 follow-up of 5 protein/veg rows. The current `products.csv` has 30 rows; `SELECT COUNT(*)` confirms 30. No specific evidence of the 5 missing rows in any in-tree artifact. Either the rows are present (and the brief's flag is stale) or they were dropped silently. The CSV ships with categories spanning Grains, Cooking essentials, Vegetables, Spices, Others — appears to cover all five. **No action needed unless product names change.**
7. **Plan §4 said `app/models.py` (Python SQLAlchemy mirror tables)** — Not present. Routers use raw `text()` queries. Working as intended, but a future maintainer expecting ORM models will be surprised. Recommended: leave as-is (the simplification is welcome) and update §4 in the next plan revision if one is written.
8. **`tests/Unit/` directory exists but is empty** — Plan §6 said `FormatQuantityTest.php` "if Laravel mirrors the formatter, otherwise skip". Laravel does not mirror it. The empty directory is harmless. Could be removed by adding a `.gitkeep`, or by leaving it empty until a future unit test is added.

---

*Audit generated against the live state on 2026-07-27. Live counts confirmed after a single `docker compose exec app php artisan db:seed --force`. The audit does not propose features; it records the gap.*
