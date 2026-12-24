---
name: database-change
description: Design and implement safe Laravel schema and data-model changes. Use when changing migrations, Eloquent relationships, indexes, or database constraints.
---

# Database change workflow

1. Inspect the current schema, related migrations, model relationships, and query usage.
2. Clarify expected nullability, uniqueness, deletion behavior, data volume, and compatibility needs.
3. Propose a forward-compatible migration. Never rewrite a migration that may already be deployed.
4. Consider deployment order, backfills, locks, index creation cost, and rollback behavior.
5. Update model relationships, casts, factories, seeders, and tests as needed.
6. Verify migration syntax and relevant tests without targeting production.
7. Explain deployment and backfill steps, including any operational risk.

Do not invent existing column definitions or assume a database engine; inspect project configuration and migrations.
