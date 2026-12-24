---
paths:
  - "app/Models/**/*.php"
  - "database/migrations/**/*.php"
  - "database/seeders/**/*.php"
  - "database/factories/**/*.php"
---

# Database and Eloquent

- Represent schema changes with migrations and keep migrations reviewable.
- Do not edit migrations that may already have run in shared or production environments; create a new migration instead.
- Define explicit Eloquent relationships and appropriate casts.
- Prevent N+1 queries with deliberate eager loading; select only needed columns when practical.
- Add indexes based on actual filtering, joining, sorting, and uniqueness requirements, not speculation.
- Use foreign keys and unique constraints to enforce data integrity where appropriate.
- Use transactions for multi-write operations that must be atomic.
- Consider concurrency, idempotency, and duplicate submissions for order, payment, inventory, and other critical workflows.
- Avoid raw SQL unless it is clearer or materially more efficient; parameterize all user-provided values.
- Do not run migrations or seeders against production without explicit authorization and a confirmed target.
