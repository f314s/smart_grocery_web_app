# BRIEF: Smart Grocery List Maker — v1 Build

A local-first, hobby-grade web application for Bangladeshi grocery planning that lets users generate a recipe-driven shopping list (scaled by servings, with estimated prices) and a quick manual grocery list, seeded from CSV-imported products and JSON-seeded recipes.

---

## 🎯 OBJECTIVES & SCOPE

### In Scope

- Docker Compose stack: Laravel (PHP/Apache) + FastAPI (Python) + MySQL 8, all reachable from a single `docker compose up`.
- Laravel app with Blade + Livewire + Mary UI + Tailwind for two user-facing flows:
  - **Plan by recipe**: enter number of people + select a recipe → scaled ingredients, formatted units, per-line estimated prices, estimated total.
  - **Quick grocery list**: pick a product from the catalog, enter quantity, add row-by-row → estimated item prices + estimated total.
- FastAPI service that owns scaling logic, unit conversion, and price aggregation, reading/writing the shared MySQL.
- CSV product import UI in Laravel:
  - Upload button + downloadable template.
  - Row-level validation (required columns, base unit ∈ {g, ml, pc, pk}, numeric price, valid date).
  - Upsert by `name_en` (update if exists, insert otherwise); report successes and failures.
- Recipe seed loaded from a JSON file (10 starter Bangladeshi recipes).
- Starter product catalog (~30 common Bangladeshi staples) + CSV template that other agents can extend to ~150 items.
- README with one-command setup.
- Public GitHub-ready repo structure (`.gitignore`, MIT license, README, no secrets in tree).

### Out of Scope

- Web scraping / live price sync.
- Multi-shop or multi-city pricing.
- Price history, charts, analytics.
- Bengali-language UI or Bengali product names.
- Typo correction, fuzzy matching, autocomplete.
- User accounts, login, saved lists, shareable links.
- Multi-pack size pricing per product.
- Mobile app or PWA installability.
- ML-based recipe suggestions.
- Tailwind theme builder, shadcn, or any non-Mary UI design system.
- Any change to existing files in the repository outside the new project tree.

---

## ✅ ACCEPTANCE CRITERIA

### 1. Functional Requirements

- **App boots locally** with one command:
  - `docker compose up` brings up Laravel on `http://localhost:8000`, FastAPI on `http://localhost:8001`, MySQL on `3306`.
  - Laravel reaches FastAPI through the internal Docker network (`http://fastapi:8000`) using an env var.
  - MySQL credentials come from `.env`/Compose, never hardcoded.
- **Plan by recipe flow** returns:
  - One row per ingredient with: `product name`, `display quantity` (e.g., `1.5 kg`, `750 g`, `3 L`, `12 pc`), `scaled price BDT`, and a clearly labeled `Estimated total`.
  - Rounding: `pc`/`pk` quantities round up; `g`/`ml` show decimals when fractional.
  - Display formatting converts `1000 g → 1 kg` and `1000 ml → 1 L` automatically.
- **Quick grocery list flow** allows adding one row at a time:
  - User must select a valid product from the catalog; free-text entry without selection is rejected.
  - Each row shows product, display quantity, formatted unit, estimated price; total updates as items are added.
- **CSV import**:
  - Provides a downloadable CSV template file in the repo and a button in the UI to fetch it.
  - Upload accepts CSV; reports a per-row result (success/failure + reason).
  - Valid rows upsert into the `products` table by `name_en` (case-insensitive match).
  - Invalid rows do **not** create rows; the response shows the row number and reason.
- **Recipe seed**: 10 Bangladeshi recipes loaded from `recipes.json` on container start (idempotent seed).
- **Starter catalog**: ~30 starter products shipped and seeded from `products.csv` on container start (idempotent seed).

### 2. Technical & Safety Constraints

- **Data Safety**:
  - Migrations live in Laravel; FastAPI does not own schema migrations — both share the same MySQL via SQLAlchemy reading the existing schema.
  - All destructive operations (wiping DB, dropping volumes) require explicit user action; do not run them automatically.
  - No secrets in the repo. Provide `.env.example` only.
- **Security & Integrity**:
  - CSV uploads are validated server-side; reject non-CSV MIME/extension.
  - Numeric columns parsed with strict validation (no silent coercion).
  - Output is escaped in Blade templates; no `{!! ... !!}` for user-provided strings.
  - No external HTTP calls in v1.
- **Architecture Limits**:
  - Laravel owns all HTTP routes and views. FastAPI exposes only internal JSON endpoints, not user-facing HTML.
  - Single shared MySQL schema; FastAPI does not run its own DB.
  - Units restricted to `g`, `ml`, `pc`, `pk`. No other values accepted on import or via API.
  - No frontend framework beyond Livewire + Blade. No Vue/React/Inertia.
  - UI library restricted to Mary UI + Tailwind. No Bootstrap, DaisyUI, or shadcn.
  - File tree under a new project directory; do not modify pre-existing repo files outside the agreed scope.

### 3. Edge Cases & Error Handling

- **Empty states**:
  - Recipe list shows a clear "no recipes yet" message when the catalog is empty.
  - Quick grocery list shows a "no items added yet" placeholder.
  - Product catalog page shows "no products imported yet" when empty.
- **Bad input**:
  - Non-numeric servings → form validation error; no API call.
  - CSV with missing required columns → import rejected with the missing column names listed.
  - CSV with unsupported `base_unit` → row rejected; valid rows still imported.
  - Unknown recipe id from FastAPI → 404 with a user-friendly message in Laravel.
- **404s**: Unknown URLs render a styled 404 page (Mary UI-styled, not Laravel default).
- **Responsive behavior**:
  - Layouts collapse cleanly to a single column under 768px.
  - Touch targets ≥ 44px on mobile.
  - Tables become stacked cards or scroll horizontally on narrow viewports.
- **Quantity edge cases**:
  - `0` servings → blocked with validation message (cannot divide by zero).
  - Scaled `pc`/`pk` of `0` → allowed (recipe still lists it) but flagged as "0 — verify".
  - Scaled `g`/`ml` resulting in sub-1 display → still shown as e.g., `0.4 g` (do not silently zero out).

---

## 🏁 NEXT STEPS FOR AGENT/DEVELOPER

1. Read `V1-PLAN.md` and this brief end-to-end before writing any code.
2. Scaffold the project tree under a new directory inside the repo:
   - `app/` (Laravel), `python/` (FastAPI), `db/` (init SQL if needed), `docker-compose.yml`, `.env.example`, `README.md`.
3. Generate the deliverables in this order:
   1. `docker-compose.yml` + `Dockerfile`s for Laravel and FastAPI.
   2. Laravel project skeleton with Mary UI, Tailwind, and Livewire installed.
   3. MySQL schema (migrations) for `products`, `recipes`, `recipe_ingredients`.
   4. FastAPI service exposing scaling + pricing endpoints, reading the same MySQL.
   5. CSV import controller + Livewire page + downloadable template route.
   6. Recipe planner Livewire page + result view.
   7. Quick grocery list Livewire page.
   8. Seeders: `products.csv` (~30 items) and `recipes.json` (10 recipes).
   9. README with setup steps, screenshots placeholders, and extension notes.
4. After scaffolding, run the `simplify` skill against the changed code.
5. Run the `code-review` skill against the diff before requesting user sign-off.
6. Surface any unresolved decisions (e.g., final color tokens, exact recipe list) back to the user rather than guessing.
7. Do **not** start implementation until the user confirms this brief.