---
paths:
  - "src/**"
  - "tests/**"
  - "config/**"
  - "composer.json"
---

# Symfony

- New feature through `composer require` (the Flex recipe registers the bundle and its config): never a hand-written `bundles.php` or bundle config.
- Autowiring and autoconfiguration; special cases in the class (`#[Autowire]`, `#[Target]`), `services.yaml` as a last resort.
- Use the framework for what it already does: Form for forms, Validator for validation, Security (voters) for access control, Twig `path()` / `url()` rather than hard-coded URLs. Before writing infrastructure (locks, queues, caches, HTTP clients, mailers, schedulers) or adding a third-party library, check whether a Symfony component covers it.
- Controllers extend `AbstractController`, stay thin and delegate to services.
- Request data through `#[MapRequestPayload]` / `#[MapQueryString]`, no manual `json_decode()`.
- No `readonly` service likely to become `lazy: true` (a lazy proxy cannot extend a `readonly` class).
- Mutual exclusion (concurrent actions on the same data) through `symfony/lock` (`LockFactory`), never a home-made flag or lock file.
- On error, read `var/log/dev.log` and the profiler (`/_profiler`) before changing the code.
- `make:*` with all arguments and `--no-interaction` (otherwise the command stops).
- Verify rather than assume: `debug:router`, `debug:container`, `debug:autowiring`, `debug:config`, `config:dump-reference`, the source in `vendor/`, and the docs of the installed version.
