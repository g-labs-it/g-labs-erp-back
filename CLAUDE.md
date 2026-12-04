# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
composer setup          # first-time: install, .env, key:generate, migrate, front assets
composer dev             # php artisan dev (serve + queue + logs + vite)
composer test            # config:clear + php artisan test
php artisan test --filter=TestName     # run a single test
php artisan test tests/Feature/Path/To/FooTest.php
php artisan migrate --seed
php artisan make:crud EntityName       # see "Adding a new resource" below
./vendor/bin/pint        # code style (Pint, default preset — no pint.json); see note below
```

Pint's default preset fails on almost every existing file, because its phpdoc rules (`phpdoc_trim`, `no_superfluous_phpdoc_tags`, …) conflict with the mandatory docblock shape described below. **Don't run `pint` to fix files** — it would strip the required docblocks. Follow the conventions in this file by hand.

Local DB runs via Laravel Sail (`compose.yaml`): MySQL 8.4, API on port `8032` (`APP_PORT`), DB forwarded on `3417` (`FORWARD_DB_PORT`), Vite HMR forwarded on `5195`. `.env` points `DB_CONNECTION=mysql` at the `mysql` sail service (`DB_HOST=mysql`, db `g_labs_erp`). `.env.example` still defaults to `sqlite`; don't assume that's what's actually configured — check `.env`.

Seeded login (from `RolePermissionSeeder`): `manager@glabs.lk` / `123123` — despite the email, this is platform staff (no `tenant_id`) with the `Admin` role, which holds every permission. A Postman collection lives at `laravel-starter-guide.postman_collection.json`.

## Docker

This backend (and its database) runs inside Docker containers via Laravel Sail. Do not assume a bare-metal PHP/MySQL setup.

- Start the stack: `./vendor/bin/sail up -d` — `.env` has no `APP_PORT`, and the `sail` script then defaults it to `80`; use `APP_PORT=8032 ./vendor/bin/sail up -d` (or add `APP_PORT=8032` to `.env`) so the API stays on the port the frontend expects
- Stop the stack: `./vendor/bin/sail down`
- Run artisan commands inside the container: `./vendor/bin/sail artisan <command>` (e.g. `./vendor/bin/sail artisan make:crud Product`)
- Run composer inside the container: `./vendor/bin/sail composer <command>`
- Run tests inside the container: `./vendor/bin/sail test` or `./vendor/bin/sail artisan test`
- Tail logs: `./vendor/bin/sail artisan pail`
- When suggesting any `php artisan ...` / `composer ...` command, prefer the `sail` equivalent unless the user confirms they're running outside Docker.
- The Docker context is Docker Desktop (`desktop-linux`). Its file sharing can keep serving a **stale copy** of a file that was replaced by an atomic write, which is how editors and Claude Code's Edit tool save. The container then runs old code even though the host file is correct. After editing files, and before running tests, refresh the mount with `./vendor/bin/sail exec laravel.test sh -c 'ls -laR app config routes stubs tests database > /dev/null'`.

## Architecture: Controller → Service → Repository → Model

Every resource follows the same four-layer pattern, namespaced by entity under `app/Http/Controllers/V1/<Entity>`, `app/Services/<Entity>`, `app/Repositories/<Entity>`:

- **Controller** — thin HTTP layer. Wraps every action in `try/catch`, delegates to the Service, and returns via `successResponse()` / `errorResponse()` (from `ApiResponseTrait`, used by the base `Controller`). Route-level authorization is declared via `HasMiddleware::middleware()` returning `permission:<name>` middleware per action (Spatie permissions, e.g. `'permission:edit user'`), not in-method checks.
- **Service** — business logic: sets `created_by`/`updated_by` from `Auth::id()`, owns DB transactions (`DB::beginTransaction()` / `DB::commit()`, with `ApiExceptionHelper::rollback()` in the catch; call `beginTransaction()` as the first line of the `try`, because the catch's rollback otherwise undoes a caller's outer transaction when a check fails early), syncs roles/permissions (`syncRoles`, `syncPermissions`), dispatches jobs (e.g. `SendPasswordResetEmailJob`), and orchestrates the Repository. Also wraps calls in `try/catch` and logs through `ApiExceptionHelper::throw()` (`app/Helpers/ApiExceptionHelper.php`) before rethrowing, so the controller's catch block produces the final response.
- **Repository** — all Eloquent query building (search/filter `switch` statements, eager loading, pagination) lives here, not in the Service or Controller. `index()` returns a plain `Collection` when `$perPage` is `null` and a paginator otherwise.
- **Model** — plain Eloquent models under `app/Models`. Fillable fields are declared via the `#[Fillable([...])]` PHP attribute (and hidden ones via `#[Hidden([...])]`), not the `$fillable` property (see `app/Models/User.php`). Business models use `SoftDeletes`; auditable ones also use Spatie's `LogsActivity` with a `getActivitylogOptions()` override (`logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('<module>')`).

Form validation lives in `app/Http/Requests/<Entity>/Store<Entity>Request.php` and `Update<Entity>Request.php`, extending `App\Http\Requests\BaseRequest` (which logs failures and returns a 422 `{status: "failed", message, errors, timestamp}` envelope). Per-entity constants (statuses, enums) live in `app/Constants/<Entity>Constant.php`. Multi-value service results use DTOs in `app/DTOs/<Entity>/` (e.g. `LoginResultDto`). Cross-cutting response shape helpers live in `app/Traits/ApiResponseTrait.php` (`{status, message, data, timestamp}`; errors add `errors`). `errorResponse()` turns a `ModelNotFoundException` into a 404 with `MessageConstant::NOT_FOUND_RESPONSE_MESSAGE`. It includes the exception text in `errors` only for 4xx responses (intentional, user-facing messages such as `new Exception('Invalid credentials.', 401)`) or when `APP_DEBUG` is on, so 5xx internals never reach production clients. A `ValidationException` thrown in a service (business rules such as "not enough stock", via `ValidationException::withMessages(['field' => '...'])`) is answered like a form-request failure: 422 with `errors` keyed by field.

`RequestLogger` middleware is appended globally (`bootstrap/app.php`), and exceptions render as JSON for `api/*`. **Never log raw request input or headers.** Log `$request->except(LogConstant::SENSITIVE_FIELDS)` (and strip `LogConstant::SENSITIVE_HEADERS` from headers). `RequestLogger`, `BaseRequest` and the `make:crud` controller stub already do this; add any new secret field names (API keys, webhook secrets) to `app/Constants/LogConstant.php`.

## Adding a new resource

Always scaffold new resources with the custom command — never hand-write a CRUD stack from scratch:

```bash
./vendor/bin/sail artisan make:crud EntityName
```

(see `app/Console/Commands/MakeCrudCommand.php`, stubs in `stubs/crud/*.stub`)

This generates, per entity, following the naming convention `<Entity>Controller`, `<Entity>Service`, `<Entity>Repository`, `<Entity>` (model), `Store<Entity>Request`, `Update<Entity>Request` (see `app/Http/Controllers/V1/User/`, `app/Services/User/`, `app/Repositories/User/` for a complete, already-built reference implementation of this pattern):

- Model (with `#[Fillable(['is_active', 'created_by', 'updated_by'])]`, `SoftDeletes`, and an `is_active` int cast — extend as needed)
- Constant (`ACTIVE = 1`, `INACTIVE = 0`)
- Controller (already wired with `HasMiddleware` and `permission:view|create|edit|delete <entity words>` per action)
- Service
- Repository
- Store/Update Form Requests
- A timestamped migration stub in `database/migrations/`
- A route group appended to `routes/api.php` under `Route::prefix('<entity-kebab-plural>')->middleware('auth:sanctum')`

After running it:
1. Add migration columns.
2. Fill in Repository store/update field assignments (the generated stub only wires `is_active`, `created_by`, `updated_by`).
3. Add Form Request validation rules.
4. Add the four `view/create/edit/delete <entity words>` permission strings to the `$permissions` array in `database/seeders/RolePermissionSeeder.php` — permissions are not created automatically, and requests will 403 until they exist.
5. **Delete any generated file that isn't actually needed for this entity** (e.g. if it doesn't need its own Constant file because it reuses shared status constants) — don't leave unused scaffold files in the codebase.
6. There's also `php artisan remove:crud EntityName [--force]` to reverse a scaffold.

