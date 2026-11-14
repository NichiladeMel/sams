# Applicant MVC Migration — Batch 04: My Applications and Details

Base: pushed feature branch `281bda0` (Batch 03). These changes are new incremental commits, NOT a merge into `dev`.

## Migrated
- `/applicant/applications`, `/applicant/applications/{id}` protected MVC pages
- `/api/applicant/applications-v2`, `/api/applicant/applications-v2/{id}` read-only JSON APIs
- `/api/applicant/applications-v2/{id}/document?field_id=N` guarded file view
- List, filters, pagination, details, preference/category/response metadata, print summary
- DB queries kept inside the PDO model; ownership from authenticated Applicant token only

## Deferred to future batches
- Application creation, full edit, withdrawal and action availability endpoints.
- Final UI polish and browser compatibility refinements.

## QA checklist
- Anonymous list/detail/document API -> 401; wrong role -> 403
- Applicant 1 list has owned applications, foreign ID -> 404 without leaking details
- Details response has summary, child, preferences, categories, responses
- Legacy comparison if old endpoints still reachable (parity of meaningful values)
- Check files from src/uploads: own document 200; foreign 404; missing 404; direct uploads URL denied
- Dashboard, Children, Schools API GET -> 200 under same Applicant login
- Browser links, filters, pagination, print, static CSS/JS load

## Important environment limitations
No live MySQL CRUD/GET test or real-browser QA performed in the packaging environment. Run tests in isolated SAMS2 QA containers on port 18082. The QA source snapshot must be synced after installation. Never alter old SAMS DB/volumes. No schema changes.

## Security
No HTML interpolation from API records. SQL placeholders for user IDs. File view checks applicant-child linkage, file path containment, actual MIME and no-store headers. Existing authentication remains unchanged.
