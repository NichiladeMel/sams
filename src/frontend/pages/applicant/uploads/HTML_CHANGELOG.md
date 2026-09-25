# SAMS HTML/PHP Refactor Change Log

## Goal
Remove repeated Applicant Portal HTML while preserving the current page content, IDs, JavaScript hooks and page-specific behavior.

## New shared files

### `config.php`
Defines:
- `BASE_URL = '/sams_applicant'` for browser URLs.
- `ROOT_PATH = __DIR__` for PHP `require` / `include`.

### `shared/sidebar.php`
One Applicant sidebar is now used by:
- Dashboard
- Applications
- Create Application
- Children
- Appeals
- Notifications
- Profile

The page supplies `$activePage`, so only the correct navigation item receives `active`.

### `shared/mobile-topbar.php`
The simple mobile SAMS topbar is shared by:
- Applications
- Create Application
- Children
- Appeals
- Notifications
- Profile

Dashboard does **not** use this partial because Dashboard already has a richer desktop topbar with notification/profile controls.

## HTML pages converted to PHP entry pages
- `Dashboard/dashboard.html` -> `Dashboard/index.php`
- `Applications/application.html` -> `Applications/index.php`
- `Applications/view-application/view-application.html` -> `Applications/view-application/index.php`
- `create-application/create-application.html` -> `create-application/index.php`
- `children/children.html` -> `children/index.php`
- `appeals/appeal.html` -> `appeals/index.php`
- `notifications/notifications.html` -> `notifications/index.php`
- `profile/profile.html` -> `profile/index.php`
- `Landing/landing.html` -> `Landing/index.php`

This was required because normal `.html` files cannot execute PHP `require` statements in a default XAMPP setup.

## CSS loading
Applicant pages now load in this order:
1. `/assets/css/global.css`
2. `/assets/css/layout.css`
3. `/assets/css/components.css`
4. page-specific CSS

Landing loads the same shared CSS foundation and then `landing.css`.

View Application loads:
1. `global.css`
2. `components.css`
3. `view-application.css`

## Route/path changes
Known SAMS page links now use `BASE_URL` and exact project folder names:
- `/Dashboard/`
- `/Applications/`
- `/children/`
- `/appeals/`
- `/notifications/`
- `/profile/`
- `/create-application/`

This avoids the old links such as `/dashboard`, which pointed to the web-server root rather than `/sams_applicant/...` on a default XAMPP setup.

Dashboard's old `/add-child` quick-action target did not correspond to a supplied page, so it now opens the `children/` page.

## Preserved intentionally
- Existing page IDs used by JavaScript were preserved.
- Existing modal/form `onclick` / `onsubmit` hooks were preserved.
- Existing `.step`, `.summary-card`, and other current class names were preserved in this HTML pass so existing JavaScript is not accidentally broken.
- Dashboard's richer topbar remains Dashboard-specific.
- View Application remains a standalone/lightweight document page rather than using the Applicant sidebar.
- Landing remains a public-page layout and does not use the Applicant sidebar.
- Existing `/login`, `/signup`, and `/logout` routes were not invented or redirected because the supplied HTML set did not include those page implementations.

## Important migration rule
Do not keep both the old `.html` entry page and the new `index.php` as competing entry points in production navigation.
Use the new folder `index.php` files as the page entries, while retaining the existing JavaScript and backend PHP endpoint files beside them.

## Next compatible refactor
The next safe step is the JavaScript layer:
- extract the duplicated mobile-sidebar JavaScript,
- centralize `BASE_URL` for JS routes,
- fix page-specific hard-coded paths,
- then remove obsolete mobile-navigation functions from page JS files.
