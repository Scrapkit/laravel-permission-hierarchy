# Changelog

All notable changes to `laravel-permission-hierarchy` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-07-25

First stable release. No code changes from 0.2.0: the public API — including the
hierarchy direction inverted in 0.2.0, where rank `0` is the top — has been
reviewed and is now frozen. From here on any breaking change requires a MAJOR,
and anything removed is deprecated in a MINOR first.

## [0.2.0] - 2026-07-12

### Changed

- **Breaking:** inverted the hierarchy direction. Rank `0` is now the top of
  the hierarchy and greater values are less privileged. `hierarchyRank()`
  returns the lowest rank among the user's roles and `outranks()` compares
  with `<` instead of `>`. Review your seeded ranks and every comparison
  against `hierarchy_rank` when upgrading.

## [0.1.0] - 2026-07-07

Initial release. Role hierarchy extension for `spatie/laravel-permission`.

### Added

- `hierarchy_rank` column on the roles table, via the publishable
  `add_hierarchy_rank_to_roles_table` migration.
- `HasRoleHierarchy` trait for the User model, exposing `hierarchyRank()`,
  `outranks()` and `canManage()`.
- Rank-aware `Role` model plus a `HasHierarchyRank` trait for projects using
  a custom role model.
- Configurable `users.manage` Gate ability: a user may only manage users whose
  effective rank is strictly lower than their own, and users without roles hold
  no power. Registration can be disabled with `register_gate`.
- Config file `permission-hierarchy.php` (`gate`, `column`, `register_gate`).
