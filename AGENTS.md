# Government Archive

## Project conventions

- Use Laravel 13.x, PHP 8.5.x, and the MySQL connection. Verify the actual database engine and version on the target environment before relying on engine-specific behavior. A local XAMPP installation may provide MariaDB.
- Follow the existing Laravel application layout, including `app/Http/Kernel.php`, `app/Models/`, `app/Services/`, and `routes/`. Reuse the existing archive workflows, institution scopes, middleware, service classes, and test fixtures.
- Preserve the existing Blade, Laravel Mix, Vue 2 and jQuery/DataTables workflow. Keep Dari/Persian RTL layouts, existing translations and Jalali date presentation. Preserve stored date semantics and test mixed RTL/LTR text, numeric IDs and dates, keyboard navigation and accessible form errors.
- The shared archive interface uses local Tabler 1.8.6 design tokens and card styles. Use the rules in `public/css/archive-workspace.css` for shared styling. The existing Bootstrap 3 bundle still handles jQuery widgets and legacy page markup.
- Keep machine-specific configuration and generated outputs out of Git. Use a disposable test environment with synthetic records, and confirm that its database, filesystem, mail and queue settings cannot reach live services before running feature tests.

## Skills for every task

At the start of each task, match all affected areas in the table. Read the corresponding project `SKILL.md` and its relevant references before editing or reviewing. Use multiple skills for work that crosses layers. Use the installed user copy if a project skill is missing. For other tasks, use any available skill that applies to the actual work.

| Task area | Skill |
| --- | --- |
| Laravel PHP, routing, Eloquent, services, jobs, security and backend reviews | [laravel-best-practices](.agents/skills/laravel-best-practices/SKILL.md) |
| Blade, Vue, layouts, forms, tables, multilingual UX and accessibility | [ui-ux-pro-max](.agents/skills/ui-ux-pro-max/SKILL.md) |
| MySQL/MariaDB, migrations, indexes, query plans, locks, transactions and database operations | [mysql-patterns](.agents/skills/mysql-patterns/SKILL.md) |
| Cross-module code navigation, relationship tracing and impact assessment | [archive-graphify](.agents/skills/archive-graphify/SKILL.md) |

## Government records

- Apply the records authority's approved classification, access, retention, legal hold, transfer and disposal policies. Record the policy reference in changes that enforce one. Keep records with an active hold in preservation and block automated disposal if the governing policy is unknown.
- Preserve the received original, a stable record ID, provenance, custody events, timestamps and an approved integrity checksum. Store previews, redacted release copies and OCR as linked derivatives. Verify integrity during ingest, transfer and restore.
- Scope reads and writes to the authorized university or organizational unit and the record's classification. Apply the same checks to list queries, search, autocomplete, counts, reports, thumbnails, file downloads, exports, jobs and API routes.
- Require documented authorization and separation of duties for high-impact operations such as disposal, public release, bulk export, restoration and privilege escalation. Record actor, action, record ID, scope, time, outcome and approval reference. Protect audit logs from modification and restrict access to them.
- Preserve the approved metadata and checksums in transfer manifests. Log delivery and acceptance. Use separated, encrypted backup storage, restricted credentials, tested restores and the agency's recovery objectives.

## Security

- Enforce authorization on the server using Laravel policies, gates or existing scope and middleware conventions. Check authenticated and unauthorized cases, including cross-university access. Require approved MFA for privileged accounts and apply least privilege to service and database accounts.
- Validate input and enforce size limits at the entry point. Bind SQL values, allowlist externally supplied sort/filter fields, keep CSRF protection on session-backed state changes, and escape untrusted output. Protect CSV and spreadsheet exports against formula interpretation and test their row scope.
- Keep originals and restricted derivatives on private storage outside the web root. Authorize every preview and download. Allowlist file types, validate content and size, quarantine and scan uploads before release, and isolate document, image and archive processing with resource limits.
- Protect data with TLS and approved encryption at rest. Keep secrets in approved configuration or a secrets manager. Disable production debug output. Redact credentials, tokens, personal data and document text from logs and error messages.
- Point the Apache or XAMPP virtual host at Laravel's `public/` directory. Verify that the repository root and private storage cannot be served through another document root or alias.
- Keep real records, exports, database dumps, secrets and production logs out of Git, fixtures, Graphify and external services. Inspect the intended diff for sensitive files. If exposure is suspected, report the affected paths without printing values and follow the agency's incident and credential rotation process.
- Check dependency compatibility, maintenance, license, advisories and data access before adding packages. Audit lockfiles in an approved development environment. Use [OWASP ASVS](https://asvs.owasp.org/) for technical verification and the agency's records rules for legal and operational decisions.

## GitHub packages used by the project

GitHub stars below are rounded snapshots from 27 December 2026. Package selection also reflects compatibility and the archive's existing workflows.

| Package | Workflow |
| --- | --- |
| [Spatie Laravel Permission](https://github.com/spatie/laravel-permission) (~13.0k) | Reuse installed role and permission checks alongside record and institution policies. |
| [Spatie Laravel Backup](https://github.com/spatie/laravel-backup) (~6.0k) | Reuse the installed backup integration for approved targets and validate restoration in an isolated environment. |
| [Spatie Laravel Activitylog](https://github.com/spatie/laravel-activitylog) (~5.9k) | Reuse the installed activity logger for approved audit events and minimize logged properties. |
| [Yajra Laravel DataTables](https://github.com/yajra/laravel-datatables) (~4.9k) | Apply authorization scopes to the query before DataTables renders, filters, counts or exports it. |
| [Laravel Pint](https://github.com/laravel/pint) (~3.2k) | Use the development-only formatter on touched PHP paths after reviewing formatting impact. |
| [Graphify](https://github.com/Graphify-Labs/graphify) (~165.3k) | Use the local, source-only workflow below for architecture and impact questions. |

## Graphify

- Use the local graph for cross-module navigation and verify its results against source, especially dynamic routes, Eloquent scopes and authorization. Refresh a missing or stale graph when its source set is relevant to the task.
- On Windows, refresh it with `powershell -NoProfile -File Scripts/Update-ArchiveGraph.ps1`. Query it from the repository root with `graphify query "Where is archive access authorized?"`. Restrict queries to source-level terms.
- Run extraction only through the repository script. Keep `graphify-out/` internal. Do not enable semantic extraction, cloud providers, hosting, background hooks or watchers for this repository.

## Verification

- Run the smallest relevant PHPUnit suite on isolated fixtures, for example `vendor/bin/phpunit --filter ArchiveReviewTest`. Run negative authorization cases whenever code touches institutional boundaries, exports or file access.
- Use `vendor/bin/pint --test path/to/changed.php` to check formatting. Verify frontend changes with the existing asset workflow and a browser when the affected UI can be run safely.
- For database changes, confirm engine and version, inspect query plans on representative synthetic data, and review indexes, locks, data backfill and rollback before rollout. Treat destructive and production operations as explicitly approved changes.
