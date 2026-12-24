---
paths:
  - "tests/**/*.php"
  - "app/**/*.php"
  - "routes/**/*.php"
---

# Testing and verification

- Use the test framework and conventions already configured in the repository.
- Add feature tests for HTTP behavior, validation, authorization, and important workflows.
- Add unit tests for isolated business rules when they provide useful coverage.
- Cover success, validation failure, unauthorized access, missing records, and relevant boundary cases.
- Use factories and database testing helpers; do not depend on real customer or production data.
- Mock external services at their boundaries, not the application's own core behavior without reason.
- Run the narrowest relevant test first, then broader tests when practical.
- Report the exact test command and whether it passed, failed, or was not run.
