---
paths:
  - "resources/views/**/*.blade.php"
  - "resources/js/**/*.js"
  - "resources/css/**/*.css"
  - "public/**/*.js"
---

# Blade and JavaScript

- Use Blade layouts, components, and partials to reuse meaningful UI patterns.
- Keep business logic on the server; browser-side validation is for user experience, not security.
- Escape output by default and avoid injecting untrusted content into HTML or JavaScript.
- Prefer `data-*` attributes or safely serialized JSON for passing server data to JavaScript.
- Do not concatenate untrusted values into HTML. Prefer `textContent` and safe DOM APIs.
- Use event delegation where it simplifies dynamic UI behavior; avoid duplicate event bindings.
- Handle loading, empty, validation-error, server-error, and success states for interactive features.
- Keep JavaScript modular and aligned with the repository's existing asset pipeline.
- Inspect `package.json` before adding dependencies or assuming Vite scripts.
- Ensure forms remain usable without relying solely on JavaScript where practical.
- Maintain responsive layouts and accessible labels, focus states, and keyboard interaction.
