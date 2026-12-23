# ExportDepo Conventions

Comprehensive coding conventions for the ExportDepo e-commerce storefront.

**Stack:** Laravel 12 + PHP 8.4 + Lunar PHP 1.5 + Livewire 3 + Filament 4 + Blade + Alpine.js + Tailwind CSS 4 + SQLite (dev) / MySQL (prod)

---

## 1. PHP / Laravel Conventions

| Area | Convention | Example |
|------|------------|---------|
| **Namespaces** | `App\` for app code, `Tests\` for tests | `App\Livewire\Storefront\ProductPage` |
| **Constructor Promotion** | PHP 8.4 style with typed promoted properties | `public function __construct(public OrderConfirmationService $service) {}` |
| **Return Types** | Explicit return types on all methods | `public function send(Order $order): void` |
| **Casts** | Use `casts()` method (not `$casts` property) | `protected function casts(): array { return [...]; }` |
| **Attributes** | PHP 8 attributes for routes, layouts, validation | `#[Layout('layouts.storefront')]` |
| **Traits** | Document trait usage with `/** @use Trait<Factory> */` | `@use HasFactory<UserFactory>` |
| **Type Hints** | Array shapes in PHPDoc for complex arrays | `/** @var array<int, array{url: ?string}> */` |
| **Control Structures** | Always use curly braces, even for single-line bodies | `if ($x) { return; }` |
| **Enums** | TitleCase for Enum keys | `FavoritePerson`, `BestLake`, `Monthly` |
| **Comments** | PHPDoc blocks over inline comments | `/** Explanation */` |

---

## 2. Livewire 3 Conventions

| Area | Convention | Example |
|------|------------|---------|
| **Component Location** | `App\Livewire\Storefront\{Page\|Concerns}` | `ProductPage`, `InteractsWithWishlist` |
| **Layout** | `#[Layout('layouts.storefront')]` attribute | |
| **Properties** | Public typed properties with PHPDoc arrays | `public array $images = [];` |
| **Validation** | `$this->validate([...])` inline with Turkish messages | `['required', 'integer', 'min:1']` + custom error messages |
| **Events** | `$this->dispatch('event-name')->to(Component::class)` | |
| **Reactivity** | `updatedPropertyName()` hook methods | `public function updatedQuantity(): void` |
| **Nullable Integers** | Use `?int` for quantity fields (Alpine sends `null` on empty) | `public ?int $quantity = 1;` |
| **WCAG 3.3.1** | Turkish validation messages for all user-facing errors | `'Lütfen geçerli bir adet girin.'` |

---

## 3. Blade / Tailwind CSS 4 Conventions

| Area | Convention | Example |
|------|------------|---------|
| **Components** | `resources/views/components/*.blade.php` with `@props` | `button.blade.php`, `input.blade.php` |
| **Slots** | Use `{{ $slot }}` for content | `<x-button>Sepete Ekle</x-button>` |
| **Attributes** | `$attributes->merge(['class' => ...])` for pass-through | Supports `wire:*`, `x-*`, `class` |
| **Variants** | `variant` + `size` props with array maps | `primary`, `outline`, `ghost` + `sm`, `md`, `lg` |
| **Dark Mode** | `dark:` prefix for all color utilities | `dark:bg-indigo-500` |
| **Design Tokens** | From `DESIGN_SYSTEM.md` — **single source of truth** | Indigo brand, Slate neutrals, Emerald/Rose/Amber semantic |
| **Typography** | Inter font, specific scale classes | `text-3xl font-extrabold tracking-tight` |
| **Spacing** | Base 4px unit, common patterns documented | `py-10 sm:py-12 lg:py-14`, `gap-4`, `p-6` |
| **Mobil alt dock boşluğu** | Yalnızca `layouts/storefront.blade.php` `<main>` üzerinden `--mobile-dock-offset` / `env(safe-area-inset-bottom)` ile tek merkezden yönetilir; ürün, sepet, ödeme vb. sayfa ve bileşen dosyalarına manuel `pb-20` veya benzeri sabit alt boşluk eklenmez | `pb-[var(--mobile-dock-offset)] md:pb-0` |
| **No tailwind.config.js** | Config via `vite.config.js` + `@tailwindcss/vite` | |

---

## 4. Filament 4 / Lunar Admin Conventions

