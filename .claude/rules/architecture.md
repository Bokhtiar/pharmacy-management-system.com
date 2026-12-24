---
paths:
  - "app/Http/Controllers/**/*.php"
  - "app/Services/**/*.php"
  - "app/Actions/**/*.php"
  - "app/Models/**/*.php"
---

# Architecture and application layers

- Keep controllers focused on HTTP orchestration: authorize, validate, call the appropriate service, and return a response.
- Put multi-step business workflows and reusable business rules in `app/Services`.
- A service should not return HTTP responses, redirect, or depend on session/request globals.
- Keep Eloquent models focused on persistence, relationships, casts, scopes, and model-level behavior.
- Do not add repositories by default. Use one only when the project has a real persistence abstraction requirement or multiple data sources.
- Avoid fat services: split cohesive workflows when a service becomes difficult to understand or test.
- Use transactions around operations that must succeed or fail as one unit.
- Use events/jobs for decoupling or asynchronous work only when there is a concrete benefit.
- Follow existing namespaces and naming conventions.
