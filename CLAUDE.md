# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

# Project Context: Monoforms Migration (Drupal 9 to 11)

## Overview
Migration of https://monoforms.com/ from Drupal 9.5.11 (Legacy) to a fresh Drupal 11 installation (Target).
Goal: Modernize infrastructure, pay off technical debt, clean database residuals (from D5/6/7), and implement IaC/CI/CD.

**Current Status:** Fresh Drupal 11.3 installation using `drupal/recommended-project` template. Migration configurations not yet implemented.

## Architecture

### Project Structure
```
monoforms-migration/
├── web/                    # Drupal docroot (managed by Composer)
│   ├── core/              # Drupal core (DO NOT modify)
│   ├── modules/
│   │   ├── contrib/       # Contrib modules (installed via Composer)
│   │   └── custom/        # Custom modules (migration configs go here)
│   ├── themes/
│   │   ├── contrib/       # Contrib themes
│   │   └── custom/        # Custom themes
│   ├── sites/             # Site-specific files
│   └── profiles/          # Installation profiles
├── vendor/                # PHP dependencies (managed by Composer)
├── recipes/               # Drupal recipes (config bundles)
├── drush/                 # Drush commands
├── .ddev/                 # DDEV configuration
└── composer.json          # PHP dependencies and Drupal scaffolding
```

**Key Principle:** All Drupal modules, themes, and core are managed via Composer. Never manually add files to `web/modules/contrib/` or `web/core/`.

### Local Environment (Dev)
- **Hardware:** Mac mini M4 (Apple Silicon).
- **Tooling:** DDEV (Docker-based local development).
- **PHP:** 8.3
- **Web Server:** nginx-fpm
- **Database:** MariaDB 10.11
- **Database Strategy:** Two databases containerized in DDEV:
  1. `db`: Clean Drupal 11 target database.
  2. `legacy`: Source database dump from production Drupal 9 (for migration).

### Production Environment (VPS)
- **Provider:** Digital Ocean.
- **OS:** Ubuntu 24.04 LTS.
- **Web Server:** Nginx (HTTP/3, Brotli enabled).
- **Application:** PHP 8.3-FPM (Opcache Preloading + JIT enabled).
- **Database:** MySQL 8.0 or MariaDB 10.11.
- **Cache:** Redis.

### IaC & Automation Stack
- **Provisioning:** Terraform (Droplet, Firewall, Networking).
- **Configuration Management:** Ansible (Software installation, Config files, Security hardening).
- **CI/CD:** GitHub Actions (Build, Test, Deploy).

## Migration Strategy: Rebuild & Migrate (ETL)
Instead of an in-place upgrade (`update.php`), we perform a clean install and migrate specific data to discard legacy table bloat.

### Data to Keep
- Users (who commented).
- Nodes (Posts/Articles).
- Comments.
- Taxonomy Terms (Tags).
- **Discard:** Old logs, unused content types, disabled module tables.

### Key Modules (Drupal 11)
- **Core:** Media Library (replaces Imce), Migrate API.
- **Contrib (to install):** Pathauto, Disqus, Easy Breadcrumb, GDPR/EU Cookie Compliance, XML Sitemap, Metatag, Captcha.
- **To Evaluate:** Markdown (vs CKEditor 5).

### Migration Implementation
Custom migration configurations will be created as YAML files in a custom module (e.g., `web/modules/custom/monoforms_migrate/`). The Migrate API reads these YAMLs to extract, transform, and load data from the `legacy` database to the `db` database.

## Common Commands

### Composer (Dependency Management)
- Install dependencies: `composer install`
- Add a module: `composer require drupal/MODULE_NAME`
- Update Drupal core: `composer update drupal/core-recommended --with-dependencies`
- Remove a package: `composer remove drupal/MODULE_NAME`

### DDEV (Local Development)
- Start project: `ddev start`
- Stop project: `ddev stop`
- SSH into web container: `ddev ssh`
- Run Drush commands: `ddev drush [command]`
- View URLs: `ddev describe`
- Import legacy database: `ddev import-db --src=./backup.sql.gz --target-db=legacy`
- Import target database: `ddev import-db --src=./backup.sql.gz --target-db=db`
- Create database snapshot: `ddev snapshot --name=snapshot-name`
- Restore snapshot: `ddev snapshot restore --name=snapshot-name`
- Restart services: `ddev restart`

