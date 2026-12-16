# DB Dump plugin for Craft CMS 4.x / 5.x / 6.x

A simple way to perform database backups in Craft CMS and store them in an asset volume (local or remote).

**Version 6** is a from-scratch rebuild: same familiar features (web/cron trigger, console command, volume storage, revision pruning), but on modern Craft APIs and patterns—typed settings, volume handles instead of IDs (project-config friendly), a dedicated backup service, and proper HTTP/console responses. It runs on Craft 4, 5, and 6.

Package: **`helloswish/craft-db-dump`** (commercial). This replaces the legacy free package `swishdigital/db-dump`, which is **end-of-life** (see below).

The original idea was ported from the [Craft 2 Dump](https://github.com/putyourlightson/craft-dump) plugin with permission by [Ben Croker](https://github.com/putyourlightson).

## Requirements

- Craft CMS 4.0+, 5.0+, or 6.0+
- PHP 8.2+
- Craft 6 projects should include `craftcms/yii2-adapter` (provided by the Craft 6 project skeleton)
- A Craft Plugin Store license for production use (dev/staging trials are free)

## Installation

### Plugin Store

Search for “DB Dump” by Hello Swish / Swish Digital in the Control Panel Plugin Store, then **Try** or **Install** and purchase a license for production when ready.

### Composer

```bash
composer require helloswish/craft-db-dump
```

Then install in the Control Panel (**Settings → Plugins**) or:

```bash
php craft plugin/install db-dump
```

Enter your license key under **Settings → Plugins** when using the site in production.

## Migrating from `swishdigital/db-dump`

The free Packagist/Plugin Store package **`swishdigital/db-dump` is end-of-life.** New development continues only on `helloswish/craft-db-dump`.

1. Note your settings (key, volume, revisions) under **Settings → Plugins → DB Dump**.
2. Remove the old package and require the new one:

   ```bash
   composer remove swishdigital/db-dump
   composer require helloswish/craft-db-dump
   php craft plugin/install db-dump
   ```

3. Re-apply settings if needed, then add a Plugin Store license for production.

The plugin **handle** remains `db-dump`, so action URLs (`actions/db-dump`) and the console command (`php craft db-dump/backup`) stay the same. Volume settings that still use a numeric ID are migrated to handles automatically.

Existing sites may keep running `swishdigital/db-dump` **5.x** indefinitely; that line will not receive Craft 6 support or further feature work.

## Configuration

### Allow `.sql` uploads

**Craft 4** — in `config/general.php`:

```php
'extraAllowedFileExtensions' => ['sql'],
```

**Craft 5 / 6** — fluent config is valid on both (Craft 5: `config/general.php`; Craft 6: prefer assets config — the legacy general setting still works but is deprecated):

```php
->extraAllowedFileExtensions(['sql'])
```

Craft 5 also still accepts the array form:

```php
'extraAllowedFileExtensions' => ['sql'],
```

### Settings

In **Settings → Plugins → DB Dump → Settings**:

| Setting | Purpose |
|---------|---------|
| **Key** | Secret required for anonymous web backup requests |
| **Backup Volume** | Volume (by handle) that stores `.sql` backups |
| **Number of Old Backups to Keep** | Max `.sql` files to retain; blank = unlimited |

You can also override settings via `config/db-dump.php` (see `src/config.php` for the template).

## Usage

### Web / cron

```text
https://example.com/actions/db-dump?key=YOUR_KEY
```

Twig:

```twig
<a href="{{ actionUrl('db-dump', { key: craft.app.plugins.getPlugin('db-dump').settings.key }) }}">Backup Now</a>
```

### Console

```bash
php craft db-dump/backup
```

Console backups skip the key check (use OS-level access control).

## Notes

- Volume is stored as a **handle** (project-config friendly). Legacy numeric volume IDs are migrated automatically.
- Action URL `actions/db-dump` and console command `db-dump/backup` match the previous free plugin.

## License

Proprietary (Craft Plugin Store license) — Brought to you by [Swish Digital](https://helloswish.com) / Hello Swish.
