# SAMS Backend Conventions: Read Before Building Anything

Last updated: 24 Oct 2026. This replaces the old conventions document. It describes how the code is organised **now**, after the move to the new structure. If the code and this document disagree, fix the document in the same pull request.

---

## 1. The five-minute version

1. Every request enters through **one file**: `src/public/index.php`.
2. A **route table** decides what runs: `app/routes/web.php` for pages, `app/routes/api.php` for JSON.
3. A **controller** checks login, reads input and calls models. It never contains SQL.
4. A **model** holds all SQL (PDO prepared statements) and nothing else.
5. A **view** displays data it is given. It never loads data, checks login or defines menus.
6. All JSON goes through `Response::json()`. All database access goes through `Database::connect()`.
7. Test every route with `curl` before wiring any frontend, and build in small steps.

---

## 2. Hard rules

| Rule | Why |
|---|---|
| No frameworks. PHPUnit is the only external dependency. | Project constraint. Ask the supervisor before adding anything. |
| Every SQL statement is a PDO prepared statement. Never concatenate values into SQL. | Prevents SQL injection. |
| Soft deletes only for students, parents, applications and evaluations. Never `DELETE FROM` in application code. | Audit and legal requirements. |
| API responses always use the envelope `{ success, data, message, errors }`. | The frontend depends on one shape. |
| Passwords use `password_hash()` with Bcrypt cost 12. JWTs use the built-in `hash_hmac`. | No external libraries. |
| Secrets (JWT secret, database password) live in environment variables. Never commit them. | A leaked secret means anyone can forge a login. |
| Escape every value you print in a view with `e()`. | Prevents cross-site scripting. |
| Each student owns a vertical slice: database, model, API, page. | Parallel work with no blocking. |

---

## 3. How a request flows

```
Browser --> Apache --> public/index.php --> Router --> Controller --> Model --> Database
                                                          |
                                      web controller --> View (HTML page)
                                      api controller --> Response (JSON)
```

- URLs starting with `/api/` go through the **API route table**. If no route matches, the request currently falls through to the **legacy router** (`src/api/index.php`). That fall-through disappears when the last legacy route has moved.
- Every other URL goes through the **web route table**.
- Real files (CSS, JS, images) under `public/` are served by Apache directly and never reach PHP.

---

## 4. Folder layout

```
src/
  public/                  the ONLY folder Apache serves
    index.php              single entry point
    .htaccess              sends non-file requests to index.php
    assets/css, assets/js  stylesheets and scripts
  app/
    core/                  plumbing: Router, View, Auth, Jwt, Response, Database
    routes/
      web.php              page routes
      api.php              JSON routes
    controllers/
      web/                 return HTML
      api/                 return JSON
    models/                all SQL
    views/
      layouts/             shared page shell
      pages/               one folder per area: auth, board, ...
  api/                     LEGACY. Do not add to it (see section 10)
  frontend-new/, frontend/ LEGACY reference copies of the old pages
docker/                    Dockerfile and compose
```

Apache serves only `src/public/`. A controller, model, view or config file can never be requested by URL.
layouts, partials and pages each get one folder per role (board/, institution/, platform/), and a role’s files are never shared with another role’s without the team agreeing first.

---

## 5. Naming

| Thing | Convention | Example |
|---|---|---|
| File | Named exactly after its class, case-sensitive | `BoardController.php` |
| Web controller | `<Name>Controller` in `controllers/web/` | `BoardController` |
| API controller | `<Name>ApiController` in `controllers/api/` | `AuthApiController` |
| Model | Singular noun, static methods, in `models/` | `ReviewBoard::findBoardsForMember()` |
| View | lowercase-with-dashes, in `views/pages/<area>/` | `board/my-boards.php` |
| API path | `/api/<resource>/<action>` | `/api/auth/login` |
| Page path | Clean URL, no `.php` | `/official/boards/{id}` |

