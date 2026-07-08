# Role hierarchy extension for spatie/laravel-permission

[![Latest Version on Packagist](https://img.shields.io/packagist/v/scrapkit/laravel-permission-hierarchy.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-permission-hierarchy)
[![GitHub Tests Action Status](https://github.com/Scrapkit/laravel-permission-hierarchy/actions/workflows/run-tests.yml/badge.svg)](https://github.com/Scrapkit/laravel-permission-hierarchy/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://github.com/Scrapkit/laravel-permission-hierarchy/actions/workflows/fix-php-code-style-issues.yml/badge.svg)](https://github.com/Scrapkit/laravel-permission-hierarchy/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/scrapkit/laravel-permission-hierarchy.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-permission-hierarchy)

Adds a role hierarchy on top of [spatie/laravel-permission](https://github.com/spatie/laravel-permission): every role gets a `hierarchy_rank` (the higher the value, the more privileged the role), and a user may only manage users whose rank is **strictly lower** than their own.

```php
$admin->assignRole($adminRole);     // hierarchy_rank: 100
$operator->assignRole($operatorRole); // hierarchy_rank: 10

$admin->canManage($operator);   // true
$operator->canManage($admin);   // false
$operator->canManage($operator); // false — same rank is never manageable

$admin->can('users.manage', $operator); // true, via the registered Gate
```

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- spatie/laravel-permission ^8.0 (Laravel 11 is not supported, since laravel-permission v8 requires Laravel 12+)

## Installation

Install the package via composer:

```bash
composer require scrapkit/laravel-permission-hierarchy
```

Publish and run the migration, which adds the `hierarchy_rank` column to the roles table (the table name is read from your `config/permission.php`):

```bash
php artisan vendor:publish --tag="permission-hierarchy-migrations"
php artisan migrate
```

Existing roles default to rank `0`, the lowest tier. Negative ranks are allowed if you need tiers below that later.

Optionally publish the config file:

```bash
php artisan vendor:publish --tag="permission-hierarchy-config"
```

This is the contents of the published config file:

```php
return [

    /*
     * The Gate ability name registered by the package. Consumers can check it
     * via $user->can('users.manage', $target) or the can: route middleware.
     */
    'gate' => 'users.manage',

    /*
     * The column added to the roles table that holds the hierarchy rank.
     * A higher value means a more privileged role.
     */
    'column' => 'hierarchy_rank',

    /*
     * Set to false to skip the Gate registration and rely solely on the
     * HasRoleHierarchy trait methods.
     */
    'register_gate' => true,

    /*
     * Namespaces searched, in order, when the BaseController deduces the
     * model class from the controller name (UserController -> User). The
     * first existing class wins. A controller's $model property takes
     * precedence over the deduction.
     */
    'model_namespaces' => ['App\\Models'],

];
```

## Setup

### 1. Use a rank-aware Role model

Point `config/permission.php` at the package's Role model:

```php
'models' => [
    'role' => Scrapkit\PermissionHierarchy\Models\Role::class,
    // ...
],
```

If you already have a custom Role model, add the `HasHierarchyRank` trait to it instead:

```php
use Scrapkit\PermissionHierarchy\Models\Concerns\HasHierarchyRank;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasHierarchyRank;
}
```

### 2. Add the trait to your User model

```php
use Scrapkit\PermissionHierarchy\Concerns\HasRoleHierarchy;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
    use HasRoleHierarchy;
}
```

## Usage

Assign ranks when creating roles:

```php
Role::create(['name' => 'superAdmin', 'hierarchy_rank' => 100]);
Role::create(['name' => 'admin', 'hierarchy_rank' => 50]);
Role::create(['name' => 'operator', 'hierarchy_rank' => 10]);
```

### Trait methods

```php
$user->hierarchyRank(); // highest rank among the user's roles, null when the user has no roles
$user->outranks($other); // true when the user's rank is strictly higher
$user->canManage($other); // the business rule: manage only strictly lower-ranked users
```

Semantics:

| Actor | Target | `canManage` |
| --- | --- | --- |
| higher rank | lower rank | ✅ allowed |
| same rank (including self) | same rank | ❌ denied |
| lower rank | higher rank | ❌ denied |
| no roles | anyone | ❌ denied |
| any role (even rank 0) | no roles | ✅ allowed |

A user with multiple roles is ranked by their **highest** role. `hierarchyRank()` reads the loaded `roles` relation — eager load `roles` to avoid extra queries, and refresh the relation if ranks change mid-request.

### Gate

The service provider registers a Gate ability (default `users.manage`) so the rule plugs into Laravel's authorization layer:

```php
$user->can('users.manage', $target);

Gate::authorize('users.manage', $target);
```

Or on routes:

```php
Route::put('/users/{user}', [UserController::class, 'update'])
    ->middleware('can:users.manage,user');
```

You can rename the ability via the `gate` config key, or set `register_gate` to `false` and call the trait methods from your own policies.

A `Gate::before` check in your application (e.g. a super-admin bypass) takes precedence over this gate, as with any other ability.

### Automatic resource authorization (BaseController)

Instead of repeating the same constructor in every resource controller:

```php
class UserController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(User::class, 'user');
    }
}
```

extend the package's `BaseController` and the same authorization is applied automatically:

```php
use Scrapkit\PermissionHierarchy\Http\Controllers\BaseController;

class UserController extends BaseController
{
    // index, show, create, store, edit, update and destroy are now
    // authorized against UserPolicy — no constructor needed.
}
```

The model class is deduced from the controller name (`UserController` → `User`) by searching the `model_namespaces` config (default `['App\Models']`) in order, and each resource action is authorized against the model's Policy using Laravel's standard ability map:

| Controller method | Policy ability | Receives |
| --- | --- | --- |
| `index` | `viewAny` | model class |
| `create`, `store` | `create` | model class |
| `show` | `view` | route-bound model |
| `edit`, `update` | `update` | route-bound model |
| `destroy` | `delete` | route-bound model |

The route-bound model (e.g. `PUT /users/5`) is passed to the policy, so route model binding must be active — the `web` and `api` middleware groups already include `SubstituteBindings`. Methods outside the map (e.g. a custom `publish`) are not authorized automatically; authorize them yourself or override `resourceAbilityMap()` as you would with a plain `authorizeResource()` controller.

Escape hatches:

```php
class InvoiceController extends BaseController
{
    // Explicit model, skips name-based deduction:
    protected ?string $model = \App\Domain\Billing\Invoice::class;
}

class DashboardController extends BaseController
{
    // No backing model — opt out of automatic authorization:
    protected bool $authorizesResources = false;
}
```

Two things to keep in mind:

- The behavior is **fail-closed**: when no model can be deduced and the controller hasn't opted out, every request to that controller throws a `RuntimeException` explaining how to fix it. The exception is thrown at request time (not on instantiation), so `php artisan route:list` keeps working.
- If a child controller defines its own `__construct()`, it must call `parent::__construct()`, otherwise the automatic authorization is silently skipped.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Vincenzo Scozzari](https://github.com/Scoz9)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
