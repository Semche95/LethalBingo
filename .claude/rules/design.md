# Design

- **DRY across the whole app** (PHP, Twig, TS, CSS): reuse what exists before writing code; never duplicate logic, a value or a style rule. A block that already exists elsewhere is factored out (Service, Twig component, macro, TS helper, CSS class). E.g. confirmation modals through the `ConfirmModal` component.
- **SRP**: a single responsibility per file, module, class and function.
- Before writing code, design the contracts (inputs, outputs, errors), the interfaces and the file tree, present them and wait for the user's validation. Exception: a small fix that adds no file, interface or contract.
- These principles apply to the code being written: they never allow refactoring existing code beyond the request.