Generated controller/service/repository methods come pre-wrapped in the standard try/catch + logging pattern — keep that structure rather than simplifying it away.

## Code style — named-argument calls always break one-per-line

There's no `pint.json` / `.php-cs-fixer` config in this repo (Pint runs with its PSR-12 default), but the codebase consistently keeps lines under ~120 characters and — more importantly — **any call using named arguments is always broken one argument per line**, even when it would comfortably fit on one line. Apply this to `successResponse()`, `errorResponse()`, `ApiExceptionHelper::throw()`/`::rollback()`, DTO constructors, and any other named-argument call you write:

```php
return $this->successResponse(
    data: $roles,
    message: 'Roles retrieved successfully.'
);
```

```php
ApiExceptionHelper::throw(
    exception: $exception,
    message: 'An error occurred while fetching roles-(controller): '
);
```

Eloquent `with([...])` eager-load lists in Repositories are also always broken one relation per line, closing paren-and-chain on its own line:

```php
$query = Product::with([
    'createdBy:id,name', 'updatedBy:id,name',
])->orderBy('id', 'DESC');
```

## Naming convention

Always use `<Entity>Controller`, `<Entity>Service`, `<Entity>Repository`, and `<Entity>` (bare, singular) for the model — no suffixes/prefixes beyond that. Example for the existing `User` entity:

- `UserController`
- `UserService`
- `UserRepository`
- `User` (model)
- `StoreUserRequest` / `UpdateUserRequest`
- `UserConstant`

## Method parameter naming

Service and Repository `store`/`update` methods take a single `array $<entity>Data` parameter — not `$data`, not `$attributes`, not the request object itself:

```php
public function store(array $roleData): Role
```

```php
public function update(int $roleId, array $roleData): Role
```

