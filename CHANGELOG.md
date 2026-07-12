# Changelog

All notable changes to `laravel-permission-hierarchy` will be documented in this file.

## v0.2.0 - 2026-07-12

### Changed

- **Breaking:** inverted the hierarchy direction. Rank `0` is now the top of
  the hierarchy and greater values are less privileged. `hierarchyRank()`
  returns the lowest rank among the user's roles and `outranks()` compares
  with `<` instead of `>`. Review your seeded ranks and every comparison
  against `hierarchy_rank` when upgrading.
