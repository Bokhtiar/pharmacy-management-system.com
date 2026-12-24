---
paths:
  - "app/Http/**/*.php"
  - "app/Policies/**/*.php"
  - "routes/**/*.php"
  - "resources/views/**/*.blade.php"
---

# Security

- Validate all untrusted input on the server using Form Requests or explicit validators.
- Authorize every protected action with Policies, Gates, or route middleware. Never rely on hiding UI controls.
- Use CSRF protection for state-changing web requests.
- Keep Blade output escaped with `{{ }}`. Use `{!! !!}` only for content that is explicitly trusted and safely sanitized.
- Prevent mass-assignment vulnerabilities with deliberate `$fillable` or `$guarded` configuration.
- Do not expose secrets, stack traces, internal IDs, or sensitive personal data in responses or logs.
- Validate uploaded file size, MIME/type, extension where appropriate, storage location, and access permissions.
- Use secure password handling and Laravel's authentication facilities; never store plaintext passwords.
- Apply rate limiting to login, OTP, password reset, and abuse-prone endpoints when appropriate.
- Treat external API responses and webhook payloads as untrusted. Verify webhook signatures where supported.
