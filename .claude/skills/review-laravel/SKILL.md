---
name: review-laravel
description: Review Laravel changes for correctness, security, maintainability, performance, and test coverage. Use when asked to review code or a diff.
---

# Review Laravel code

Review in priority order:

1. Correctness: business rules, edge cases, race conditions, transactions, and failure handling.
2. Security: authorization, validation, mass assignment, output escaping, file uploads, secrets, and webhook verification.
3. Data integrity: constraints, migration safety, nullable behavior, and rollback implications.
4. Performance: N+1 queries, unnecessary queries, unbounded collections, and expensive synchronous work.
5. Maintainability: layer boundaries, duplication, naming, complexity, and consistency with the codebase.
6. Tests: missing success, failure, permission, and boundary coverage.

Return findings first, ordered by severity, with file and line references when available. Explain impact and a concrete fix. Do not report style preferences as bugs. If no issues are found, state the scope reviewed and remaining testing limitations.