`index()` methods take `array|null $search = null, int|null $perPage = null`; `show`/`update`/`destroy` take `int $<entity>Id` (or the hydrated model in the Repository's `update`/`destroy`, e.g. `update(Role $role, array $roleData)`). Controllers build `$search` with `$request->only([...])` and read `per_page` from the request.

Constructor injection uses an explicit typed property plus assignment (not constructor promotion):

```php
protected RoleService $roleService;

/**
 * @param RoleService $roleService
 */
public function __construct(RoleService $roleService)
{
    $this->roleService = $roleService;
}
```

## Docblock pattern — every public method, every layer

Every public method (Controller, Service, Repository, Request) uses this exact docblock shape — blank line after the opening `/**`, one `Summary:` line, blank line, then `@param`/`@return`/`@throws`:

```php
/**
 *
 * Summary: Validation rules for creating a role
 *
 * @return array<string, ValidationRule|array|string>
 */
public function rules(): array
{
    return [
        // ...
    ];
}
```

Use statements in a Store/Update Request follow this order: entity Constant → `BaseRequest` → framework validation contracts → `Rule`:

```php
use App\Constants\ProductConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
```

## Error message pattern

`ApiExceptionHelper::throw()` / `::rollback()` messages follow: `'An error occurred while <verb>ing a <entity>-(<layer>): '`, where `<layer>` is literally `repository`, `service`, or `controller` depending on which layer's catch block is logging it:

```php
// Repository layer
message: 'An error occurred while creating a role-(repository): '

// Service layer
message: 'An error occurred while creating a role-(service): '

// Controller layer
message: 'An error occurred while creating a role-(controller): '
```

Keep the trailing `: ` and the layer suffix in parentheses exactly as shown — this is how logs are grep-able by layer. Plural-entity actions (`index`) use `<entities>` instead of `a <entity>` (e.g. `'An error occurred while fetching roles-(controller): '`); `update`/`destroy` use `the <entity>`. The user-facing `errorResponse()` message stays generic (`'Something went wrong.'`).

## Auth & permissions

Laravel Sanctum issues a plain-text personal access token on login (`AuthService::login`). Earlier tokens are **kept**, so one user can be signed in on several devices. Tokens expire after `SANCTUM_TOKEN_EXPIRATION` minutes (default 10080 = 7 days, `config/sanctum.php`), and the scheduler prunes expired ones daily (`routes/console.php`). Logout deletes only the current token. Role names and flattened permission names are attached to the user object before it's returned (`$user->setAttribute('role', $user->getRoleNames())`, `$user->setAttribute('all_permissions', $user->getAllPermissions()->pluck('name'))`) — the frontend reads these two fields directly off the response payload. Successful logins are recorded via `activity('auth')->causedBy($user)->log(...)`. Forgot/reset password uses Laravel's `Password` broker with the email sent from a queued job (`QUEUE_CONNECTION=database`, so a queue worker must be running). To stop the endpoints from revealing which emails have accounts, forgot-password returns the same success message for unknown emails, and reset-password answers an unknown email with the same 422 as a bad token. Neither request validates `exists:users`.

Authorization uses `spatie/laravel-permission`. `AppServiceProvider::boot()` registers a global `Gate::before` that grants the `Super-Admin` role (`App\Constants\UserConstant::SUPER_ADMIN`) every ability unconditionally, bypassing permission middleware entirely. Platform roles: `Super-Admin`, `Admin`; tenant roles: `Owner`, `Manager`, `Staff` (`UserConstant::PLATFORM_ROLES` / `TENANT_ROLES`). Roles and permissions are global (Spatie `teams` is off), so tenant roles must never be seeded with platform-only permissions (tenants, role/permission management). The user's primary role name is also denormalized onto `users.role` (used for filtering in `UserRepository`). Permission strings follow an `"<action> <entity words>"` convention (e.g. `view user`, `delete role`, `view activity log`, `view dashboard`) and are enforced via controller `HasMiddleware::middleware()` — never with in-method `Gate`/`can()` checks. The sibling frontend project (`g-labs-erp-front`) must gate the corresponding page/action with a matching `usePermission`/`PermissionRoute` check whenever a new permission string is introduced here.

## Multi-tenancy (SaaS)

Every business record belongs to a tenant (`tenants` table, `Tenant` model, code `TNT-xxxxx`). There is no global scope or trait — scoping is explicit, following `auto-care-pro-back`:

- `users.tenant_id` — the user's home tenant; `null` means **platform staff** (`User::isPlatformStaff()`).
- `users.active_tenant_id` — the tenant a platform-staff user has switched to via `PUT /auth/switch-tenant` (cleared on logout). Tenant staff get a 403 from that endpoint.
- `User::effectiveTenantId()` returns `tenant_id ?? active_tenant_id` — use it in Services to resolve the tenant; never trust a `tenant_id` sent by a tenant-staff client.
- Tenant-owned tables carry a `tenant_id` FK (`cascadeOnDelete`), and codes are unique per tenant (`unique(['tenant_id', 'code'])`).
- Services force `$search['tenant_id']` in `index()` and verify ownership after `show()` (throw `ModelNotFoundException` on mismatch) — see `UserService::findForActor()` / `resolveTenantId()`.
- Creating a tenant (`TenantService::store`) also creates its `Owner` user in the same transaction. Logins for users of a tenant whose `status` isn't `ACTIVE` are rejected in `AuthRepository::attemptLogin()`.
- `UserConstant::assignableRoles()` restricts which roles can be assigned: tenant users only get tenant roles, platform users only platform roles, and only a `Super-Admin` may grant `Super-Admin`.

### Tenant context, settings and integrations

- **Resolve the tenant with `TenantContextHelper::requireTenantId()`** (`app/Helpers/TenantContextHelper.php`) in every Service of a tenant-owned module. It returns `effectiveTenantId()` or throws a 422 "Switch to a tenant before managing tenant data." for platform staff who haven't switched. Repositories take the `$tenantId` and filter by it, so another tenant's ID gives a 404.
- **`tenant_settings`** holds one row per tenant (currency, timezone, and the optional invoice bank details, terms and accent colour). It is created with defaults on first read. The routes are `GET`/`PUT /tenant-settings` with no ID in the URL.
- **`tenant_integrations`** stores per-tenant third-party credentials (courier, SMS, WhatsApp and SMTP email providers, listed in `TenantIntegrationConstant`). `credentials` is cast `encrypted:array` and `#[Hidden]`, and the API returns only `configured_credentials` (the names of the saved fields). An empty credential on update keeps the saved value. The activity log records only `provider`, `settings` and `is_active`, and `credentials` is in `LogConstant::SENSITIVE_FIELDS`. Add a new provider's fields to `CREDENTIAL_FIELDS` (secrets) and `SETTING_FIELDS` (non-secret). The requests build their rules from these lists and reject unknown keys. Settings that need more than an optional string (e.g. the SMTP port and from address) get rules in `TenantIntegrationConstant::settingRules()`. Never read integration credentials from `env()`; they belong to the tenant.

### Phone numbers

Store phone numbers in the local 10-digit format (`0771234567`). Form requests normalize input in `prepareForValidation()` with `PhoneNumberHelper::normalize()` (`app/Helpers/PhoneNumberHelper.php`). It accepts `077 123 4567`, `771234567` and `+94771234567`, so validation and duplicate checks always see the normalized value. Phone search normalizes the search term the same way. Convert with `PhoneNumberHelper::toInternational()` (`94771234567`) only when calling SMS or WhatsApp. Customer phones are unique among a tenant's non-deleted customers. That rule lives in a `Rule::unique(...)->whereNull('deleted_at')` validation, not a DB unique index, so a deleted customer's number can be reused.

### Catalogue and stock

- **Products → options → variants.** A product (`PRD-xxxxx`) is `is_purchasable`, `is_manufacturable` or both (at least one, `StoreProductRequest::after()`; they replaced the old single `type`, migrated 1 → purchasable, 2 → manufacturable). It defines its own options (`product_options`, max 3, e.g. Colour) and values (`product_option_values`). Each variant (`product_variants`) is one combination, linked through `product_variant_option_value`. A product without options has exactly one variant. Variants are what get priced, stocked and sold.
- **One save for the whole product.** `POST /products` and `PUT /products/{id}` take the product fields, `product_options[]` and `product_variants[]` in one multipart request (responses still use the `options` / `variants` relations) (the frontend sends updates as `POST` with `_method=PUT` because of the images). `ProductService::update()` rebuilds the options and syncs variants: those listed with an `id` are updated, new ones are created (with optional `opening_stock`), and missing ones are soft-deleted. A variant that still holds stock can't be removed. The cross-row rules (one value per option, no duplicate combination, unique SKU per tenant, compare-at above selling) live in `StoreProductRequest::after()`; `UpdateProductRequest` extends it.
- **Prices per variant:** `selling_price` (required), optional `wholesale_price` and `compare_at_price` ("was" price). Manufacturing (recipes, production runs) is a later phase. `GET /products` and `GET /product-variants` filter on `is_purchasable` / `is_manufacturable`; only purchasable products can go on a new purchase line.
- **SKUs** default to `<product code>-NN` and are never reused, deleted variants included. Images are stored per variant under `product/variant/<tenantId>` on the `public` disk; the API appends `image_url`.
- **All stock changes go through `StockMovementService::store()`.** It locks the variant row (`ProductVariantRepository::showForUpdate()`), refuses to go below zero, and writes a `stock_movements` row (signed `quantity`, `balance_after`, `type` from `StockMovementConstant`, optional morph `reference`). Users may only record `TYPE_STOCK_IN` and `TYPE_ADJUSTMENT` by hand (`POST /stock-movements`); orders and purchases will call the service with their own types. Movements are never edited or deleted.
- **Batches** (`product_batches`, `B-xxxxx` per tenant, `ProductBatchConstant`): every unit of product stock sits in a batch with its own `unit_cost`, so each sale costs exactly what that stock cost; `stock_movements.product_batch_id` says which batch each movement moved, and a variant's `stock_quantity` is the sum of its unmerged batches' `quantity_left`. A batch has an `origin` (opening, stock in, adjustment, sale return, purchase, production, merged), an optional source (`production_order_id`: one batch per production order, all its receipts; `purchase_item_id`: one per purchase line), `quantity` (what its source put in), `quantity_left`, `received_at` and `merged_into_id`. `StockMovementService::store()` picks the batches:
  - **In:** a hand-picked `product_batch_id` (adjustments) at its cost; a sale return goes back into the batches its order took, latest taken first, at the cost they left at (stock sold before batches existed goes into a new sale return batch at what it sold at); a production receipt or purchase line goes into its source's batch; anything else starts a new batch at its `unit_cost`, or the average.
  - **Out:** a hand-picked batch (422 on `product_batch_id` if it holds too little); a production or purchase return takes from its source's batch (422 on `quantity` if that batch was sold or used); everything else is oldest first (`received_at`, then id), except that a sale takes the batches of its order's production orders first. A movement split over batches writes one row per batch.
  - **Job cost:** a production batch costs the average of everything its production order put in. A later receipt at another cost (or a deleted one) re-costs the batch and the sales, sale returns and adjustments already moved out of it (`ProductBatchConstant::BATCH_COSTED_TYPES`, `ProductBatchRepository::recostMovements()`), so their orders' profit stays exact; this rewrites `unit_cost` on those movements, the one exception to movements never changing. When a production order is received while its linked customer order already holds stock (confirmed from stock first), `StockMovementService::moveOrderToProductionBatch()` hands the order the units just made: sale returns into the batches it took, sales from the production batch.
  - **Merge** (`POST /product-batches/merge`, `product_batch_ids` 2 to `MAX_MERGE` 20, optional `remarks`, `create stock movement`): open batches of one variant become a new batch at their weighted cost, with the oldest `received_at`; each old batch is emptied (`TYPE_BATCH_MERGE` movements, referencing the new batch) and keeps `merged_into_id`. Refused for a batch of a production order still in progress, an empty or merged batch, or costed and uncosted batches together. Returns to a merged batch follow `merged_into_id` and blend in at the cost they left at. A merged batch can't be picked by hand.
  - `GET /product-batches` (`product_variant_id`, `status` open/empty/merged, `search` code; oldest first) and `GET /product-batches/{id}` (with merged batches), both `view stock movement`; batches append `origin_label`, `status`, `status_label`. `POST /stock-movements` takes an optional `product_batch_id` on adjustments. The migration made each variant's stock on hand one opening batch at its average cost; earlier movements have no batch.
- **Average cost.** Variants and raw materials keep `average_cost`, the weighted average unit cost of the stock on hand, and every movement stores the `unit_cost` it moved at. A variant's average is worked out from its batches that hold costed stock (kept when none do). Raw materials have no batches: `RawMaterialMovementService` takes an optional `unit_cost` and works out the new average with `AverageCostHelper::after()`: a movement in with a cost (opening stock via `opening_cost`, a Stock In's optional `unit_cost`, a purchase) blends it in; a movement out with a cost (purchase return) takes it back out, so cancelling a received purchase restores the previous average; a movement without a cost (sales, sale returns, adjustments; an adjustment's `unit_cost` is excluded) moves at the current average and leaves it unchanged. With nothing left in stock the last average is kept, and stock with no average yet (held before costing) takes the cost of the first costed stock in instead of being diluted by a 0. Receiving a purchase saves each line's `landed_cost` on `purchase_items` (`PurchaseService::landedCosts()`: the line total plus its share of `total - subtotal`, i.e. the delivery fee less the discount, shared by line total, or by quantity when every line is free, divided by the quantity) and moves stock at it; a purchase received before costing existed has no `landed_cost` and returns at the average. The frontend only shows costs to users with `view purchase`, but the API returns them to anyone who can see the item.

### Orders

- **An order** (`ORD-xxxxx`) belongs to a customer but copies the delivery details (`recipient_*`, `delivery_address`, `city`), so later customer edits don't change past orders. `order_items` snapshot the product name, variant name and SKU, and store `price_type` (`OrderConstant::PRICE_TYPE_RETAIL` / `WHOLESALE`), `unit_price` (editable, defaulted from the variant by the UI), `quantity` and `line_total`. One line per variant (`distinct`).
- **Discounts** can be given per line and on the order, each as an amount or a percentage (`OrderConstant::DISCOUNT_TYPE_AMOUNT` / `DISCOUNT_TYPE_PERCENTAGE`). The client sends `discount_type` + `discount_value`; the server stores both plus `discount`, the amount it comes to (`OrderService::discountAmount()`). A line discount is taken from `unit_price × quantity` plus the line's customizations (`line_total` is after it); the order discount is taken from `subtotal`, the sum of line totals. A percentage can't pass 100 and an amount can't pass its base (errors on `order_items.<i>.discount_value` / `discount_value`).
- **Money is worked out in `OrderService::calculateTotals()`**, never taken from the client: `total = subtotal - discount + delivery_fee`. `paid_amount` is always the sum of the order's payments (`order_payments`), for COD and prepaid orders alike (a prepaid order is not paid until payments cover it); `cod_amount` is `total - paid_amount` on a COD order (what the courier collects) and 0 otherwise; `payment_status` comes from `OrderConstant::paymentStatusFor()`.
- **Statuses and moves** live in `OrderConstant` (`STATUSES`, `TRANSITIONS`): pending → confirmed / cancelled, confirmed → in production / ready to dispatch / cancelled, in production → ready to dispatch / cancelled, ready to dispatch → dispatched / cancelled, dispatched → delivered / returned, delivered → returned. Status values are numbered in flow order (1 pending … 6 delivered, 7 cancelled, 8 returned). In production only tracks progress; using up materials belongs to the later manufacturing module. Status changes go through `PUT /orders/{orderId}/status` (`update order status` permission) and each one writes an `order_status_histories` row.
- **Sold date:** `sold_at` is the day (Sri Lanka date) an order's items left stock: set when it is created in, or moves into, a `STOCK_HOLDING_STATUSES` status, cleared when it is cancelled out of one, kept when returned. The profit reports count a sale on this day. The migration filled it from each order's first sale movement.
- **Stock:** an order in a `STOCK_HOLDING_STATUSES` status (confirmed, in production, ready to dispatch, dispatched, delivered) has its items out of stock. Moving into that set records `TYPE_SALE` movements, moving out (cancel, return) records `TYPE_SALE_RETURN`, all with the order as the movement `reference`. Editing a confirmed order moves only the per-variant difference. Variants are locked in ID order. Stock errors come back as `order_items.<i>.quantity`. Non-manual movements may reach a soft-deleted variant (`showForUpdate(..., withTrashed: true)`), so a return still restores stock.
- Only pending, confirmed and in-production orders can be edited (`EDITABLE_STATUSES`; in production so a customer can still change quantities, with the stock difference moved like a confirmed order's); only pending and cancelled orders, which hold no stock, can be deleted. A variant that is new to an order must be active and belong to an active product. Items already on the order keep their snapshot even if the variant is deactivated later.
- **A new customer can come with the order:** send `customer` (name, phone, phone_other, email, address, city, remarks) instead of `customer_id`; `customer_id` is then ignored (`exclude_with:customer`). `OrderService::resolveCustomer()` creates it through `CustomerService::store()` inside the order's transaction, so a failed order leaves no customer behind. It needs the `create customer` permission (`StoreOrderRequest::authorize()`), and its errors come back as `customer.<field>`.
- **Delivery:** `delivery_method` is `OrderConstant::DELIVERY_METHOD_FARDAR` (courier; needs `delivery_address`) or `DELIVERY_METHOD_PICKUP` (the customer collects it; no address, no `package_weight`). Use `OrderConstant::transitionsFor($status, $deliveryMethod)`, not `TRANSITIONS` directly: a pickup order goes ready to dispatch → delivered (collected) instead of dispatched. `GET /orders/delivery-options` (`create order` or `edit order`) gives the form the methods and Fardar's fee rates, read from the tenant's active `FARDAR` integration settings (`first_kg_fee`, `additional_kg_fee`) or `TenantIntegrationConstant::FARDAR_DEFAULT_*` (450 / 125). The options are cached per tenant (`OrderConstant::deliveryOptionsCacheKey()`, one-day expiry); `TenantIntegrationService` clears that key on every integration store, update and delete, so a new integration that affects the options must go through it. The courier fee (first kg, then each started kg) is worked out in the form; `delivery_fee` is required for courier orders (0 allowed), stays editable and is stored as sent; a pickup order's fee is saved as 0 (`OrderService::normalizeDelivery()`).
- **Fardar booking:** `App\Services\Courier\FardarCourierService::book()` posts the parcel (form-encoded) to `config('services.fardar.order_url')` (`FARDAR_ORDER_URL`, default `https://www.fdedomestic.com/api/parcel/new_api_v1.php`) with the tenant's `FARDAR` integration `client_id` / `api_key`. Success is JSON `status: 200` with `waybill_no`; anything else, or a connection failure, is a 422 on `courier`. Keys and the raw payload are never logged. `POST /orders/{orderId}/book-courier` (`update order status`) books a courier order in `OrderConstant::COURIER_BOOKABLE_STATUSES` (confirmed, in production, ready) and saves `courier_waybill` / `courier_booked_at` under a row lock, so it can't be booked twice. A courier order must be booked (have a `courier_waybill`) before `updateStatus()` moves it to any of `OrderConstant::COURIER_BOOKING_REQUIRED_STATUSES` (ready to dispatch, dispatched, delivered); otherwise it is a 422 on `courier`. Cancelling and returning are never blocked, and pickup orders need no booking. Status changes never call Fardar themselves. The parcel sends `order_id` = order code, `parcel_weight` in whole kg (rounded up, default 1), `amount` = `cod_amount`, and an item summary as `parcel_description`. Courier orders also need `city`.
- **Payments:** `order_payments` rows (amount, `payment_method` from `OrderPaymentConstant::METHODS`: cash, bank transfer, card, cheque; optional `reference` and `description`; `paid_at` date) belong to an order and its tenant, soft-delete and are activity-logged. A new order's `paid_amount` (advance) is saved as the first payment, which needs `advance_payment_method` (and takes `advance_reference`); `UpdateOrderRequest` drops those fields, so editing an order never changes payments, and an edit that would bring the total under what is already paid is refused. `POST /orders/{orderId}/payments` (`create order payment`) adds one: not more than the balance, not dated after today (Sri Lanka date, `TenantSettingConstant::DEFAULT_TIMEZONE`, since the app runs in UTC), and not on a cancelled or returned order (`OrderConstant::PAYMENT_CLOSED_STATUSES`). `DELETE /orders/{orderId}/payments/{orderPaymentId}` (`delete order payment`, Owner and Manager) removes one. Both lock the order row and re-sync `paid_amount` / `cod_amount` / `payment_status` in `OrderPaymentService::syncPaidAmount()`. An order with payments can't be deleted. A Fardar booking fixes the collect amount at the `cod_amount` of that moment, and Fardar isn't told about later changes, so a COD order with a `courier_waybill` can't have payments added or deleted (`OrderPaymentService::ensureNotBookedForCod()`); a booked prepaid order still can. A booked order (any order with a `courier_waybill`) can't be edited at all, even while confirmed.
- **Invoices:** an order has at most one invoice (`invoices`, `INV-xxxxx` per tenant, `issued_at` in the Sri Lanka date). `POST /orders/{orderId}/invoice` (`create invoice`) creates it under the order's row lock, or returns the existing one (201 vs 200); cancelled and returned orders can't get a new one. `GET /invoices` (`view invoice`) lists them with `search` (invoice no., order code, customer, recipient, phone), `payment_status` and `date_from` / `date_to` on `issued_at`. `GET /invoices/{invoiceId}/pdf` (`view invoice`, `?download=1` for an attachment) renders `resources/views/pdf/invoice.blade.php` with `barryvdh/laravel-dompdf`. The PDF is not stored: it is drawn each time from the order's current items, totals and payments, with the tenant's logo (embedded as a data URI), name, address, city, phones and email, and the tenant settings `invoice_bank_details` (blocks split by a blank line), `invoice_terms` and `invoice_color` (`InvoiceConstant::DEFAULT_COLOR` when empty). A paid order shows the `public/images/paid.jpg` stamp in place of the bank details and terms. The design is copied from invoice-manager's invoice. An order with an invoice can't be deleted. Orders return `invoice` (id, code) in the list and details.
- **Courier labels:** `GET /orders/labels?order_ids[]=…` (`view order`, `?download=1` for an attachment) renders `resources/views/pdf/order-labels.blade.php`, four labels to an A4 page, for up to `OrderConstant::LABELS_MAX_PER_PRINT` (200) orders (`PrintOrderLabelsRequest`). `OrderLabelService` loads them through `OrderRepository::labels()`, which filters by tenant, so other tenants' IDs are skipped and none found is a 404. Each label has the tenant logo, name, address and phones, the waybill (or "Not booked", or the delivery method for pickup), the recipient, the order code, weight and item summary, `COD: <amount>` from `cod_amount` (else PAID) and a Code 128 barcode of the waybill, or the order code when there is none, drawn with `picqer/php-barcode-generator` as a PNG data URI. The design follows the old giftery app's courier invoice.
- **Artworks** (`order_attachments`): `POST /orders/{id}/attachments` (multipart `files[]`, `create order` or `edit order`, any status) takes up to `OrderAttachmentConstant::MAX_PER_UPLOAD` (10) files per request and `MAX_PER_ORDER` (20) per order, up to 20 MB each. The type is checked by **extension** (`extensions:` rule: images, PDF, AI, PSD, EPS, CDR, SVG, ZIP), since design files have no reliable MIME type. Files are stored on the private `local` disk under `order/attachments/<tenantId>` like purchase attachments. `GET /orders/{id}/attachments/{attachmentId}` (`view order`) streams the file inline only when its detected MIME type is in `VIEWABLE_MIME_TYPES` (JPEG, PNG, WebP, GIF, PDF; the model appends `is_viewable`); anything else, SVG included, is always sent as an `application/octet-stream` attachment with `nosniff`. `DELETE` (`edit order`) removes the row and then the file. Orders return `attachments` in the details and `attachments_count` in the list. The frontend uploads one file per request, so large artworks stay under the PHP `post_max_size`.
- **Dashboard:** `GET /dashboard` (any signed-in tenant user) is built by `DashboardService::index()`. Each section is included only with its module's permission, otherwise it is `null`: `orders` (`view order`: orders created today and their value, `counts` of all orders and this month's (cancelled left out), open orders by status, orders due soon and their count, `sales_trend` of the last `DashboardConstant::SALES_TREND_DAYS` (30) days by `sold_at`, the same orders the profit report counts as sales, every day listed, and the latest orders), `customers` (`view customer`: `total` and `since` the start of the Sri Lanka month), `production` (`view production order`: open production orders by status and those whose order is due soon) and `raw_materials` (`view raw material`: active ones at or below `reorder_level`). "Due soon" means a `delivery_date` within `COLLECTION_ALERT_DAYS` (3) of the Sri Lanka today, overdue included, for orders in `COLLECTION_ALERT_STATUSES` (pending to ready to dispatch). The frontend's red highlight on the orders and production lists uses the same 3 days. Today's new orders are counted by converting the Sri Lanka day to UTC bounds on `created_at`. Lists are capped at `LIST_LIMIT` (6).
- **Quotations** (`QUO-xxxxx` per tenant, `quotations` / `quotation_items`): a customer (existing, or a new one sent as `customer` like orders), variant items snapshotted like `order_items` with price type, editable unit price and line discounts, an optional quotation discount and delivery fee, `valid_until` (defaults to `QuotationConstant::DEFAULT_VALIDITY_DAYS` = 14 days ahead, Sri Lanka date) and internal `remarks`. Totals are worked out in `QuotationService` the same way as orders. A quotation holds no stock, so out-of-stock variants are allowed; a new item's variant must be active. Statuses (`QuotationConstant`): draft (new), sent, accepted, rejected, converted. `PUT /quotations/{id}/status` sets any of the first four by hand; converted is only set by creating the order. `is_expired` is appended (past `valid_until`, not converted) and is only informational. A converted quotation can't be edited, re-statused or deleted. `GET /quotations/{id}/pdf` renders `pdf/quotation.blade.php` (the invoice design, titled QUOTATION, with valid-until, no payments, and the tenant's bank details and terms always shown). Permissions: `view|create|edit|delete quotation` (Staff has no delete).
- **Converting a quotation:** the order is created through the normal `POST /orders` with `quotation_id` (the frontend fills the order form from the quotation). `OrderService::store()` calls `QuotationService::markConverted()` inside the order's transaction: it locks the quotation, refuses one that is converted or rejected (422 on `quotation_id`), and saves `status` converted, `order_id` and `converted_at`. The order's first status history says "Order created from quotation QUO-…", and orders return `quotation` (id, code). Deleting that order (`OrderService::destroy()`) calls `QuotationService::releaseOrder()`, which sets the quotation back to accepted and clears `order_id`, so it can be converted again.
- **Customizations** (`customizations`, per tenant, name unique among non-deleted): printing, branding and extras (screen print, DTF, embossing, an extra loop) that can go on **any** product. Each has a `charge_type` (`CustomizationConstant::CHARGE_PER_UNIT`, charged for every unit of the line, or `CHARGE_ONCE`, a setup fee charged once for the line), an optional default `price` (null when it is only known per order, e.g. a printer's quote; the UIs then leave the line's price empty for staff to type, and the line's `unit_price` stays required), an optional `cost` (for profit), remarks and `is_active`. `GET|POST /customizations`, `PUT|DELETE /customizations/{id}` (`index` filters `search`, `is_active`, `charge_type`; without `per_page` it returns all, by name). Deleting is a soft delete and never touches saved lines. Permissions: `view|create|edit|delete customization`; Owner all, Manager all but delete, Staff view (they pick them on orders).
- **Customizations on lines:** quotation and order items take `customizations[]` (`customization_id`, `details`, `unit_price`; on update also the line's `id`), at most `CustomizationConstant::MAX_PER_ITEM` (10), saved in `quotation_item_customizations` / `order_item_customizations` (snapshot `name` and `charge_type`, `quantity` = the item's quantity for per-unit or 1 for once, `unit_price`, `unit_cost`, `amount`). `CustomizationService::buildLines()` checks them: a customization new to the line must be active and not deleted; a line sent back with its `id` keeps its name, charge type and cost even if the customization has since changed, been deactivated or deleted. Errors come back as `<items>.<i>.customizations.<j>.<field>`. Items store `customization_total`, and `line_total = unit_price × quantity + customization_total - discount`: the line discount is taken from the product and its customizations together. Customizations never move stock. The repositories save them again in full with each item. A quotation's customizations are copied onto the order by the frontend as new lines, so they take the customization's current cost.
- **PDFs:** `pdf/partials/item-rows.blade.php` (shared by the invoice and quotation) lists each customization as an indented row under its product; the product row shows what is left of the line total, so each group still adds up to it. `?combine=1` on `GET /invoices/{id}/pdf` and `GET /quotations/{id}/pdf` folds the per-unit customizations into the product's price (named under it) and keeps only setup fees as rows. A line discount's percentage is only printed on lines without customizations.
- New orders default to confirmed; `status: 1` saves them as pending (e.g. waiting for the customer to confirm). Courier booking, SMS and the public order API are later phases.

### Raw materials

A separate module, not a kind of product: raw materials are bought and used to make products, never sold. `raw_materials` (`RM-xxxxx` per tenant, `RawMaterialConstant::CODE_PREFIX`): name (unique among the tenant's non-deleted raw materials), optional `raw_material_category_id` (`raw_material_categories`: per tenant, name unique among non-deleted, `is_active`, a copy of the expense categories module at `/raw-material-categories` with `view/create/edit/delete raw material category`; the index adds `raw_materials_count`; one with raw materials can't be deleted, 422 on `raw_materials`; a raw material may keep its own inactive category but can't pick an inactive, deleted or other tenant's one, 422 on `raw_material_category_id`; `GET /raw-materials?raw_material_category_id=` filters and `search` also matches the category name), `unit` (`ProductConstant::UNITS`), `stock_quantity`, optional `reorder_level` (the API appends `is_low_stock`, at or below it; `GET /raw-materials?low_stock=1` lists those), remarks, `is_active`. There are no options or variants: each colour or size is its own raw material. `opening_stock` on create is recorded as the first movement. One that still holds stock can't be deleted.

**All raw material stock changes go through `RawMaterialMovementService::store()`**, the twin of `StockMovementService`: it locks the row (`RawMaterialRepository::showForUpdate()`), refuses to go below zero and writes a `raw_material_movements` row (signed `quantity`, `balance_after`, `type` from `RawMaterialMovementConstant`, optional morph `reference`). Users record only `TYPE_STOCK_IN` and `TYPE_ADJUSTMENT` by hand (`POST /raw-material-movements`, `create raw material movement`); purchases record `TYPE_PURCHASE` / `TYPE_PURCHASE_RETURN`, production records `TYPE_PRODUCTION` / `TYPE_PRODUCTION_RETURN` and `TYPE_PRODUCTION_UNUSED` (unused raw material returned). `GET /raw-material-movements?raw_material_id=` needs `view raw material`. Permissions: `view|create|edit|delete raw material`, `create raw material movement`; Owner all, Manager all but delete, Staff view only.

### Recipes

A recipe (`recipes` / `recipe_items`) says what it takes to make **one unit** of a manufactured product variant: raw materials with a quantity per unit (fractions allowed, `decimal(14,4)`, e.g. 0.25 m), production steps in order (`recipe_costs`: a cost type, `type` `ProductionOrderConstant::COST_PER_UNIT` (default), `COST_EXTRA` (one amount per batch, e.g. a setup charge) or `COST_SALARY` (amount saved as 0), an amount, and an optional `supplier_id`, the supplier who usually does it (none: in-house; checked by `SupplierService::ensureStepSuppliers()`); a cost type at most once per type (`RecipeService::ensureDistinctCosts()`), at most `CostTypeConstant::MAX_RECIPE_COSTS` (20) lines; existing `labour_cost` values were migrated to a "Labour" cost type and the column dropped), remarks and `is_active`. Recipes are per variant (a red pouch can use red ribbon), at most one per variant among non-deleted recipes (`StoreRecipeRequest` unique rule; `UpdateRecipeRequest` extends it); the UI copies another recipe's lines to save retyping. Single level only: lines are raw materials, never products. A new or changed variant must belong to a product with `is_manufacturable` (`RecipeService::ensureManufacturableVariant()`); a recipe keeps its variant if the product is later unticked. Lines can't use a deleted raw material (inactive ones are fine), each raw material once, at most `RecipeConstant::MAX_ITEMS` (50). Saving replaces all lines and cost lines (`RecipeRepository::replaceItems()` / `replaceCosts()`). With `items.rawMaterial` and `costs` loaded the model appends `material_cost` (quantities × raw material `average_cost`), `other_cost` (the per-unit lines), `batch_cost` (the per-batch lines, not in the unit cost) and `unit_cost` (materials + `other_cost`), today's estimate, not a stored figure. `GET /recipes` filters on `search` (product name/code, variant name, SKU), `is_active`, `product_variant_id` and `raw_material_id`. A raw material used in any recipe can't be deleted (`RawMaterialService::destroy()`, 422 on `recipes`). Permissions: `view|create|edit|delete recipe`; Owner all, Manager all but delete, Staff view.

### Cost types

`cost_types` (per tenant, name unique among non-deleted, `is_active`; shown in the UI as **Step Types**) name the production steps: cutting, sewing, printing, packing, labour. `GET|POST /cost-types`, `PUT|DELETE /cost-types/{id}` (`index` filters `search`, `is_active`; without `per_page` it returns all, by name). An earlier `kind` (step / other cost) was dropped by `2026_11_17_090000_split_production_steps_and_extra_costs`, which moved production order lines of "other cost" types into extra costs and removed them from recipes. A cost type used in a recipe can't be deleted (422 on `recipes`); production orders keep showing a deleted one. `CostTypeService::ensureUsable()` checks steps for recipes and production orders (the tenant's, not deleted; inactive is fine; a `COST_SALARY` step can't have a supplier, 422 on `.type`). Overheads such as electricity, rent and monthly salaries are **not** product costs: they will be business expenses in the profit reports. Permissions: `view|create|edit|delete cost type`; Owner all, Manager all but delete, Staff view.

### Production (in-house and outsourced)

A production order (`MFG-xxxxx` per tenant, `production_orders` / `production_order_items`) makes `quantity` units of a manufactured variant from raw materials. Lines hold the **total** raw material for the batch (the UI fills them from the recipe × quantity; they can be changed for wastage), each raw material once, at most `ProductionOrderConstant::MAX_ITEMS` (50). `production_costs` (`production_order_costs`) are the batch's **steps**, in order, at most `CostTypeConstant::MAX_PRODUCTION_COSTS` (30), each with a `type`: `COST_PER_UNIT` (`unit_amount` × the line's `quantity` = `amount`; a piece rate or a supplier's rate; `quantity` defaults to the batch, and a step can be **split** into several lines, e.g. 150 to a supplier and 150 in-house at their own rates; a `COST_EXTRA` line may also carry a `quantity` (units that one amount covers, e.g. 150 for 5,000) and then counts towards the split, while one without is a setup charge outside it: each line covers at most the batch and one step's lines together no more than it, `ProductionOrderService::ensureStepQuantities()`, 422 on `production_costs.N.quantity`; `ProductionOrderCost::unitsCovered()`; migration `2026_12_01_090000` filled existing per-unit lines with the batch), `COST_EXTRA` (per batch: one `amount`, optional `description`) or `COST_SALARY` (in-house staff on a monthly salary: tracked, `amount` saved as 0, no product cost). `production_extras` (`production_order_extra_costs`, at most `MAX_EXTRA_COSTS` 20: `description`, `amount`) are one-off costs that aren't steps (transport to a supplier). `other_cost` on the order is steps + extras, recomputed on every save (`ProductionOrderService::otherCost()`). An optional `order_id` links it to a customer order (made-to-order) that must be pending, confirmed or in production (`LINKABLE_ORDER_STATUSES`). Variant and raw material checks match recipes (`is_manufacturable`, no deleted raw materials).
- **Statuses** (`ProductionOrderConstant`): draft → in progress / completed / cancelled, in progress → completed / cancelled, completed → cancelled. `POST` takes `status` draft, in progress or completed; `PUT /production-orders/{id}/status` moves it later; all in `ProductionOrderService::moveToStatus()`. Drafts and orders in progress can be edited (`EDITABLE_STATUSES`); drafts and cancelled ones deleted.
- **Editing an order in progress** (`PUT /production-orders/{id}`, `ProductionOrderService::updateInProgress()`): the product and linked order can't change, and the quantity can't go under what was received. Raw material lines are sent back with their `id` and can only go up (`issueMoreMaterials()`): the rise and any new line are issued at once at the current average cost (`TYPE_PRODUCTION`, remarks "Added to production …"), the line's `unit_cost` becomes the blend and the order's `material_cost` grows; a lower quantity, a swapped material or a removed line is refused (use Return unused). Steps are sent back with their `id` (`inProgressCosts()`): a step marked done or on a supplier bill is locked (kept as saved, must be sent back), the others can be changed, split, added or removed (`ProductionOrderRepository::syncCosts()`); extra costs are replaced. Products received later take the new batch cost; earlier receipts keep theirs.
- **Starting** (or completing a draft) issues the raw materials (`RawMaterialMovementConstant::TYPE_PRODUCTION`, no unit cost, so they leave at the current average and the average doesn't change); each line saves `unit_cost` / `total_cost` from the movement, and the order saves `material_cost` and `started_at`. Not enough stock is a 422 on `status` and nothing moves.
- **Steps and suppliers:** every cost type is a production step. A step line on a recipe or production order may carry `supplier_id` (an active `SupplierConstant::TYPE_MANUFACTURING` supplier; one already on the document may stay if since deactivated; `SupplierService::ensureStepSuppliers()`), otherwise it is done in-house. The UI copies the recipe's steps (in order, with their charge type and supplier) onto a new production order, where they can be changed for that batch; extra costs are added on the order only. One order can mix in-house steps and steps by several suppliers; a supplier making the whole product is a single step. Raw material location is not tracked: materials leave stock when production starts.
- **Marking a step done** (`POST /production-orders/{id}/steps/{costId}/done` with `done_date`, `done_quantity` for a per-unit step (default the units the line covers, at most them); `DELETE` the same path undoes it unless the step is on a supplier bill; in progress only (`STEP_STATUSES`), `update production order status`; any step, in-house ones too, for tracking): saves `done_quantity`, `done_date` and, for a supplier's step, `owed_amount` (`ProductionOrderCost::owedFor()`: unit amount × done quantity, or the batch amount). From then a supplier's line costs what it is owed (`currentAmount()`); before, its planned `amount`. Completing marks steps still open done: per-unit ones for their share of the received quantity (line quantity × received ÷ batch), batch ones in full.
- **Receipts** (`production_receipts`, `POST /production-orders/{id}/receipts` with `quantity`, `received_date`, optional `supplier_reference` and `remarks`; `update production order status`): finished products arrive in parts while in progress (`RECEIVABLE_STATUSES`), never more than `quantity − received_quantity`. Each goes into stock (`StockMovementConstant::TYPE_PRODUCTION`) at the batch cost not yet in stock spread over the units still to come: `(expected total − received_cost) / remaining`, where expected total = `material_cost − returned_material_cost +` the steps at `currentAmount()` + the extra costs. It updates `received_quantity` and `received_cost`; `reference` is an optional delivery note. Receiving the last unit completes the order. All receipts go into the production order's one batch, which costs their average (see Batches); a receipt for a linked customer order that already holds stock is handed to that order. `DELETE …/receipts/{receiptId}` (in progress only) takes that stock back out of the batch (refused if sold).
- **Completing** (`PUT …/status` with status completed) receives whatever is still to come as one receipt, unless `receive_remaining: false` (completing short). It then marks open supplier steps done and sets `other_cost` (the cost lines at `currentAmount()`), `total_cost` (materials less returned + `other_cost`), `unit_cost` (`received_cost / received_quantity`, null if nothing arrived) and `loss_cost` (`total_cost − received_cost`, the cost of what never arrived). An in-house order completed in one go makes one receipt, as before. The migration gave each order completed before receipts existed one receipt.
- **Unused raw materials** (`production_material_returns`, `POST …/material-returns` with `returned_date`, `remarks`, `items[{production_order_item_id, quantity}]`): allowed in progress or completed (`MATERIAL_RETURN_STATUSES`), up to `quantity − returned_quantity` per line, back at the line's issue cost (`RawMaterialMovementConstant::TYPE_PRODUCTION_UNUSED`). They add to `returned_material_cost`, lowering the cost of products still to come, or the `loss_cost` once completed.
- **Cancelling** takes every receipt's products back out at its own unit cost (`TYPE_PRODUCTION_RETURN`, refused with a 422 on `status` if sold) and puts back the raw materials not yet returned at the cost they left at (`RawMaterialMovementConstant::TYPE_PRODUCTION_RETURN`), so both averages go back. It is refused while a step is on a supplier bill. The variant is locked before the raw materials, the same order as purchases.
- **Cancelling** a production order is refused while one of its steps is on a supplier bill. `GET /production-orders/{id}` adds a non-column `supplier_summary` (`ProductionOrderService::supplierSummary()`: per supplier `steps_cost`, `owed` for steps done, `billed`).

- `GET /production-orders` filters on `search` (code, product name/code, variant name, SKU, customer order code, step supplier code/name), `status`, `product_variant_id`, `order_id`, `method` (1 no step by a supplier, 2 at least one), `supplier_id` (orders with a step by that supplier), `date_from` / `date_to` (planned date). `GET /production-orders/{id}` loads the steps' suppliers and bills, receipts and material returns; the list loads `costs.supplier`. Permissions: `view|create|edit|delete production order`, `update production order status` (also receipts, material returns and marking steps done); Owner all, Manager all but delete, Staff view.

### Supplier bills

A supplier bill (`supplier_bills`, `MB-xxxxx` per tenant, `SupplierBillConstant`) is what the tenant owes a manufacturing supplier for production steps it finished: one production order's steps, or several orders' together. Its lines are the `production_order_costs` themselves (`supplier_bill_id`); a step is on at most one bill, and only a supplier's step that is done and on an order in progress or completed (`ProductionOrderConstant::BILLABLE_STATUSES`) can be billed.
- `GET /supplier-bills/unbilled?supplier_id=` lists a supplier's done, unbilled steps with their production order and product. `POST /supplier-bills` (`supplier_id`, `bill_date` not in the future, `remarks`, `production_order_cost_ids` up to `MAX_LINES` 200) locks those steps, refuses any that are already billed, not done or not that supplier's, and saves `total` as what they are owed.
- `PUT /supplier-bills/{id}` changes the date or remarks of an active bill. `PUT /supplier-bills/{id}/cancel` (no payments) sets `STATUS_CANCELLED`, `cancelled_at` and takes its steps off it, so they can be billed again; `DELETE` only removes a cancelled bill.
- **Payments** (`supplier_bill_payments`, like purchase payments: `POST|DELETE /supplier-bills/{id}/payments[/{paymentId}]`) on an active bill, not more than its balance; they re-sync `paid_amount` / `payment_status` (`OrderConstant::paymentStatusFor()`).
- `GET /supplier-bills/{id}/pdf` renders `pdf/supplier-bill.blade.php` with the invoice styles (logo, business and supplier details, each step with its production order, total, payments; a cancelled bill is marked). `GET /supplier-bills` filters `search` (bill code, supplier, production order code), `supplier_id`, `status`, `payment_status`, `date_from` / `date_to`, with `lines_count`.
- `GET /suppliers` `balance_due` adds the unpaid part of the supplier's active bills; `unbilled_amount` is what its done steps are owed but not billed yet.
- Permissions: `view|create|edit|delete supplier bill`, `create|delete supplier bill payment`; Owner all, Manager view/create/edit and payment create, Staff none.

### Expenses

Business expenses that aren't product costs: electricity, rent, salaries, internet, courier charges. `expense_categories` (per tenant, name unique among non-deleted, `is_active`; a copy of the cost types module; one with expenses can't be deleted, 422 on `expenses`) and `expenses` (`expense_category_id`, `expense_date` not in the future, `amount` > 0, `payment_method` from `OrderPaymentConstant::METHODS`, optional `reference` and `remarks`; soft-deleted, activity-logged). A new or changed expense needs a category that isn't deleted and is active, unless the expense already has it (`ExpenseService::ensureCategory()`). `GET /expenses` filters `search` (reference, remarks, category), `expense_category_id`, `payment_method`, `date_from` / `date_to`; `GET /expenses/summary` takes the same filters and returns `total`, `count` and per-category totals. Production steps and extra costs are already in the product cost and must never be entered as expenses. Permissions: `view|create|edit|delete expense`, `view|create|edit|delete expense category`; Owner all, Manager all but the deletes, Staff none.

### Reports (profit)

`ReportController` (`/reports/*`, all `view profit report`, Owner only by default) over `ReportService` / `ReportRepository` (query builder, no models). Period reports take `date_from` / `date_to` (`ReportPeriodRequest`, up to `ReportConstant::MAX_RANGE_DAYS` 366).
- **A sale** is an order in `STOCK_HOLDING_STATUSES` with `sold_at` in the period; cancelled and returned orders are left out. Sales = order `total` (product sales after line discounts − order discount + delivery fee; the delivery fee counts as income, what the courier is paid is an expense).
- **Cost of sales** = the orders' sale / sale return stock movements (`-quantity × unit_cost`, the cost of the batches the stock left, so order edits and returns net out) + their customizations' `unit_cost × quantity`. Sales that moved with no cost (stock held before costing) are counted in `uncosted_items`.
- `GET /reports/profit`: sales, cost of sales, gross profit and margin, expenses by category (on `expense_date`), net profit and margin.
- `GET /reports/product-profit`: per variant sold: quantity, orders, sales (line totals less their share of the order discount; no delivery fee), cost, profit, margin.
- `GET /reports/money-out`: every payment going out, newest first, with totals per `ReportConstant::MONEY_OUT_SOURCES`: expenses, purchase payments, supplier bill payments, and the extra costs of production orders started in the period (in progress or completed; listed for cash records only, they're product cost).
- `GET /reports/stock-value`: products and raw materials in stock at `average_cost` (today, no period).
- `GET /reports/orders/{orderId}/profit`: one order's items with cost and profit, and once sold the `batches` each item came from (`code`, `quantity`, `unit_cost`, `cost`; no code for stock sold before batches); before it holds stock the cost is an estimate at the variants' current average cost (`is_estimate`).

### Suppliers and purchases

- **Suppliers** (`SUP-xxxxx` per tenant): name, `type` (`SupplierConstant::TYPE_RAW_MATERIAL`, who sells the raw materials and goods that purchases buy, or `TYPE_MANUFACTURING`, who makes products for the tenant in outsourced production; existing suppliers were migrated to raw material; `GET /suppliers?type=`), optional contact person, phones (normalized, not unique), email, address, city, remarks, `is_active`. `GET /suppliers` adds `balance_due`, the total less payments of the supplier's received purchases (`withSum` over `total - paid_amount`) plus what its production steps marked done are owed less what it was paid for them. Permissions `view|create|edit|delete supplier`.
- **Purchases** (`PUR-xxxxx` per tenant, `purchases` / `purchase_items`): a raw material supplier (`StorePurchaseRequest::supplierRule()`; `UpdatePurchaseRequest` also accepts the purchase's current supplier, so a purchase can still be edited after its supplier's type changed), `purchase_date`, optional `supplier_reference` (the supplier's bill number), items (each line is a product variant **or** a raw material: `product_variant_id` / `raw_material_id`, exactly one, each item once per purchase, checked in `PurchaseService::buildItems()`; snapshot `product_name` / `variant_name` / `sku`, which is the RM code for a raw material; `unit_cost`, `quantity`, `line_total`; no line discounts), a purchase discount (amount or %, like orders), `delivery_fee` (the supplier's delivery charges) and `remarks`. Totals are worked out in `PurchaseService`, never taken from the client. A new line's item must not be deleted and a new product line must be purchasable; inactive items can still be bought.
- **Statuses** (`PurchaseConstant`): draft → ordered / received / cancelled, ordered → received / cancelled, received → cancelled. `POST /purchases` takes `status` draft, ordered or received (received at once also needs `update purchase status`, `StorePurchaseRequest::authorize()`); `PUT /purchases/{id}/status` (`update purchase status`) moves it later. **Receiving adds every item to stock** (product lines through `StockMovementService::store()`, raw material lines through `RawMaterialMovementService::store()`, both as their `TYPE_PURCHASE`, with the purchase as the reference) and sets `received_at`. **Cancelling a received purchase takes the stock back out** as `TYPE_PURCHASE_RETURN`, which fails (422 on `status`) if that stock has since been sold. A purchase with payments can't be cancelled or deleted. Only draft and ordered purchases can be edited (`EDITABLE_STATUSES`), and an edit can't bring the total under what is paid; only draft and cancelled ones can be deleted.
- **Supplier payments** (`purchase_payments`, the same methods as order payments, `OrderPaymentConstant::METHODS`): `POST /purchases/{id}/payments` (`create purchase payment`) for ordered or received purchases, not more than the balance; `DELETE /purchases/{id}/payments/{paymentId}` (`delete purchase payment`). Both lock the purchase and re-sync `paid_amount` and `payment_status` (`OrderConstant::paymentStatusFor()`, so the same Unpaid / Partially Paid / Paid labels).
- **Scanned supplier invoices** (`purchase_attachments`): `POST /purchases/{id}/attachments` (multipart `files[]`, `create purchase` or `edit purchase`, any status) takes up to `PurchaseAttachmentConstant::MAX_PER_PURCHASE` (10) files per purchase, JPG/PNG/WebP/PDF up to 5 MB each. Files are stored on the **private** `local` disk under `purchase/attachments/<tenantId>` (never a public URL; `file_path` is `#[Hidden]`), and `PurchaseAttachmentService::store()` deletes the files it wrote if the request fails. `GET /purchases/{id}/attachments/{attachmentId}` (`view purchase`) streams the file inline (`?download=1` for an attachment) with an RFC 6266 filename; `DELETE` (`edit purchase`) removes the row and then the file. Purchases return `attachments` in the details and `attachments_count` in the list.
- Permissions: `view|create|edit|delete purchase`, `update purchase status`, `create|delete purchase payment`. Owner has all supplier and purchase permissions, Manager all but the deletes, Staff none (purchase costs are kept from staff).

### Cities

`cities` is a global (not tenant) list of Sri Lankan city names, used only as suggestions: order and customer `city` stays a free-text column, so a name not on the list is still accepted. `CitySeeder` syncs the table from `database/data/cities.json` (English names from `madurapa/sri-lanka-provinces-districts-cities`, MIT) with `insertOrIgnore`, so it is safe to re-run (`sail artisan db:seed --class=CitySeeder`); it is also called from `DatabaseSeeder`. `GET /cities?search=` (any signed-in user) returns up to `CityConstant::SEARCH_LIMIT` (10) names, those starting with the text first, then those containing it; no search text returns none. `CityService` caches the full list forever under `CityConstant::CACHE_KEY` and filters it in PHP; `CitySeeder` clears it after syncing. Cache only plain arrays: `config/cache.php` has `serializable_classes => false`, so a cached Collection or model comes back as `__PHP_Incomplete_Class`.

There is no public self-registration endpoint — tenants and their owners are created by platform staff.

## Routes

All API routes are versioned under `routes/api.php` → `Route::prefix('v1')`, grouped by resource, standard REST (`index`/`show`/`store`/`update`/`destroy`) plus occasional resource-specific actions (e.g. `users/{userId}/reset-password`, `auth/*` endpoints). Activity logs are read-only (`index`/`show`).

Each resource gets its own `Route::prefix('<entities>')->middleware('auth:sanctum')->group(function () { ... })` block. Route parameters are **not** the generic `{id}` — they're named `{<entity>Id}` (camelCase, entity-specific), matching the controller method's typed parameter name:

```php
Route::prefix('roles')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [RoleController::class, 'index']);
    Route::get('{roleId}', [RoleController::class, 'show']);
    Route::post('/', [RoleController::class, 'store']);
    Route::put('{roleId}', [RoleController::class, 'update']);
    Route::delete('{roleId}', [RoleController::class, 'destroy']);
});
```

`make:crud` appends this exact block automatically for a new entity (swapping in the kebab-plural prefix, controller, and `{<entity>Id}` param) — the group only carries `auth:sanctum`; per-action `permission:` middleware lives on the controller itself (see "Auth & permissions"), not in the route file.

## Commit style

Conventional Commits with a scope matching the entity/module, e.g.:

```
feat(product): implement product module - Create `Product` model and migration. - Add `ProductController` with complete CRUD API endpoints. - Implement `ProductService` and `ProductRepository`. - Add form request validation classes (Store/Update). - Register product routes in `routes/api.php`.
```

```
fix(role): gate role deletion with delete permission
```

Prefer `feat(<module>): <summary>` / `fix(<module>): <summary>`, scope in lower-kebab or lower-space entity name matching the module you touched.
