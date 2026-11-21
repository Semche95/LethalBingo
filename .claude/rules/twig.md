---
paths:
  - "templates/**"
  - "src/Twig/**"
  - "src/Form/**"
---

# Twig

- No `style="..."`: Bootstrap/Tabler classes or dedicated classes in `assets/styles/`.
- Shared macros from `macros.html.twig`; Live Component templates in `templates/components/`.
- `form_*` functions rather than hand-written fields.
- **Forms (Auto-Validating Form)**: `ComponentWithFormTrait` + `DefaultActionTrait`; `instantiateForm()` creates the form, `hasValidationErrors()` tests the state, `save()` calls `submitForm()` then processes. The PHP Assert constraints are the only validation (no JS duplicate). LiveProp `fieldName: 'formData'` for the entity, `writable: true` for editable fields. Validation `data-model="on(change)|*"` (on change, not on keystroke).
