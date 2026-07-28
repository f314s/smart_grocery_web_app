# Smart Grocery List Maker — v1 Plan

## 1. Project Overview

A local-first web application for creating smart grocery lists based on:

1. **Recipes** — enter the number of people and select a dish to generate scaled ingredients and an estimated price.
2. **Quick grocery shopping** — select grocery products, enter quantities, and calculate an estimated total.

The application is designed around Bangladeshi grocery products and recipes, while using English-only names and interface text in v1.

## 2. Goals for v1

- Build a working hobby project that runs on one local PC.
- Support common Bangladeshi grocery products.
- Support approximately 150 products eventually, starting with a smaller starter catalog.
- Scale recipes for a chosen number of people.
- Calculate estimated grocery prices using a local catalog.
- Allow products to be imported from CSV files.
- Keep the first release simple and avoid unnecessary complexity.
- Publish the project on GitHub.

## 3. Technology Stack

| Area | Choice |
|---|---|
| Web framework and frontend | Laravel with Blade and Livewire |
| UI component library | Mary UI |
| Styling | Tailwind CSS |
| Python service | FastAPI |
| Database | MySQL |
| Local development | Docker Compose |
| Deployment | Local first; hosting considered later |

### Responsibility split

#### Laravel

Laravel owns the user-facing application:

- Web routes and pages
- Blade layouts
- Livewire components
- Mary UI components
- Product and recipe selection screens
- Quick grocery list screen
- CSV upload interface
- Validation messages
- Displaying calculated results

#### Python / FastAPI

Python owns calculation and data-processing logic:

- Recipe scaling
- Unit conversion
- Display-unit formatting
- Price aggregation
- Future product-price scraping
- Potential future data-processing features

#### MySQL

Laravel and FastAPI use one shared MySQL database. This avoids duplicated product and recipe data during v1.

## 4. Main User Flows

### 4.1 Plan by recipe

The user will:

1. Open the recipe planner.
2. Enter the number of people.
3. Search for or select a recipe by its exact English name.
4. Submit the plan.
5. View:
   - Scaled ingredients
   - Shopping quantities
   - Formatted units
   - Estimated price per ingredient
   - Estimated total

### 4.2 Quick grocery list

The user will:

1. Open the quick grocery list page.
2. Select a product from the catalog.
3. Enter a quantity.
4. Add the item one row at a time.
5. Continue adding products.
6. View:
   - Product name
   - Quantity
   - Unit
   - Estimated item price
   - Estimated total

There will be no fuzzy matching or typo correction in v1. Users must select a valid catalog product or correct their input.

## 5. Product Catalog

The initial catalog will contain common Bangladeshi grocery products, including:

- Vegetables
- Spices
- Grains
- Pulses and lentils
- Oils
- Dairy products
- Eggs
- Common household grocery products, where appropriate

The project will start with approximately 30 starter products and can later grow to approximately 150 products.

## 6. Product Units

Products use four canonical base units:

- `g` — grams
- `ml` — milliliters
- `pc` — pieces
- `pk` — packets

### Display formatting

The application stores normalized quantities and formats them for readability:

- `1,000 g` → `1 kg`
- `1,500 g` → `1.5 kg`
- `1,000 ml` → `1 L`
- `1,500 ml` → `1.5 L`
- `pc` quantities remain whole numbers.
- `pk` quantities remain whole numbers.

Kilograms and liters are display prefixes, not separate base units.

## 7. Recipe Scaling

Each recipe ingredient includes a scaling mode:

| Scaling mode | Behavior | Example |
|---|---|---|
| `linear` | Scales proportionally with the number of people | Rice |
| `fixed` | Remains constant regardless of serving count | Some cooking spices or frying oil |
| `step` | Scales and rounds up to a whole purchasable unit | Eggs or whole coconuts |

The recipe's base serving count is used as the starting point. The application calculates the scaled quantity according to the selected number of people.

### Rounding rules

- `pc` items round up to the next whole unit.
- `pk` items round up to the next whole packet.
- `g` and `ml` quantities may display decimals when useful.
- Display quantities use readable prefixes such as kilograms and liters.

## 8. Pricing Policy

v1 uses one national reference price per product rather than prices for multiple stores or cities.

Prices are estimates because Bangladeshi grocery prices vary by:

- Market
- City
- Shop
- Brand
- Date
- Product quality

The interface will label calculated totals as:

> **Estimated total**

Each product should store:

```text
price_bdt
price_unit
last_updated_at
source_note
```

## 9. CSV Product Import

The web application will include a CSV import button for adding or updating products.

### CSV template

The repository will contain a reusable template, such as:

