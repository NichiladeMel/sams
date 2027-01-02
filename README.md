# Student Admission Management System (SAMS)

A web-based system designed to digitize the Grade 01 admission process for government schools in Sri Lanka.

## Project Context
* **Institution:** University of Colombo School of Computing (UCSC)
* **Course:** CS 2nd Year Group Project
* **Industry Mentor:** Codegen International (Pvt) Ltd.
* **Constraints:** Built entirely with plain PHP and native web technologies (HTML5, CSS3, vanilla JavaScript). No frameworks. PHPUnit is the only external dependency.

---

## Team Setup

### Prerequisites
Install the following before you begin:
- [Docker Desktop](https://www.docker.com/products/docker-desktop/): runs the PHP/Apache and MySQL containers
- [Git for Windows](https://git-scm.com/download/win): includes **Git Bash**, which you should use for every command in this repo (and for `curl`, not PowerShell)
- [DBeaver](https://dbeaver.io): GUI client to inspect and manage the database

### First-Time Setup

**1. Clone the repository**
```bash
git clone https://github.com/NichiladeMel/sams.git
cd sams
```

**2. Start the containers**
```bash
cd docker
docker compose up -d --build
```
This starts two containers: `sams_php` (PHP 8.2 + Apache, served on port **8080**) and `sams_mysql` (MySQL 8.4, on port **3306**). The empty `sams` database is created automatically. Earlier project documents said MariaDB 10.11; the team has not yet decided between MariaDB and MySQL (see `docs/backend_convensions.md` section 13), so write SQL that runs on both.

**3. Set up the database**
- Open DBeaver and create a new MySQL connection:
  - Host: `localhost`
  - Port: `3306`
  - Database: `sams`
  - User: `sams`
  - Password: `sams`
- Open and run `database/schema.sql` to create all tables
- Open and run `database/seed.sql` to insert test data

**4. Open the app**

Go to `http://localhost:8080/login`.

There is no `/sams` in the URL and no XAMPP involved. Apache serves only `src/public/`, so nothing else in `src/` can be reached by a URL.

### Day-to-day commands
Run these from the `docker/` folder:

| Task | Command |
|---|---|
| Start | `docker compose up -d` |
| Stop | `docker compose down` |
| Rebuild after a Dockerfile change | `docker compose up -d --build` |
| See PHP errors and the access log | `docker logs sams_php --tail 20` |

Code changes under `src/` show up immediately. You do not need to restart anything.

### Test accounts
`seed.sql` creates five official accounts (two admins, three board members). Their passwords are listed in a comment under the `official_user` insert, for example `MaliniPass123` for Malini Gunawardena (NIC `198533344556`), the president of Board A. These are for local development only. Applicant accounts have no password comment, so to give any account a password you know:
```bash
docker exec sams_php php -r 'echo password_hash("YourPassword1", PASSWORD_BCRYPT, ["cost" => 12]);'
```
Copy the output into that account's `password_hash` column in DBeaver. Use test accounts only, never a teammate's.

### Common problems

| Symptom | Likely cause and check |
|---|---|
| `403 Forbidden` on every page | The container cannot see your code. Run `MSYS_NO_PATHCONV=1 docker exec sams_php ls /var/www/sams`. It should list `app`, `public` and so on. If it is empty, the volume path in `docker-compose.yaml` is wrong |
| Page shows a PHP `Parse error` | A syntax error in a file you just edited. Run `docker exec sams_php php -l /var/www/sams/<path to file>` |
| Everything returns `404` | Check that `src/public/index.php` and `src/public/.htaccess` exist |
| Git Bash rewrites `/var/www/...` paths | Put `MSYS_NO_PATHCONV=1` in front of the `docker exec` command |
| `curl` complains about `-X` or `-H`, or mentions `Invoke-WebRequest` | You are in PowerShell, where `curl` is an alias for something else. Use Git Bash |
| Cannot connect to the database from DBeaver | Check `docker ps` shows `sams_mysql` as running, and that nothing else is using port 3306 |

---

## How a Request Flows

```
Browser --> Apache --> src/public/index.php --> Router --> Controller --> Model --> Database
                                                              |
                                          web controller --> View (HTML page)
                                          api controller --> Response (JSON)
```

- **Page URLs** (for example `/board/dashboard`) go through the web route table. A page URL is prefixed by role: `/board/...`, and later `/institution/...` and `/platform/...`.
- **`/api/...` URLs** go through the API route table, and return JSON.
- Real files (CSS, JS, images) are served by Apache directly.

Read `docs/backend_convensions.md` before you write any code. It explains each layer, the naming rules, and how to build things in small tested steps.

---

## Folder Structure

```
sams/
├── database/
│   ├── schema.sql          ← All CREATE TABLE statements. Source of truth for the DB
│   ├── seed.sql            ← Test INSERT statements for local development
│   └── sams.graphml        ← Editable ER diagram source
│
├── docker/
│   ├── Dockerfile          ← PHP 8.2 + Apache, document root set to src/public
│   └── docker-compose.yaml ← The PHP and MySQL containers
│
├── docs/
│   ├── backend_convensions.md  ← Read this first
│   ├── curl-testing-guide.md   ← How to test routes with curl
│   └── sams_ER_v2.png          ← Entity-relationship diagram
│
├── src/
│   ├── public/             ← The ONLY folder Apache serves
│   │   ├── index.php       ← Single entry point for every request
│   │   ├── .htaccess       ← Sends any non-file request to index.php
│   │   └── assets/         ← css/ and js/ (organised by area, e.g. css/board/)
│   │
│   ├── app/
│   │   ├── core/           ← Router, View, Auth, Jwt, Response, Database
│   │   ├── routes/
│   │   │   ├── web.php     ← Page routes
│   │   │   └── api.php     ← JSON routes
│   │   ├── controllers/
│   │   │   ├── web/        ← Return HTML (one controller per role, e.g. BoardController)
│   │   │   └── api/        ← Return JSON (e.g. AuthApiController)
│   │   ├── models/         ← All SQL lives here
│   │   ├── mock/           ← TEMPORARY mock data for the board pages, deleted as models replace it
│   │   └── views/
│   │       ├── layouts/    ← One page shell per role (board.php)
│   │       ├── partials/   ← Reusable pieces, one folder per role
│   │       └── pages/      ← The pages themselves, one folder per role
│   │
│   ├── api/                ← LEGACY: the old API router. Do not add to it
│   └── (frontend/ and frontend-new/ were removed on dev; they still exist on main until dev is merged)
│
├── tests/                  ← PHPUnit test files
├── NOTES.md                ← Team decisions and meeting notes
└── CODEOWNERS
```

---

## Where to Add Your Code

### A new page

| What | Where |
|---|---|
| The route | `src/app/routes/web.php` |
| The controller | `src/app/controllers/web/<Role>Controller.php` |
| The view | `src/app/views/pages/<role>/<page-name>.php` |
| Role-specific pieces (sidebar, header) | `src/app/views/partials/<role>/` |
| The role's page shell | `src/app/views/layouts/<role>.php` |
| CSS and JS | `src/public/assets/css/<role>/` and `src/public/assets/js/<role>/` |

### A new API route

| What | Where |
|---|---|
| The route | `src/app/routes/api.php` |
| The controller | `src/app/controllers/api/<Name>ApiController.php` |
| SQL | `src/app/models/<Name>.php`. Controllers never contain SQL |

### Naming
- Files are named exactly after their class, with matching capitalisation (Linux is case-sensitive): `BoardController.php`
- Views, CSS and JS files use lowercase with hyphens: `my-boards.php`
- Page URLs have no `.php`: `/board/boards`

---

## Rules Everyone Must Follow

1. **Never push directly to `main`.** All work goes through a feature branch and a pull request
2. **Never modify `schema.sql` without telling the team.** Schema changes affect everyone's local database
3. **Never build SQL by string concatenation.** Use PDO prepared statements only
4. **Never duplicate the DB connection.** Always use `Database::connect()` from `src/app/core/Database.php`
5. **Soft deletes only.** Never use `DELETE FROM` in application code. Set `is_deleted = true` instead
6. **All API responses use the standard envelope, through `Response::json()`:**
```json
{
  "success": true,
  "data": {},
  "message": "",
  "errors": []
}
```
7. **Test every route with `curl` before wiring any frontend.** Build in small steps and test after each one
8. **Check the role on every guarded route**, and check ownership where it matters. Being logged in is not enough
9. **Escape every value you print in a view** with `e()`
10. **Never commit secrets.** No passwords, JWT secrets or cookie files in git. Keep cookie jars in `/tmp`, not in the repo
11. **Do not edit the legacy folders** (`src/api/`, and `src/frontend/`, `src/frontend-new/` while they still exist on `main`) except to delete a block you have just migrated

---

## Branching Strategy

```
main          ← stable code only, never push here directly
└── dev       ← integration branch, merge your feature here when it works
    ├── feature/your-feature-name   ← your working branch
```

**Daily workflow:**
```bash
# Start your day
git checkout feature/your-feature-name
git pull origin dev

# End of day: push your work
git add .
git commit -m "descriptive message of what you did"
git push origin feature/your-feature-name
```

When your feature is working, open a pull request from your branch into `dev`. At least one teammate must review and approve before it merges. The pull request description lists what changed, the `curl` commands you tested with, and anything you could not test.

Changes to shared files (`Router.php`, `View.php`, `Auth.php`, `public/index.php`, the Docker files) are announced to the team first and merged on their own, not mixed into a feature pull request.

---

## If the Schema Changes

When `schema.sql` is updated by anyone:
1. They announce it to the team
2. Everyone runs the updated `schema.sql` on their local database
3. If it will not apply cleanly, recreate the database. **This deletes all local data**, so only do it on your own machine:
```bash
cd docker
docker compose down -v
docker compose up -d --build
```
Then run `schema.sql` and `seed.sql` again.

---

## Migration Status

The project is being moved from the old structure (`src/api/` and `src/frontend*/`) to the structure above, one route or page at a time. See section 10 of `docs/backend_convensions.md` for how to move one.

| Area | Status |
|---|---|
| Auth API: register, login, logout, me, update-profile, change-password | Moved to `app/` |
| Login, register and forgot-password pages | Moved |
| Board member pages: dashboard, My Boards, board detail, sessions, session workspace, notifications | Built and routed, but every page shows mock data (`app/mock/` and arrays inside `BoardController`). Real data replaces it one CRUD at a time |
| Board member settings and help | Placeholders only |
| Board member and board president backend (sessions, verification, sign-off) | Not started |
| Institution admin pages | Moved into `app/` on this branch |
| Applicant, platform admin pages | Not moved into `app/` on this branch. `views/pages/platform-admin/` holds a dashboard view with no route yet. Check each owner's feature branch |
| Applicant, MIS consumer, webhook, enrollment, public API routes | Not moved (still served by `src/api/`) |
| Distance visualizer (map-assisted displacement entry, `round_field_settings`) | Board writer and institution admin sides built. Not yet built: a platform-admin-configurable field type that asks the applicant to submit exact `house_lat`/`house_lng` directly while filling out the application, instead of relying on geocoding + a writer placing the pin. |

Run these files in the `sams` MySQL database in this order:

1. `database/schema.sql`
2. `database/stage_pipeline_and_list_generation.sql`
3. `database/interview_scheduling.sql`
4. `database/seed.sql`

---

## Before Shipping

Things that only work because this is local development, and must be replaced before this goes to production:

| What | Where | Why it must change |
|---|---|---|
| Map geocoding uses the public OSM Nominatim instance | `src/public/assets/js/shared/distance-map.js` (the `geocode()` function, used by the institution-profile "pin school location" picker and the board-writer distance map) | Nominatim's public instance is rate-limited to ~1 request/second and its usage policy forbids production-scale traffic. It's only used as a starting guess for where to drop a pin — the person placing the pin always confirms/adjusts it by hand — but at real usage volume it will start failing requests. Swap for a paid geocoder (Google, Mapbox) or a self-hosted Nominatim instance before launch. |
| Outgoing email goes through a Mailtrap sandbox | `docker/docker-compose.yaml` (`SMTP_HOST: sandbox.smtp.mailtrap.io`) and `docker/.env.example` (`MAILTRAP_SMTP_USER`/`MAILTRAP_SMTP_PASS`) | Mailtrap's sandbox captures mail for local testing instead of actually delivering it — applicants and officials never receive real emails. Point `SMTP_HOST`/credentials at a production mail provider before launch. |
