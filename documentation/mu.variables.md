# µVariables

**µVariables** is the reference of the CSS variables (`--mu-*`) of [µCSS](.). They are defined on `:root` and can be overridden in a stylesheet loaded after µCSS.

Two kinds of variables exist:

- **Sizes, fonts and effects**, defined in `css/mu.base.css`. Some of them change with the [density mode](mu.density.md).
- **Colors**, computed for each theme (`dist/split/mu.color.{name}.css`), with a value for the light mode and one for the dark mode (see [Colors](#colors)).

---

## Typography

| Variable | Default | Description |
|----------|---------|-------------|
| `--mu-font-family-sans-serif` | `system-ui, "Segoe UI", Roboto, …, sans-serif` | Sans-serif font stack |
| `--mu-font-family-monospace` | `ui-monospace, SFMono-Regular, "SF Mono", Menlo, Consolas, …, monospace` | Monospace font stack |
| `--mu-font-family-emoji` | `"Apple Color Emoji", "Segoe UI Emoji", …` | Emoji fonts, at the end of both stacks |
| `--mu-font-family` | `var(--mu-font-family-sans-serif)` | Active font |
| `--mu-font-size` | `93.75%` | Root font size (15px); see the density modes |
| `--mu-font-weight` | `400` | Normal weight |
| `--mu-line-height` | `1.5` | Line height |
| `--mu-text-underline-offset` | `0.1rem` | Underline offset |
| `--mu-h1-font-size` … `--mu-h6-font-size` | `1.75` / `1.375` / `1.125` / `1` / `0.9375` / `0.875rem` | Heading sizes (the top margin of a heading is 1.5 × its size) |
| `--mu-form-label-font-weight` | `500` | Weight of the labels |
| `--mu-button-font-weight` | `500` | Weight of the buttons |

Headings have a weight of 600 and a letter spacing of `-0.011em`.

---

## Spacing

| Variable | Default | Description |
|----------|---------|-------------|
| `--mu-spacing` | `1rem` | Base unit (margins of the blocks, gaps) |
| `--mu-typography-spacing-vertical` | `1rem` | Space under paragraphs, lists, headings... |
| `--mu-block-spacing-vertical` | `1.25rem` | Vertical padding of the cards |
| `--mu-block-spacing-horizontal` | `1.25rem` | Horizontal padding of the cards |
| `--mu-landmark-spacing-vertical` | `1rem` | Vertical padding of `body > header`, `main`, `footer`, and margin of the `section` |
| `--mu-form-element-spacing-vertical` | `0.4375rem` | Vertical padding of the fields and buttons |
| `--mu-form-element-spacing-horizontal` | `0.75rem` | Horizontal padding of the fields and buttons |
| `--mu-form-element-lg-scale` | `1.5` | Vertical padding of `.btn-lg` and `.input-lg`, relative to the fields |
| `--mu-nav-element-spacing-vertical` | `0.5rem` | Vertical padding of the nav items |
| `--mu-nav-element-spacing-horizontal` | `0.5rem` | Horizontal padding of the nav items |
| `--mu-nav-link-spacing-vertical` | `0.5rem` | Vertical padding of the nav links |
| `--mu-nav-link-spacing-horizontal` | `0.5rem` | Horizontal padding of the nav links |
| `--mu-table-cell-spacing-vertical` | `0.5rem` | Vertical padding of the table cells |
| `--mu-table-cell-spacing-horizontal` | `1rem` | Horizontal padding of the table cells |

---

## Density modes

The `data-density` attribute on `<html>` changes the size variables (see [µDensity](mu.density.md)):

| Variable | Default | `compact` | `comfortable` |
|----------|---------|-----------|---------------|
| `--mu-font-size` | `93.75%` | `87.5%` | `100%`, growing to `131.25%` on wide screens |
| `--mu-spacing`, `--mu-typography-spacing-vertical` | `1rem` | `0.75rem` | `1rem` |
| `--mu-block-spacing-vertical` / `-horizontal` | `1.25rem` | `1rem` | `1rem` |
| `--mu-form-element-spacing-vertical` / `-horizontal` | `0.4375rem 0.75rem` | `0.375rem 0.625rem` | `0.75rem 1rem` |
| `--mu-form-element-lg-scale` | `1.5` | `1.5` | `1` |
| `--mu-nav-element-spacing-vertical` | `0.5rem` | `0.5rem` | `1rem` |
| `--mu-h1-font-size` … `--mu-h6-font-size` | `1.75` … `0.875rem` | h1 `1.5rem`, h2 `1.25rem` | `2` / `1.75` / `1.5` / `1.25` / `1.125` / `1rem` |
| `--mu-table-cell-spacing-vertical` / `-horizontal` | `0.5rem 1rem` | `0.375rem 0.625rem` | `0.5rem 1rem` |

---

## Borders, effects and transitions

| Variable | Default | Description |
|----------|---------|-------------|
| `--mu-border-radius` | `0.375rem` | Corner rounding of every box (buttons, fields, cards, alerts, badges...) |
| `--mu-border-width` | `0.0625rem` | Border thickness (1px) |
| `--mu-outline-width` | `0.125rem` | Focus ring thickness (2px) |
| `--mu-transition` | `0.2s ease-in-out` | Duration and easing of the transitions |
| `--mu-form-element-disabled-opacity` | `0.65` | Opacity of the disabled fields and buttons |
| `--mu-button-box-shadow` / `--mu-button-hover-box-shadow` | none | Shadow of the buttons, at rest and on hover |
| `--mu-group-box-shadow` | none | Shadow of the groups (`role="group"`) |
| `--mu-modal-overlay-backdrop-filter` | `blur(0.375rem)` | Filter behind the modals |
| `--mu-nav-breadcrumb-divider` | `">"` | Breadcrumb separator |
| `--mu-switch-color` | `#fff` | Thumb of the switches |
| `--mu-icon-checkbox`, `--mu-icon-chevron`, `--mu-icon-close`, `--mu-icon-date`, `--mu-icon-time`, `--mu-icon-search`, `--mu-icon-loading`... | SVG images | Icons of the fields and components |

---

## Colors

The color variables are written by the theme on two levels:

1. **Values**, on `:root`: `--mu-{name}-light` and `--mu-{name}-dark`.
2. **Variables used by the CSS**, `--mu-{name}`, which point to the value of the current mode: `--mu-primary: var(--mu-primary-light)` in light mode.

To change a color, override its values (see [µColors](mu.colors.md#customization)):

```css
:root {
    --mu-primary-light: #c2185b;
    --mu-primary-dark: #f06292;
}
```

### Roles

Each of the 11 roles (`primary`, `secondary`, `tertiary`, `contrast`, `spark`, `accent`, `pop`, `success`, `info`, `warning`, `error`) has these variables: `--mu-{role}`, `-hover`, `-focus`, `-underline`, `-border`, `-fill`, `-fill-hover`, `-inverse`, `-inverse-filter`, `-background`, `-background-strong`, `-separator`, `-gradient`. They are described in [µColors](mu.colors.md#css-variables-per-role).

### Page and text

| Variable | Description |
|----------|-------------|
| `--mu-background-color` | Page background |
| `--mu-color` | Text |
| `--mu-muted-color` | Secondary text |
| `--mu-muted-border-color` | Light borders and separators |
| `--mu-surface-color` | Light surface |
| `--mu-h1-color` … `--mu-h6-color` | Headings, from darker (h1) to lighter |
| `--mu-text-selection-color` | Selected text |
| `--mu-mark-background-color`, `--mu-mark-color` | `<mark>` |
| `--mu-ins-color`, `--mu-del-color` | `<ins>`, `<del>` |
| `--mu-blockquote-border-color`, `--mu-blockquote-footer-color` | Quotes |
| `--mu-code-background-color`, `--mu-code-color` | `<code>`, `<pre>`, `<samp>` |
| `--mu-code-kbd-background-color`, `--mu-code-kbd-color` | `<kbd>` |
| `--mu-inverted-background`, `--mu-inverted-color` | Inverted surface (tooltips) |
| `--mu-box-shadow` | Halo of the sticky navs |

### Forms

| Variable | Description |
|----------|-------------|
| `--mu-form-element-background-color` | Field background |
| `--mu-form-element-active-background-color` | Field background on focus |
| `--mu-form-element-selected-background-color` | Selected option |
| `--mu-form-element-border-color` | Field border |
| `--mu-form-element-active-border-color` | Field border on focus |
| `--mu-form-element-focus-color` | Focus ring of the fields |
| `--mu-form-element-color` | Field text |
| `--mu-form-element-placeholder-color` | Placeholder |
| `--mu-form-element-valid-border-color`, `-valid-active-border-color`, `-valid-focus-color` | Valid field (`aria-invalid="false"`) |
| `--mu-form-element-invalid-border-color`, `-invalid-active-border-color`, `-invalid-focus-color` | Invalid field (`aria-invalid="true"`) |
| `--mu-icon-valid`, `--mu-icon-invalid` | Icons of the valid and invalid fields |
| `--mu-switch-background-color`, `--mu-switch-checked-background-color` | Switch, off and on |
| `--mu-range-border-color`, `--mu-range-active-border-color` | Range track |
| `--mu-range-thumb-color`, `--mu-range-thumb-active-color`, `--mu-range-thumb-border-color` | Range thumb |

### Components

| Variable | Description |
|----------|-------------|
| `--mu-card-background-color`, `--mu-card-border-color`, `--mu-card-box-shadow` | Cards |
| `--mu-card-sectioning-background-color` | Header and footer of the cards |
| `--mu-dropdown-background-color`, `--mu-dropdown-border-color`, `--mu-dropdown-box-shadow` | Dropdown menus |
| `--mu-dropdown-color`, `--mu-dropdown-hover-background-color` | Dropdown items |
| `--mu-table-border-color` | Row separators |
| `--mu-table-bordered-border-color` | Borders of `.table-bordered` |
| `--mu-table-head-background-color` | Column headers |
| `--mu-table-row-stripped-background-color` | Striped rows |
| `--mu-table-row-hover-background-color` | Hovered rows |
| `--mu-accordion-close-summary-color`, `--mu-accordion-open-summary-color`, `--mu-accordion-active-summary-color` | Accordion titles |
| `--mu-progress-background-color`, `--mu-progress-color` | Progress bars |
| `--mu-modal-overlay-background-color` | Modal overlay |
| `--mu-tooltip-background-color`, `--mu-tooltip-color` | Tooltips; not set by default (the tooltips use `--mu-inverted-background` and `--mu-inverted-color`) |

---

## Global override

```css
:root {
    --mu-font-family: "Inter", sans-serif;
    --mu-border-radius: 0.5rem;
    --mu-primary-light: #c2185b;
    --mu-primary-dark: #f06292;
}
```

A variable overridden on `:root`, in a stylesheet loaded after µCSS, applies in every density mode (the rules of the modes have the same specificity as `:root`). To change a size in one mode only, override it in the rule of that mode:

```css
[data-density=compact] {
    --mu-table-cell-spacing-vertical: 0.25rem;
}
```

---

> See also: [µColors](mu.colors.md) · [µDensity](mu.density.md) · [µDark Mode](mu.dark-mode.md) · [µTheme](mu.theme.md)
