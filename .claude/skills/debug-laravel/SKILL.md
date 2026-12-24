---
name: debug-laravel
description: Diagnose and fix Laravel errors systematically without guessing or masking the root cause. Use for exceptions, broken requests, query problems, and runtime failures.
---

# Debug a Laravel issue

1. Capture the exact error, reproduction steps, route, environment, and expected behavior. Do not request or print secrets.
2. Trace the request path: route -> middleware -> controller -> request validation -> service -> model/database -> view/response.
3. Inspect the relevant stack trace and source lines. Check recent changes and dependency versions.
4. Form the smallest testable hypothesis; verify it before changing code.
5. Fix the root cause rather than hiding the error or adding broad exception handling.
6. Add a regression test where practical.
7. Run the focused test and relevant checks.
8. Report root cause, fix, verification, and any remaining uncertainty.

Never clear production data, run destructive commands, or change production configuration as a debugging shortcut.
