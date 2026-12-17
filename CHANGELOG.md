# DB Dump Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/) and this project adheres to [Semantic Versioning](http://semver.org/).

## 6.0.2 - 2026-12-17
### Changed
- Updated plugin SVG icon and mask (`src/icon.svg`, `src/icon-mask.svg`)

## 6.0.1 - 2026-12-17
### Added
- Composer `replace` for `swishdigital/db-dump`

### Changed
- Restored free MIT license (`LICENSE.md` and `composer.json`)
- Updated README and changelog for free MIT distribution and upgrading from `swishdigital/db-dump`

## 6.0.0 - 2026-12-16
### Added
- Craft CMS 6 compatibility (via [`craftcms/yii2-adapter`](https://craftcms.com/docs/6.x/extend/adapter.html))
- Typed settings validation for key, volume, and revisions
- Structured backup results for web (plain text or JSON) and console exit codes

### Changed
- Package renamed to `helloswish/craft-db-dump` (namespace `helloswish\dbdump`)
- Rebuilt backup flow: authenticate → dump → save asset → prune old `.sql` files
- Backup volume setting now stores a volume **handle** instead of a numeric ID (project-config safe); existing IDs are migrated automatically
- Removed generator scaffolding (unused URL rules, asset bundle, example Twig variable)
- Anonymous web endpoint uses `hash_equals()` and proper HTTP responses instead of `die()`

### Fixed
- Old backups are pruned after a successful save, not before
- Clearer errors when the volume or key is misconfigured

## 5.0.0 - 2024-04-26
- Added Craft 5 compatibility

## 4.1.1 - 2022-10-04
### Added
- Removed $this->redirectToPostedUrl(); unnecessary

## 4.1.0 - 2022-08-01
### Added
- Console command added via pull request

## 4.0.3 - 2022-07-07
### Updated
- Updated schema version to avoid upgrade conflicts

## 4.0.2 - 2022-05-31
### Updated
- Fixed docs and issues URL in composer file

## 4.0.1 - 2022-05-31
### Updated
- Fixed changelog URL for plugin update notices
- Made other small changes for consistency of docs

## 4.0.0 - 2022-05-31
### Updated
- Finalized Craft 4 compatibility

## 4.0.0-alpha - 2022-05-31
### Updated
- Updated to begin Craft 4 compatibility

## 3.0.3 - 2020-04-20
### Fixed
- Updated namespace to comply with psr-4 autoloading standard
- Also updated copyright information

## 3.0.2 - 2020-01-14
### Fixed
- DB Dump now appropriately removes backup files from storage/backups folder
- Changed failing functions from php die command to Craft Error logging

## 3.0.1 - 2019-11-08
### Fixed
- Allowed anonymous access to controller actions

## 3.0.0 - 2019-11-07
### Added
- Initial release
