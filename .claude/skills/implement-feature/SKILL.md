---
name: implement-feature
description: Plan and implement a Laravel feature using the project's MVC plus Service Layer conventions. Use when adding or extending application functionality.
---

# Implement a feature

1. Read the relevant routes, controllers, Form Requests, services, models, policies, Blade views, JavaScript, migrations, and tests.
2. Confirm the user story, actor, permissions, validation rules, and expected success/error behavior. Ask if a critical business rule is unclear.
3. Write a concise implementation plan and list likely files.
4. Implement:
   - route and middleware
   - Form Request validation and authorization
   - controller orchestration
   - service-layer business workflow
   - model relationships/casts and migration only if needed
   - Blade UI and JavaScript interaction
   - tests
5. Reuse existing components and response conventions.
6. Run relevant tests and inspect the diff.
7. Summarize behavior, changed files, tests, and follow-up risks.

Do not introduce a repository layer, package, frontend framework, or broad refactor unless required and justified.
