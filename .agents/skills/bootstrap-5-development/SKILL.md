---
name: bootstrap-5-development
description: "Use for any frontend UI, layout, styling, or component task involving Bootstrap 5 (grid, utilities, forms, modals, alerts, navbars, cards, tables, color modes, JS components) in this project. Ensures strict Bootstrap 5.3 syntax with Vite and Livewire 4 compatibility, avoiding Bootstrap 4, Bootstrap 6 alpha, and Tailwind CSS classes."
metadata:
  author: local
  version: "5.3"
---

# Bootstrap 5.3 development

## Project setup

- **Installed version:** `bootstrap` `^5.3.9` with `@popperjs/core` `^2.11.8` (no Tailwind CSS, no Bootstrap 6).
- **CSS entry:** `resources/css/app.css` imports `bootstrap/dist/css/bootstrap.min.css`.
- **JS entry:** `resources/js/app.js` imports `* as bootstrap from 'bootstrap'` and exposes `window.bootstrap`.
- **Bundler:** Vite 8 via `laravel-vite-plugin`. Load assets in Blade layouts with `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- After adding or modifying CSS/JS assets, run `npm run build` if changes do not appear in the UI.
- If migrating to Sass customization later, install `sass` and switch `app.css` to a `.scss` entry before overriding `$theme-colors` or other Sass maps.

## Strict version rules (Bootstrap 5.3 only)

- **Do NOT use Tailwind CSS classes** (e.g., `flex`, `p-4`, `text-slate-600`, `grid-cols-3`, `space-y-4`).
- **Do NOT use Bootstrap 6 alpha syntax** (e.g., `.btn-solid`, `.theme-primary`, `.fg-primary`, `oklch()` token overrides).
- **Do NOT use removed Bootstrap 4 syntax:**
  - Data attributes must use the `data-bs-*` prefix (`data-bs-toggle`, `data-bs-target`, `data-bs-dismiss`, `data-bs-placement`), NOT `data-toggle` / `data-target` / `data-dismiss`.
  - Use logical directional utilities: `ms-*` / `me-*` / `ps-*` / `pe-*` / `text-start` / `text-end` / `float-start` / `float-end` / `rounded-start` / `rounded-end` (NOT `ml-*`, `mr-*`, `pl-*`, `pr-*`, `text-left`, `text-right`, `float-left`, `float-right`).
  - Use `.form-select` (not `.custom-select`), `.form-check` / `.form-check-input` (not `.custom-control`), `.btn-close` (not `.close`), `.badge text-bg-*` (not `.badge-*` / `.badge-pill` -> use `.rounded-pill`).
  - Use `.d-grid gap-2` (not `.btn-block`).
  - Use `.visually-hidden` (not `.sr-only`).
  - Use `.ratio ratio-16x9` (not `.embed-responsive`).
  - Use `.fw-bold` / `.fst-italic` (not `.font-weight-bold` / `.font-italic`).
  - Always associate `<label for="..." class="form-label">` with inputs.

## Layout & utilities

- Mobile-first breakpoints: `xs` (`<576px`), `sm` (`>=576px`), `md` (`>=768px`), `lg` (`>=992px`), `xl` (`>=1200px`), `xxl` (`>=1400px`).
- Grid: `.container` / `.container-fluid` > `.row` (with gutters `g-0`..`g-5`) > `.col-*`. Prefer responsive row columns (`.row-cols-1 row-cols-md-2 row-cols-lg-3 g-3`) for card grids.
- Flexbox: `.d-flex`, `.flex-column`, `.flex-md-row`, `.justify-content-*`, `.align-items-*`, `.flex-wrap`, `.gap-*`.
- Spacing: `{m|p}{t|b|s|e|x|y}-{0..5|auto}`.
- Colors & themes (5.3): prefer `.text-bg-*`, `.bg-body`, `.bg-body-tertiary`, `.text-body-secondary`, `.border-subtle`, and subtle contextual utilities (`.bg-primary-subtle`, `.text-primary-emphasis`). Support dark/light mode with `data-bs-theme="light|dark"` on `<html>` or a subtree.

## Forms & validation with Livewire 4

- Wrap inputs consistently with `.mb-3`, `.form-label`, and `.form-control` / `.form-select`.
- Integrate Laravel/Livewire validation errors using `.is-invalid` and `.invalid-feedback`:

```blade
<div class="mb-3">
    <label for="origin" class="form-label">Origen</label>
    <input
        id="origin"
        type="text"
        class="form-control @error('form.origin') is-invalid @enderror"
        wire:model="form.origin"
    >
    @error('form.origin')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
```

- For inline loading indicators on submit buttons, combine `wire:loading` with Bootstrap's `.spinner-border spinner-border-sm`:

```blade
<button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" wire:loading></span>
    Cercar vols
</button>
```

- Use `.form-floating` only when single-line labels fit cleanly; avoid on multi-line inputs or selects with long options.

## Livewire 4 interoperability

- **Modals, Offcanvas, Dropdowns, Tooltips, Popovers** hold internal JS state and mutate DOM classes/attributes:
  - Keep interactive modal markup inside `wire:ignore.self` when Livewire updates the modal body/content so Livewire morphing does not strip `.show` or backdrop state.
  - Give modals and dynamic components stable `id` attributes and use `wire:key` on every item in `@foreach` loops (cards, table rows, accordions, collapse targets).
  - Control Bootstrap modals programmatically via `window.bootstrap.Modal.getOrCreateInstance(el).show()` / `.hide()` triggered from Livewire dispatched events (`$this->dispatch('close-modal', id: '...')`).
  - Re-initialize Tooltip / Popover instances inside `document.addEventListener('livewire:navigated', ...)` if using `wire:navigate`, and dispose stale instances cleanly before re-creating.
- **Collapse / Accordion:** ensure unique `id`, `data-bs-target`, `aria-controls`, and `data-bs-parent` values per loop item (e.g., using `wire:key` / entity ID).
- **Empty & error states:** use `.alert alert-*` or centered card states; use `.placeholder-glow` skeletons when appropriate for deferred loading.
- **Tables:** wrap data tables in `.table-responsive` and use `.table table-hover align-middle`.

## Accessibility checklist

- Use semantic HTML (`<button type="button">` for actions, `<a>` for navigation, `<nav>`, `<main>`, `<header>`).
- Pair every input with a `<label for="...">` (or `.visually-hidden` when visually omitted).
- Include `aria-label` on icon-only buttons and `.btn-close`, and `role="alert"` on dynamic alert banners.
- Keep `aria-expanded`, `aria-controls`, and `aria-current="page"` accurate for toggles and navigation links.
- Respect heading hierarchy (`<h1>` once per page, sequential levels below).

## Quick verification

- Check `package.json` for the installed Bootstrap version (`^5.3.9`) before using newer CSS variables or utilities.
- Inspect rendered templates to verify no Bootstrap 4 (`data-toggle`, `ml-*`, `mr-*`) or Tailwind classes slipped in.
- Run `npm run build` whenever `resources/css/` or `resources/js/` changes.
