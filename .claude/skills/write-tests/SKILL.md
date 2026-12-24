---
name: write-tests
description: Add meaningful Laravel tests for a feature, bug fix, or existing behavior. Use when creating or improving automated test coverage.
---

# Write Laravel tests

1. Inspect the current test base classes, factories, database setup, and naming conventions.
2. Identify observable behavior rather than testing implementation details.
3. Cover the happy path and important negative paths: invalid input, unauthorized actor, missing resource, and boundary values.
4. Use factories and isolated test data. Fake queues, mail, notifications, storage, or HTTP only at appropriate boundaries.
5. Assert database state and externally observable responses where relevant.
6. Run the focused test, then related tests if practical.
7. Report exact commands and outcomes. Never claim unrun tests passed.