```csv
name_en,category,base_unit,price_bdt,price_unit,last_updated_at,source_note
Rice,Grains,g,95.00,kg,2026-07-26,Manual reference price
Onion,Vegetables,g,85.00,kg,2026-07-26,Manual reference price
Mustard Oil,Oils,ml,220.00,L,2026-07-26,Manual reference price
Egg,Protein,pc,12.00,pc,2026-07-26,Manual reference price
Turmeric Powder,Spices,pk,45.00,pk,2026-07-26,Manual reference price
```

The exact template will be kept in the repository so it can be given to other agents for generating product lists.

### Import behavior

The importer will:

- Provide a downloadable CSV template.
- Allow a CSV file to be uploaded through the web app.
- Validate required columns.
- Validate supported base units: `g`, `ml`, `pc`, and `pk`.
- Validate numeric prices.
- Validate dates.
- Show row-level validation errors.
- Import valid rows into MySQL.
- Report successful and failed rows.
- Update an existing product by name instead of creating duplicates.

For v1, invalid rows should not be silently imported.

## 10. Recipe Import

Recipes will be seeded using a structured format. JSON is preferred over CSV because recipes contain multiple ingredients and scaling modes.

The initial seed set will contain 10 Bangladeshi recipes. The recipes can later be edited or expanded.

Each recipe ingredient should include:

```text
product
quantity_in_base_unit
scaling_mode
```

## 11. Starter Data

The initial project setup will include:

- A starter product catalog of approximately 30 common Bangladeshi products.
- A starter set of 10 Bangladeshi recipes.
- A product CSV template for future catalog expansion.
- A structured recipe seed file.

The catalog can later be expanded to approximately 150 products by editing the template or asking other agents to generate compatible CSV files.

## 12. Docker Compose Setup

The local environment will contain three main services:

1. Laravel application container
2. FastAPI/Python container
3. MySQL database container

Docker Compose should provide:

- One-command local startup.
- A persistent MySQL volume.
- Environment variables for database credentials and service URLs.
- Laravel-to-FastAPI communication through the internal Docker network.
- A setup process documented in the repository README.

## 13. v1 Scope Exclusions

The following features are intentionally postponed:

- Web scraping
- Live price synchronization
- Multiple stores or locations
- Price history charts
- Bengali-language interface
- Bengali product names
- Typo correction
- Fuzzy search
- User accounts
- Saved shopping lists
- Shareable shopping-list links
- Multi-pack product pricing
- Mobile application
- Machine-learning recipe recommendations

## 14. UI Direction

The interface should be polished, clear, and responsive while remaining simple.

The selected UI direction is:

- Mary UI components
- Livewire interactions
- Tailwind CSS styling
- Consistent spacing and typography
- Clear empty states
- Accessible form labels and error messages
- Responsive layouts for desktop and mobile screens
- Strong visual hierarchy for quantities and estimated totals

### Suggested external skills

These skills were identified for later installation if needed:

```text
anthropics/skills@frontend-design
jezweb/claude-skills@tailwind-theme-builder
laravel/boost@livewire-development
addyosmani/web-quality-skills@accessibility
hoodini/ai-agents-skills@mobile-responsiveness
```

Suggested installation commands:

```bash
npx skills add anthropics/skills@frontend-design -g -y
npx skills add jezweb/claude-skills@tailwind-theme-builder -g -y
npx skills add laravel/boost@livewire-development -g -y
npx skills add addyosmani/web-quality-skills@accessibility -g -y
npx skills add hoodini/ai-agents-skills@mobile-responsiveness -g -y
```

## 15. Definition of Done for v1

The first usable version is complete when a local user can:

1. Start the application with Docker Compose.
2. View the product catalog.
3. Import products using the CSV upload button.
4. Receive clear validation errors for invalid CSV rows.
5. Select one of the 10 seeded recipes.
6. Enter a serving count.
7. See correctly scaled ingredients.
8. See readable quantities using grams, kilograms, milliliters, and liters.
9. See an estimated price for each priced ingredient.
10. See an estimated recipe total.
11. Create a quick grocery list one item at a time.
12. See an estimated total for the quick grocery list.
13. Use the main flows without logging in or saving an account.

## 16. Future Direction

Possible v2 features include:

- Automated price scraping from Bangladeshi grocery websites.
- Product price history.
- Multiple shop and city prices.
- Bengali names and interface support.
- User accounts and saved lists.
- Mixed recipe and manual shopping lists.
- Shareable lists.
- Product aliases and typo-tolerant search.
- More recipes and a larger catalog.
- Mobile-friendly progressive web app features.

---

**Current status:** Shared v1 understanding established. Implementation should begin only after the project owner confirms this scope.
