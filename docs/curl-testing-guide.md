# Testing API routes with curl

Per `backend_convensions.md` rule 7: every route must be proven correct with curl before any frontend gets wired to it. This is a guide to constructing those curl commands yourself, not a list of commands to copy-paste.

The local backend runs via Docker at `http://localhost:8080` (see `docker/docker-compose.yaml` — `8080:80` maps to the container's Apache on port 80).

## Shell note

Use **Git Bash** (or WSL) for these examples, not PowerShell's `curl` alias (which is actually `Invoke-WebRequest` and doesn't understand curl flags). If you must use PowerShell, call `curl.exe` explicitly and use `` ` `` for line continuation instead of `\`, plus `\"` to escape quotes inside `-d '...'` (single quotes in PowerShell don't fully protect embedded `"` the way they do in bash).

## The shape of a curl command

```
curl.exe [flags] <url>
```

| Flag | Purpose |
|---|---|
| `-X <METHOD>` | HTTP method — `GET`, `POST`, etc. (default is GET if omitted) |
| `-H "Header: value"` | Add a request header, e.g. `Content-Type: application/json` |
| `-d '<json>'` | Request body (also forces method to POST if `-X` isn't given) |
| `-c /tmp/jar.txt` | Save cookies the server sets (use on `login`) |
| `-b /tmp/jar.txt` | Send saved cookies back (use on anything auth-protected) |
| `-i` | Show response headers too (useful to see the status code) |
| `-s` | Silent — hides the progress meter, keeps output clean |

## Step 1 — log in and capture the cookie

The `auth_token` is set via `Set-Cookie` on login, so you need `-c` to save it:

```bash
curl.exe -X POST http://localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"loginType":"official","nic":"<official NIC>","password":"<their password>"}' \
  -c /tmp/jar.txt -i
```

In bash, single-quoted `-d '...'` is fully literal — no need to escape the JSON's inner `"` characters. Keep the whole command on one logical line (or use `\` continuations) so a stray newline doesn't corrupt the JSON body.

Check `/tmp/jar.txt` afterward — it should contain a line with `auth_token`. A cookie jar holds a live session secret, so keep it in `/tmp` and never commit it (`cookies.txt` is also gitignored as a backstop).

The login body needs `nic`, `password` and `loginType` (`official` or `applicant`). Without them you get a 400. Seed accounts are listed in the comment under the `official_user` insert in `database/seed.sql` (for example NIC `198533344556`, a board president).

## Step 2 — hit an auth-protected endpoint

```bash
curl.exe -X POST http://localhost:8080/api/mis-consumer/create \
  -H "Content-Type: application/json" \
  -d '{"webhook_url":"https://example.com/hook"}' \
  -b /tmp/jar.txt -i
```

Swap `-b /tmp/jar.txt` in wherever the route needs a logged-in user. Drop it entirely to deliberately test the "not logged in → 401" case.

## Step 3 — GET requests (no body needed)

```bash
curl.exe http://localhost:8080/api/mis-consumer/list -b /tmp/jar.txt -i
```

`GET` is curl's default, so `-X GET` is optional.

## Reading the result

With `-i`, the first line is the status (`HTTP/1.1 201 Created`, `HTTP/1.1 403 Forbidden`, etc.) — check that against what you predicted *before* looking at the JSON body. The habit worth building: predict the status code for the case under test, run the curl, then confirm the prediction. Don't assume a route works because the code "looks right" (`backend_convensions.md` rule 7).

## Useful cases to always test per route

- No cookie at all → expect 401 for any auth-protected route.
- Cookie for the wrong role (e.g. an applicant hitting an institution_admin-only route) → expect 403.
- Cookie for the correct role, valid input → expect success (200/201).
- Cookie for the correct role, but acting on another institution's record (e.g. revoking someone else's `mis_id`) → expect 404, not a leak of "found but not yours."
- Missing/invalid required fields → expect 422 with a populated `errors` object.
- Wrong HTTP method on a route (e.g. `GET` on a `POST`-only route) → expect 405.