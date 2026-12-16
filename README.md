# Role hierarchy extension for spatie/laravel-permission

[![Latest Version on Packagist](https://img.shields.io/packagist/v/scrapkit/laravel-permission-hierarchy.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-permission-hierarchy)
[![GitHub Tests Action Status](https://github.com/Scrapkit/laravel-permission-hierarchy/actions/workflows/run-tests.yml/badge.svg)](https://github.com/Scrapkit/laravel-permission-hierarchy/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://github.com/Scrapkit/laravel-permission-hierarchy/actions/workflows/fix-php-code-style-issues.yml/badge.svg)](https://github.com/Scrapkit/laravel-permission-hierarchy/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/scrapkit/laravel-permission-hierarchy.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-permission-hierarchy)

Adds a role hierarchy on top of [spatie/laravel-permission](https://github.com/spatie/laravel-permission): every role gets a `hierarchy_rank` (rank `0` is the top of the hierarchy; the greater the value, the less privileged the role), and a user may only manage users and roles whose rank is **strictly worse** (greater) than their own. One role, the [super admin](#super-admin), sits outside the ranking: it can do everything and nobody can manage it.

```php
$admin->assignRole($adminRole);     // hierarchy_rank: 0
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

Roles that already exist get rank `0`, the **top** tier — review their ranks right after migrating. Roles created later without a rank go to the **bottom**. Negative ranks are allowed if you ever need tiers above `0`.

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
     * Rank 0 is the top of the hierarchy: a greater value
     * means a less privileged role.
     */
    'column' => 'hierarchy_rank',

    /*
     * Set to false to skip the Gate registration and rely solely on the
     * HasRoleHierarchy trait methods.
     */
    'register_gate' => true,

    /*
     * The name of the super admin role. Its users hold every Gate ability, and
     * neither they nor the role can be managed by anyone, whatever the ranks.
     * Set to null to disable the feature.
     */
    'super_admin_role' => 'superAdmin',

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

Assign ranks when creating roles, or leave the rank out to place the role at the bottom:

```php
Role::create(['name' => 'superAdmin', 'hierarchy_rank' => 0]);
Role::create(['name' => 'admin', 'hierarchy_rank' => 1]);
Role::create(['name' => 'operator', 'hierarchy_rank' => 2]);
Role::create(['name' => 'guest']); // hierarchy_rank: 3
```

### Trait methods

```php
$user->hierarchyRank();     // best (lowest) rank among the user's roles, null without roles
$user->outranks($target);   // true when the user's rank is strictly better than the user's or role's
$user->canManage($target);  // the business rule, for users and roles alike
$user->isSuperAdmin();      // true when the user holds the super admin role
```

Semantics:

| Actor | Target user or role | `canManage` |
| --- | --- | --- |
| better rank | worse rank | ✅ allowed |
| same rank (including self) | same rank | ❌ denied |
| worse rank | better rank | ❌ denied |
| no roles | anything | ❌ denied |
| any role | user without roles | ✅ allowed |
| super admin | anything but a super admin | ✅ allowed |
| anyone, super admins included | super admin user or role | ❌ denied |

A user with multiple roles is ranked by their **best** (lowest-value) role. `hierarchyRank()` and `isSuperAdmin()` read the loaded `roles` relation — eager load `roles` to avoid extra queries, and refresh the relation if roles change mid-request.

### Query scopes

```php
Role::manageableBy($user)->get();  // the roles the user can manage, and so assign to others
Role::withoutSuperAdmin()->get();  // every role but the super admin one
User::withoutSuperAdmin()->get();  // every user but the super admins
```

### Validation rules

```php
use Scrapkit\PermissionHierarchy\Rules\AssignableRole;
use Scrapkit\PermissionHierarchy\Rules\GrantablePermissions;
use Scrapkit\PermissionHierarchy\Rules\UnreservedRoleName;

// Assigning a role to a user
'role' => ['required', 'string', new AssignableRole($this->user())],

// Creating or updating a role
'name' => ['required', 'string', new UnreservedRoleName],
'permissions' => ['array', new GrantablePermissions($this->user(), $this->route('role'))],
```

- `AssignableRole` accepts a role the user can manage. Only the rank counts, not the permissions the role holds.
- `GrantablePermissions` expects the complete list of permission names the role should end up with. It fails when that list adds or removes a permission the user does not hold. Leave out the role when creating one.
- `UnreservedRoleName` refuses the super admin role name. Use it on every form that names a role: the name alone is what makes a role super admin.

The rules do not replace authorization: check `canManage()` in your policies too.

### Super admin

Users holding the role named in `super_admin_role` (default `superAdmin`) are granted every Gate ability through `Gate::before`. When a super admin user or role is the **target** of the check, the bypass steps aside and your policy decides, so calling `canManage()` there is enough to protect them:

```php
public function update(User $user, User $target): bool
{
    return $user->can('user:update') && $user->canManage($target);
}
```

An ability whose policy does not call `canManage()` is not protected. Set `super_admin_role` to `null` to disable the feature.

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

You can rename the ability via the `gate` config key, or set `register_gate` to `false` and call the trait methods from your own policies. The super admin bypass does not depend on `register_gate`.

A `Gate::before` check of your own takes precedence over this gate, as with any other ability. Do not add one for super admins: it would also apply to checks against other super admins.

## Upgrading from 1.x

1. **Super admin.** A role named `superAdmin` is now granted every Gate ability. If yours has another name, set `super_admin_role`; if you do not want this, set it to `null`.
2. **Remove your own bypass.** Delete any `Gate::before` that returns `true` for super admins, or it will keep overriding the protection of other super admins.
3. **Managing super admins.** `canManage()` and the `users.manage` ability now deny every super admin target, even to another super admin.
4. **Role targets.** `outranks()` and `canManage()` now compare the rank of a role passed as target. In 1.x any user with a role outranked every role.
5. **Roles without a rank.** They are now created at the bottom instead of at rank `0`. Pass `'hierarchy_rank' => 0` if you relied on the old default.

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