Why the `Api` suffix: PHP without namespaces cannot hold two classes with the same name, and PHPUnit loads both kinds in one process.

Linux and Docker are case-sensitive. A file that works on your Windows machine with the wrong capitalisation will fail in the container.

---

## 6. Routes

A route is one line: `[method, path, controller class, method name]`.

```php
// app/routes/web.php
return [
    ['GET', '/login',               'AuthController',  'showLogin'],
    ['GET', '/official/boards/{id}', 'BoardController', 'show'],
];
```

- `{id}` matches one URL segment and is passed to the controller method in the `$params` array.
- Do not put regex characters (`.`, `(`, `*`) in a route path.
- A path that exists but with the wrong method returns **405**. A path that does not exist returns **404**.
- Only methods listed in a route table can be reached by URL. Helper methods must be `private`.
- Do not add routes by editing `public/index.php`.

---

## 7. Controllers, models and views

### Controller
Checks auth, reads input, calls models, chooses the response. **No SQL.**

```php
public function boards(array $params): void {
    $user = Auth::requireRole('board_member');   // redirects to /login if not logged in
    // ...call models, then:
    View::render('board/my-boards', ['title' => 'My Boards', 'heading' => 'My Boards']);
}
```

### Model
Static methods, one job each, prepared statements only. Models never echo, redirect or touch HTML.

```php
public static function findById(int $id): ?array {
    $stmt = Database::connect()->prepare('SELECT ... WHERE id = :id AND is_deleted = FALSE');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}
```

### View
Plain PHP that prints the data it was given. Always escape with `e()`.

```php
<h1><?= e($heading) ?></h1>
```

- The first argument of `View::render()` must be a string written in controller code. Never pass anything from the URL or request body into it.
- A page passes `'styles' => [...]` and `'scripts' => [...]` (lists of `/assets/...` paths) to the layout. Order matters: list a dependency before the script that uses it.
- Do not define menus, the logged-in user, or data loading inside a view.

---

## 8. Authentication

The login endpoint sets an httpOnly cookie named `auth_token` holding a JWT (HS256, 1 hour). It contains `sub` (user id), `roles` and sometimes `institutionId`.

| Role | Meaning |
|---|---|
| `applicant` | Parent or guardian applying |
| `board_member` | Reviews applications in a session |
| `institution_admin` | Manages one institution |
| `platform_admin` | Manages global configuration |

| Where | Call | When the check fails |
|---|---|---|
| Page controller | `Auth::requireRole('board_member')` | Redirects to `/login` (no login) or plain 403 (wrong role) |
| API controller | `Auth::requireApiRole(['board_member', ...])` | JSON 401 or 403 |

Rules:

- **Always check the role, not just that someone is logged in.** A token for one role must never reach another role's data. Two of the old routes failed this and let an applicant edit an official's account.
- Check **ownership** too. Being a board member does not mean you belong to every board.
- Never use the API guard on pages or the page guard on the API.
- Cookies are sent with `secure => false` for local development. This must become `true` before any deployment over HTTPS.

---

## 9. Building something new, in small steps

Do not write a whole controller in one go. Add one thing, test it, then add the next.

### A new page
1. Add the route and a controller method that prints plain text. Test with `curl`.
2. Add the view with static content. Test in the browser.
3. Add the auth guard. Test: no cookie gives a redirect, wrong role gives 403.
4. Add the model call and real data. Test against known rows.
5. Add validation and error cases.

### A new API route
1. Add the route and a method that returns `Response::json(200, true, null, 'stub')`. Test with `curl`.
2. Add input validation. Test the bad inputs.
3. Add the auth guard. Test no cookie, wrong role, right role.
4. Add the model call. Test.

### Before you start each step, write down what you expect to see. Then run the test.
If it does not match, stop and find out why before adding more.

### Testing with curl

```bash
# log in and save the cookie
curl -i -c /tmp/jar.txt -X POST localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"nic":"...","password":"...","loginType":"official"}'

# use the cookie
curl -i -b /tmp/jar.txt localhost:8080/api/auth/me
```

