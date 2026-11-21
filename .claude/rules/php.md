---
paths:
  - "src/**"
  - "tests/**"
  - "config/**"
  - "migrations/**"
---

# PHP (8.5+)

- Modern syntax: constructor promotion, readonly, enums, match, nullsafe, first-class callables, named arguments. No deprecated code.
- PHP attributes everywhere (routing, validation, ORM, security), never annotations.
- `new ClassName()->method()` without parentheses around the `new`.
- No calls between controllers: shared logic goes in a Service. Early returns, no globals.
- **Repository**: DQL only (no native SQL), raw results without a PHP loop (`foreach`, `array_map`).
- Any grouping or indexing that DQL can do is done in DQL (`GROUP BY` + `JSON_AGG`, `INDEX BY`), never in PHP, neither in the Repository nor by moving it into a service or a controller. PHP processing of results is only allowed if DQL cannot do it.
- No PHP merging of data that a Twig template walks through again: expose the raw datasets as distinct component properties and join them in the template.
- Password / secret parameters: `#[SensitiveParameter]`.