### Drush (Drupal CLI)
**Configuration Management:**
- Export config: `ddev drush cex` (exports to `web/sites/default/files/sync/` or configured sync directory)
- Import config: `ddev drush cim` (imports from sync directory)
- View config status: `ddev drush config:status`

**Cache:**
- Clear all caches: `ddev drush cr`

**Database:**
- Update database (run updates): `ddev drush updb`
- Show database status: `ddev drush updatedb:status`

**Site Management:**
- View site status: `ddev drush status`
- One-time login link: `ddev drush uli` (generates admin login URL)

**Module Management:**
- Enable module: `ddev drush en MODULE_NAME`
- Uninstall module: `ddev drush pmu MODULE_NAME`
- List enabled modules: `ddev drush pml --type=module --status=enabled`

### Migration (Drush)
- List all migrations: `ddev drush migrate:status`
- List migrations in a group: `ddev drush migrate:status --group=monoforms_migrate`
- Run a specific migration: `ddev drush migrate:import MIGRATION_ID`
- Run migration group: `ddev drush migrate:import --group=monoforms_migrate`
- Rollback migration: `ddev drush migrate:rollback MIGRATION_ID`
- Rollback migration group: `ddev drush migrate:rollback --group=monoforms_migrate`
- Reset stuck migration: `ddev drush migrate:reset-status MIGRATION_ID`
- View migration messages: `ddev drush migrate:messages MIGRATION_ID`

## Development Workflow

### Standard Development Flow
1. **Local Development:**
   - Make changes to code (custom modules, themes, etc.).
   - Test changes: `ddev drush cr` to clear caches.
   - Export configuration: `ddev drush cex` (if config changed).
2. **Commit:**
   - Commit code and exported config to Git.
   - `composer.json` and `composer.lock` must be committed.
3. **Deployment:**
   - CI/CD pipeline runs `composer install --no-dev` on server.
   - Import configuration: `drush cim` on production.
   - Clear caches: `drush cr`.

### Migration Development Flow
1. **Prepare Source Data:**
   - Import legacy database dump: `ddev import-db --src=./path/to/backup.sql.gz --target-db=legacy`
2. **Create/Edit Migration YAMLs:**
   - Define migrations in `web/modules/custom/monoforms_migrate/migrations/*.yml`.
   - Test migration: `ddev drush migrate:import --group=monoforms_migrate`
3. **Iterate:**
   - Rollback if needed: `ddev drush migrate:rollback --group=monoforms_migrate`
   - Adjust YAML configuration.
   - Re-run migration.
4. **Verify:**
   - Check migrated content in Drupal UI.
   - Review migration messages: `ddev drush migrate:messages MIGRATION_ID`

### Working with Configuration
- Drupal configuration is stored as YAML files (to be committed to Git).
- After making config changes via UI (content types, fields, views, etc.), always export: `ddev drush cex`.
- On deployment, import config: `drush cim` to sync database with committed YAML files.
- Never manually edit config in the database on production—always use the export/import workflow.

## Important Notes

### Drupal Best Practices
- **Never commit `web/sites/default/settings.php`** (contains environment-specific credentials). Use `settings.local.php` for local overrides.
- **Always use Composer** to add/remove modules and themes. Never manually download and place files in `web/`.
- **Docroot is `web/`**, not the project root. The web server points to `web/`.
- **Configuration in code:** Use config export/import (`drush cex`/`drush cim`) to version control all site configuration.

### DDEV-Specific
- DDEV creates auto-managed files in `.ddev/` (e.g., `.ddev-docker-compose-full.yaml`). Do not manually edit these.
- The main DDEV config file is `.ddev/config.yaml`.
- Custom database `legacy` is defined in `.ddev/config.yaml` under `additional_databases`.
- DDEV manages settings via `.ddev/web/sites/default/settings.ddev.php` (auto-included by Drupal).

### Migration-Specific
- Source database is `legacy` (separate database in DDEV).
- Target database is `db` (main Drupal 11 database).
- Migration modules needed: `migrate`, `migrate_drupal`, `migrate_plus`, `migrate_tools` (install via Composer if not already present).
- Migration group will likely be named `monoforms_migrate`.

### Troubleshooting
- **Module missing error:** Run `composer install` to ensure all dependencies are installed.
- **Permission errors:** Check file permissions in `web/sites/default/files/`.
- **Migration stuck:** Use `ddev drush migrate:reset-status MIGRATION_ID` to reset.
- **Config import fails:** Check for UUID mismatches or manually resolve conflicts.
- **DDEV won't start:** Run `ddev restart` or `ddev poweroff && ddev start`.