| Area | Convention | Example |
|------|------------|---------|
| **Resources** | Extend `LunarProductResource` etc. | `class ProductResource extends LunarProductResource` |
| **Override Pages** | Replace via `getDefaultPages()` + `getDefaultSubNavigation()` | Custom `ManageProductMedia` |
| **Table Columns** | Static methods returning `TextColumn` | `getTagsTableColumn(): TextColumn` |
| **Filters** | `SelectFilter::make()` with relationships | `->relationship('tags', 'value')` |
| **Morph Map** | **Always** use `->getMorphClass()` for polymorphic queries | Never hardcode FQCN |

---

## 5. Testing Conventions (PHPUnit 11)

| Area | Convention | Example |
|------|------------|---------|
| **Framework** | PHPUnit 11 feature tests | `extends TestCase` |
| **Database** | In-memory SQLite + `RefreshDatabase` trait | |
| **Factories** | `User::factory()->create([...])` with states | |
| **Livewire Testing** | `Livewire::test(Component::class)->set()->call()->assert...` | |
| **Naming** | `test_{snake_case_description}` | `test_login_with_valid_credentials_redirects_to_account` |
| **Run** | `php artisan test` (45 tests, 164 assertions) | |
| **CI** | GitHub Actions on every push (PHP 8.4) | |

---

## 6. Routes / URLs

| Area | Convention | Example |
|------|------------|---------|
| **Route Names** | Turkish slugs + English names | `/urun/{slug}` → `product.show` |
| **Groups** | `guest` / `auth` middleware groups | |
| **Redirects** | `Route::permanentRedirect('/old', '/new')` | `/login` → `/giris` |
| **Named Routes** | Prefer `route()` helper for link generation | `route('product.show', $slug)` |

---

## 7. Key Project-Specific Patterns

1. **Lunar Morph Map** — Always use `->getMorphClass()` for polymorphic queries (never FQCN)
2. **Slug Uniqueness** — Per-language, helper appends `-2`, `-3` on collision
3. **Seeder Idempotency** — `firstOrCreate` with unique slug generation
4. **Cart** — Guest: session; Auth: database (Lunar handles automatically)
5. **Payment Flow** — `PAYMENTS_TYPE` env var (`cash-in-hand` default, `stripe` optional)
6. **Tailwind v4** — No `tailwind.config.js`; config via `vite.config.js` + `@tailwindcss/vite`
7. **Language** — Only `en` + `tr` (TR is default)
8. **Prices** — Integers in smallest currency unit (19.99 TRY = 1999)
9. **Orders** — One order per cart by default; `createOrder(allowMultipleOrders: true)` for split

---

## 8. File Structure Quick Reference

```
app/
├── Http/Controllers/       # SitemapController, StripeWebhookController
├── Livewire/Storefront/    # All storefront pages + Concerns traits
├── Filament/Resources/     # Admin panel resources (extend Lunar)
├── Models/                 # User, ProductReview, WishlistItem, etc.
├── Services/               # OrderConfirmationService, Delete* services
├── Support/                # Pricing, Wishlist, Search, Ratings helpers
└── PaymentTypes/           # StripePayment

resources/views/
├── components/             # Blade components (button, input, card...)
├── layouts/storefront.blade.php
├── livewire/storefront/    # Component templates
└── emails/

routes/
├── web.php                 # Storefront routes
└── console.php             # Scheduled commands

tests/
├── Feature/                # PHPUnit feature tests
└── TestCase.php            # Base test case
```

---

## 9. Environment Variables

| Variable | Default | Required |
|----------|---------|----------|
| `PAYMENTS_TYPE` | `cash-in-hand` | No |
| `STRIPE_SECRET` | - | If Stripe |
| `STRIPE_WEBHOOK_SECRET` | - | If Stripe |
| `EXPORTDEPO_ADMIN_PASSWORD` | - | For seeding |

---

## 10. Common Commands

```bash
# Development
composer install && npm ci
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan db:seed --class=DemoDataSeeder
npm run dev          # or: npm run build
php artisan serve    # http://127.0.0.1:8000

# Testing
php artisan test

# Queue (if not using scheduler)
php artisan queue:work --stop-when-empty
```

---

*Generated from codebase analysis on 2026-12-02*
