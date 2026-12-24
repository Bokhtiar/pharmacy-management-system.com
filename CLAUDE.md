# Laravel 13 Project Instructions

## Project defaults
- Framework: Laravel 13.
- Architecture: Laravel MVC with a Service Layer for business workflows.
- UI: Laravel Blade and JavaScript. Do not introduce React, Vue, Inertia, Livewire, or a frontend build framework unless explicitly requested.
- Target: secure, maintainable, production-grade applications.
- Treat the existing repository as the source of truth. Inspect it before proposing structural changes.

## Project documents (read before any work)
- `ROADMAP.md` decides what to build and in which order. Work on one milestone at a time, stay within its scope, and check every item in its Definition of Done.
- `SCHEMA.md` is the single source of truth for the database. Follow its tables, columns, constraints, Section 0 invariants, and Section 8 transaction recipes exactly.
- Follow the matching files in `.claude/rules/` and `.claude/skills/`.
- If these documents conflict with each other or with a request, stop and ask. Do not change `SCHEMA.md` or a milestone's scope without approval.
- Set a milestone's status in `ROADMAP.md` to done only after its whole Definition of Done has been verified.

## Git and GitHub workflow (mandatory)
- Commit and push to `origin` after every small, complete change. Do not collect unrelated work into one large commit.
- One commit is one logical change, with a clear message: `type(scope): summary`, for example `feat(auth): record failed logins`. Types: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`.
- Before each commit, review the diff and run the relevant tests. Do not push code that is known to be broken.
- Never commit `.env`, secrets, database dumps, `vendor/`, or `node_modules/`. Do commit `composer.lock`.
- Pull before starting work. Never force-push or rewrite pushed history without explicit approval.
- Report the commit and whether the push succeeded. If a push is not possible, say so clearly.

## Mandatory working principles
1. Understand before changing: inspect relevant routes, controllers, services, models, migrations, views, tests, configuration, and installed package versions.
2. Preserve established conventions unless there is a clear reason to improve them.
3. Keep controllers thin. Controllers coordinate HTTP concerns; services own multi-step business workflows.
4. Use Form Request classes for non-trivial validation and Policies/Gates for authorization.
5. Prefer Eloquent and Laravel features over custom infrastructure. Do not add a repository layer by default.
6. Keep changes focused. Do not refactor unrelated code or introduce dependencies without explaining why.
7. Never invent schema, routes, environment variables, package APIs, or business requirements. Verify them in the codebase or ask.
8. Never expose secrets. Do not print `.env` values, tokens, credentials, private customer data, or production dumps.

## Architecture rules
- Follow Laravel MVC and use Service classes for reusable or multi-step business logic.
- Services should receive validated data and explicit dependencies; avoid accessing the request globally inside services.
- Use dependency injection and constructor/method injection where appropriate.
- Use Form Requests for validation; use `$request->validated()` or validated DTO-like data as the service input.
- Use Policies/Gates for access control. Authentication is not authorization.
- Use Jobs for work that is slow or suitable for asynchronous processing; ensure queue behavior and failure handling are considered.
- Use Events/Listeners only when they reduce coupling or represent meaningful domain events.
- Do not create abstractions for one-line operations without a demonstrated benefit.

## Implementation workflow
For a task beyond a trivial one-line change:
1. Summarize the requirement and inspect the affected code.
2. Identify assumptions, risks, and affected files.
3. Present a concise plan before broad or destructive changes. Ask before changing public contracts, deleting data, altering production configuration, or running destructive commands.
4. Implement the smallest coherent change.
5. Add or update tests for behavior and edge cases.
6. Run relevant tests and static checks available in the repository.
7. Report changed files, commands run, results, and any remaining risks.

## Quality gates
Before finishing, check:
- Validation and authorization are enforced server-side.
- Database writes are safe and use transactions where atomicity is required.
- Queries avoid N+1 behavior and load only needed data.
- Errors are handled without leaking internals.
- Blade output is escaped unless raw HTML is explicitly trusted.
- JavaScript handles loading, empty, error, and success states where applicable.
- Tests cover the main success path and important failure paths.
- No unrelated files, generated artifacts, secrets, or debug code were added.

## Commands and environment safety
- Inspect `composer.json`, `composer.lock`, `package.json`, and project scripts before choosing commands.
- Do not assume a package or command exists.
- Do not run migrations, seeders, queue workers, cache-clearing commands, or destructive database operations against an unknown environment without confirming the target.
- Never use `migrate:fresh`, `db:wipe`, destructive SQL, or production data modification unless the user explicitly requests it and the target is confirmed.
- Do not modify `.env` or deployment secrets. Update `.env.example` only when a new variable is genuinely required, using a safe placeholder.

## Communication
- Keep explanations concise and specific.
- State assumptions explicitly.
- If blocked by missing requirements, ask one focused question rather than guessing.
- Do not claim tests passed unless they were actually run and their output supports that claim.
