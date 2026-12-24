# Reusable Claude Code rules for Laravel 13

A production-oriented starting point for Laravel 13 projects using MVC + Service Layer and Blade + JavaScript.

## Install

Copy `CLAUDE.md` and the `.claude/` directory into the root of your Laravel repository.

```bash
cp -R CLAUDE.md .claude /path/to/your-laravel-project/
```

If the destination already contains `.claude/` or `CLAUDE.md`, merge the files rather than overwriting existing project-specific instructions.

## Run the pharmacy application

```bash
docker compose up -d --build
```

On the first start this installs the packages, creates `.env` and runs the migrations. Then set `ADMIN_EMAIL`, `ADMIN_PHONE` and `ADMIN_PASSWORD` (at least 8 characters) in `.env` and create the default data:

```bash
docker compose exec -u www-data app php artisan db:seed
```

- Application: http://localhost:1300
- phpMyAdmin: http://localhost:1301
- Tests: `docker compose exec -u www-data app php artisan test`

The `scheduler` container marks expired batches every hour and makes the daily backup at the time set in Shop settings. Backups are saved in `storage/app/private/backups`; uploaded logos, prescriptions and receipts in `storage/app` are not part of them.

After an update, run `docker compose up -d --build`, then `docker compose exec -u www-data app php artisan migrate` and `db:seed` again. Seeding only adds what is missing.

## Contents

- `CLAUDE.md`: project-wide instructions and workflow.
- `.claude/rules/*.md`: scoped rules automatically relevant to matching file paths.
- `.claude/skills/*/SKILL.md`: reusable task workflows Claude can invoke when relevant.

## Customize before production use

1. Confirm the installed Laravel/PHP versions and update project defaults if needed.
2. Add your actual module/domain conventions and naming patterns.
3. Document your real test, lint, format, and build commands.
4. Add project-specific authorization, tenancy, audit, payment, and data-retention requirements.
5. Review any existing instructions before merging.

## Suggested first prompt

> Inspect this repository and compare its current structure with the Laravel development rules. Do not modify files. Report mismatches, missing conventions, and recommended project-specific additions.

## Important

These instructions guide Claude; they do not replace code review, automated tests, security review, deployment controls, or environment permissions. Keep secrets out of prompts and repository instruction files.
