# Student Admission Management System (SAMS)

A web-based system designed to digitize the Grade 01 admission process for government schools in Sri Lanka. 

## Project Context
* **Institution:** University of Colombo School of Computing (UCSC)
* **Course:** CS 2nd Year Group Project
* **Industry Mentor:** Codegen International (Pvt) Ltd.
* **Constraints:** Built entirely using Vanilla PHP and native web technologies (HTML5, CSS3, Vanilla JS) (no frameworks).

---

## Team Setup

### Prerequisites
Install the following before you begin:
- [XAMPP](https://www.apachefriends.org) — includes Apache, PHP 8.2, and MariaDB
- [DBeaver](https://dbeaver.io) — GUI client to inspect and manage the database

### First-Time Setup

**1. Clone the repository**
```bash
git clone https://github.com/NichiladeMel/sams.git
cd sams
```

**2. Start XAMPP**
- Open XAMPP Control Panel
- Start **Apache** and **MySQL**

**3. Set up the database**
- Open DBeaver
- Create a new MariaDB connection:
  - Host: `localhost`
  - Port: `3306`
  - User: `root`
  - Password: *(leave blank)*
- Create a database named `sams`
- Open and run `database/schema.sql` to create all tables
- Open and run `database/dummy_data.sql` to insert test data

**4. Serve the project**
- Copy or symlink the `src/` folder into your XAMPP `htdocs/` directory, or point Apache's document root to `src/`
- Open `http://localhost/sams` in your browser

---

## Folder Structure

```
sams/
├── database/
│   ├── schema.sql          ← All CREATE TABLE statements — source of truth for the DB
│   └── dummy_data.sql      ← Test INSERT statements for local development
│
├── docs/
│   ├── api.yaml            ← OpenAPI 3.0 API specification
│   └── ER_diagram.png      ← Entity-relationship diagram
│
├── src/
│   ├── api/
│   │   ├── index.php       ← Front controller — all API requests enter here
│   │   ├── controllers/    ← One PHP controller file per vertical slice
│   │   └── middleware/     ← JWT authentication and request validation
│   │
│   ├── config/
│   │   └── Database.php    ← PDO connection — do not duplicate this elsewhere
│   │
│   └── frontend/
│       ├── css/            ← Shared stylesheets
│       ├── js/             ← Shared JavaScript (api.js lives here)
│       ├── pages/
│       │   ├── admin/      ← HTML pages for Institution Admin and Platform Admin
│       │   ├── applicant/  ← HTML pages for Applicant
│       │   └── board/      ← HTML pages for Board President and Board Member
│       ├── login.html      ← Single login page for all roles
│       └── index.html      ← Entry point
│
└── tests/                  ← PHPUnit test files
```

---

## Where to Add Your Code

### Frontend (HTML/CSS/JS)

| Your role module | Where your files go |
|---|---|
| Admin pages | `src/frontend/pages/admin/` |
| Applicant pages | `src/frontend/pages/applicant/` |
| Board pages | `src/frontend/pages/board/` |
| Shared styles | `src/frontend/css/` |
| Shared scripts | `src/frontend/js/` |

**Naming convention:** use lowercase, hyphen-separated filenames.
```
pages/applicant/dashboard.html
pages/applicant/apply.html
pages/admin/manage-rounds.html
```

### Backend (PHP)

| What you are building | Where it goes |
|---|---|
| Your controller | `src/api/controllers/YourFeatureController.php` |
| Route registration | `src/api/index.php` — add your route here |
| DB queries | Inside your controller only, using `Database.php` |

---

## Rules Everyone Must Follow

1. **Never push directly to `main`** — all work goes through a feature branch and a pull request
2. **Never modify `schema.sql` without telling the team** — schema changes affect everyone's local database
3. **Never build SQL by string concatenation** — use PDO prepared statements only
4. **Never duplicate the DB connection** — always use `src/config/Database.php`
5. **Soft deletes only** — never use `DELETE FROM` on any table; set `is_deleted = true` instead
6. **All API responses must use the standard envelope:**
```json
{
  "success": true,
  "data": {},
  "message": "",
  "errors": []
}
```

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

# End of day — push your work
git add .
git commit -m "descriptive message of what you did"
git push origin feature/your-feature-name
```

When your feature is working, open a pull request from your branch into `dev`. At least one teammate must review and approve before it merges.

---

## If the Schema Changes

When `schema.sql` is updated by anyone:
1. They announce it to the team
2. Everyone runs the updated `schema.sql` on their local database
3. Drop and recreate the `sams` database in DBeaver if needed to apply changes cleanly