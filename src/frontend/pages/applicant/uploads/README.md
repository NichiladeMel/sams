# SAMS Applicant Refactor Package

This is the latest cumulative SAMS Applicant package.

It contains:
- CSS refactor
- HTML/PHP page-entry refactor
- PHP/backend refactor
- JavaScript refactor

Merge it into:

`C:\xampp\htdocs\sams_applicant`

## Shared foundation

### PHP
- `config.php`
- `api.php`
- `db.php`
- `auth.php`

### Shared UI
- `shared/sidebar.php`
- `shared/mobile-topbar.php`

### Shared CSS
- `assets/css/global.css`
- `assets/css/layout.css`
- `assets/css/components.css`

### Shared JavaScript
- `assets/js/sams.js`
- `assets/js/layout.js`

## Page structure
Each page keeps its own page-specific CSS, JavaScript and backend PHP endpoint, while shared behavior is centralized.

## Development authentication
The package still uses the centralized development setting in `config.php`:

`SAMS_DEV_AUTH_BYPASS = true`

Set it to `false` after the real Applicant login flow stores:

`$_SESSION['applicant_id']`

## Change logs
Read in this order:
1. `CSS_CHANGELOG.md`
2. `HTML_CHANGELOG.md`
3. `PHP_CHANGELOG.md`
4. `JS_CHANGELOG.md`