- Keep cookie jars in `/tmp`. Never commit `cookies.txt`.
- POST needs `-X POST` and a body. A browser address bar cannot do that, so `curl` is required, not optional.
- Use test accounts. Passwords typed into a shell are saved in its history.

---

## 10. Moving a legacy route into the new structure

The old router `src/api/index.php` still serves routes that have not moved yet. Each person migrates the routes in their own slice. Do it like this:

1. **Add a temporary route** such as `/api/<resource>/<action>-v2` in `app/routes/api.php`, pointing to a new method in an `...ApiController`. The old route keeps working.
2. **Compare old against new** with a `curl` script that sends the same inputs to both and diffs the status, headers and body. Hide the parts that legitimately differ (token value, dates). Every case must say `SAME`. For routes that write data, use different test records for the two sides.
3. **Cut over**: remove `-v2` from the new route. From now on the new route matches first.
4. **Delete the dead block** from `src/api/index.php`, plus any models, middleware or controller files that no other legacy route still uses. Count the legacy blocks before and after so you know exactly what went.
5. **Move the models** the route used from `src/api/models/` to `src/app/models/` with `git mv`, once no legacy block still requires them.

Traps:

- **Never load `app/core/Response.php`, `Jwt.php` or `Auth.php` in `public/index.php` before the legacy fall-through.** The legacy code defines classes with the same names, and PHP stops with "Cannot declare class". Load them inside the controller that needs them.
- A difference found in the comparison is not automatically a bug in the new code. If the old route was wrong (for example, it skipped a role check), fix it, say so in the pull request, and list it as an expected difference.
- Do not edit legacy files for any reason except deleting a block you have just migrated.

---

## 11. Git and review

- One branch per iteration. Commit after each step that passes its test.
- A pull request needs at least one reviewer's approval to merge.
- The pull request description lists: what changed, what you tested (the `curl` commands), and anything you could not test.
- You must be able to explain every line of your controller in your own words. Code you cannot explain is not ready for review.
- Changes to shared files (`Router.php`, `View.php`, `Auth.php`, `public/index.php`, the docker files) are announced to the team before merging, and merged on their own, not mixed into a feature pull request.

### Using an AI assistant
Paste this document as context first. Then ask it to walk you through your specific route in small steps: one step, you predict the result, you test it, then the next. Do not ask for a finished controller in one message.

---

## 12. Temporary things (delete when done)

| Item | Removed when |
|---|---|
| `src/api/` (legacy router, `lib/`, `middleware/`, old controllers) | The last legacy route has moved |
| Duplicate `Response` and `Jwt` classes in `src/api/lib/` | Same |
| `OfficialUser` loaded from `src/api/models/` | The MIS consumer routes have moved |
| `src/frontend/` and `src/frontend-new/` | All pages have moved into `app/views` and `public/assets` |
| Login redirects for applicant, institution admin and platform admin point to pages that do not exist yet | Each role's first page is migrated |
| Board member list stored in `sessionStorage` by `login.js` | Board pages read boards from the server |
| Font Awesome loaded from a CDN on the forgot-password page | Replaced with inline SVG icons (needs supervisor decision) |

## 13. Known issues to fix

- Login responds faster for a NIC that does not exist than for a wrong password, which lets an attacker discover valid NICs.
- `/official/boards/{id}` checks only that the user is a board member, not that they belong to that board.
- The `secure` flag on the auth cookie is `false`.
- Committed secrets in old configuration must be rotated.
- The database is MariaDB 10.11 in the project reference but MySQL 8.4 in `docker-compose.yaml`. The team must pick one.

## 14. Open decisions

| Decision | Status |
|---|---|
| Server-rendered PHP views fit the "no frameworks" rule | Needs supervisor confirmation |
| Layer-first folders (controllers / models / views) | Proposed, in use |
| `app/services/` for workflows that span several models | Create only when needed |