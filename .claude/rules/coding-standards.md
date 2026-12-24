---
paths:
  - "app/**/*.php"
  - "routes/**/*.php"
  - "database/**/*.php"
  - "tests/**/*.php"
---

# PHP and Laravel coding standards

- Follow PSR-12 and the conventions of the installed Laravel version.
- Prefer strict, clear types, return types, small methods, descriptive names, and early returns.
- Follow SOLID and DRY pragmatically; readability is more important than abstracting every repetition.
- Use dependency injection instead of manually constructing complex dependencies.
- Prefer framework helpers and APIs already used by the project.
- Avoid magic strings for repeated domain values; use enums or constants when they improve clarity.
- Avoid `env()` outside configuration files. Read values through `config()`.
- Do not suppress exceptions or use broad catch blocks without a deliberate recovery/logging strategy.
- Remove temporary debugging statements and unused imports before finishing.
