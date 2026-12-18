# PromoHub database layer (from ERD v1)

Copy the folders into the root of the Laravel project. The paths match.

| Folder | What's inside |
|---|---|
| `database/migrations/` | 11 migrations: users (adds columns), vendors, categories, promotions, cart_items, orders, order_items, invoices, deliveries, banners, settings |
| `app/Enums/` | PHP enums for every status/role list |
| `app/Models/` | 11 models with relationships, casts and scopes. **User.php replaces Breeze's file** |
| `database/seeders/DatabaseSeeder.php` | Replaces the default seeder: demo accounts, categories, settings, promotions |

## Run
```powershell
git checkout develop
git pull
git checkout -b feature/database-schema
# copy the files in, then:
php artisan migrate:fresh --seed
```

## Demo accounts (password for all: `password`)
| Role | Email |
|---|---|
| Admin | admin@promohub.test |
| Client | client@promohub.test |
| Delivery Manager | delivery@promohub.test |
| Vendor (approved) | vendor@promohub.test |
| Vendor 2 (approved) | vendor2@promohub.test |
| Vendor (pending) | pending@promohub.test |

## Useful bits
- `Promotion::visible()->get()` returns only promotions that should appear in the catalogue (ERD rule 2).
- `Promotion::featured()` for the featured section.
- `$invoice->vendorBreakdown()` gives the per-vendor breakdown (INV-01).
- `$category->name` returns the name in the current language.
- `Setting::getValue('delivery_fee', 0)` / `Setting::setValue('delivery_fee', '3.00')`.
- `$user->isAdmin()`, `$user->hasRole('vendor', 'admin')`.
- `sale_price` is computed by the database. Never put it in a form or in `create()`.

## Not included on purpose
- `notifications` table: in-app notifications are cut from the plan. Run `php artisan make:notifications-table` later if you add them.
- Factories: add them when Rana starts writing tests.
