---
paths:
  - "routes/api.php"
  - "app/Http/Controllers/Api/**/*.php"
  - "app/Http/Resources/**/*.php"
  - "app/Http/Requests/Api/**/*.php"
---

# API conventions

- Inspect existing API routes and response contracts before changing them.
- Use API Resources for consistent serialization when the project uses them.
- Keep validation and authorization consistent with web workflows.
- Use appropriate HTTP status codes and stable, documented response shapes.
- Do not expose internal model fields by serializing models blindly.
- Paginate collection endpoints and validate pagination/filter inputs.
- Version public APIs when a breaking change is required; do not silently break existing clients.
- Make retryable write operations idempotent where the domain requires it.
- Do not add API endpoints when the requested feature is only a Blade web workflow.
