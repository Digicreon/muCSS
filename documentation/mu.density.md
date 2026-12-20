# µDensity

**µDensity** describes the density modes of [µCSS](.): the same components, with smaller or larger sizes and spacings, depending on the kind of site.

---

## Modes

| Mode | Attribute | For | Root font size |
|------|-----------|-----|----------------|
| Default | *(none)* | Applications, back offices, dashboards | 15px (`93.75%`) at every width |
| Compact | `data-density="compact"` | Screens full of data (tables, long forms) | 14px (`87.5%`) |
| Comfortable | `data-density="comfortable"` | Content sites (articles, documentation, landing pages) | 16px (`100%`), growing up to 21px on wide screens |

The attribute goes on the `<html>` element:

```html
<html data-density="compact">
```

The sizes of µCSS are in `rem`, relative to the root font size: the modes only work fully on `<html>`.

The `comfortable` mode gives the sizes and spacings of µCSS 1.x.

---

## What changes

A mode only changes size variables of `css/mu.base.css`: font sizes, paddings and margins. The weights, the borders, the shadows and the radius are the same in every mode.

| | Default | Compact | Comfortable |
|---|---------|---------|-------------|
| Root font size | `93.75%` | `87.5%` | `100%` → `131.25%` |
| Base spacing (`--mu-spacing`) | `1rem` | `0.75rem` | `1rem` |
| Field and button padding | `0.4375rem 0.75rem` | `0.375rem 0.625rem` | `0.75rem 1rem` |
| Card padding | `1.25rem` | `1rem` | `1rem` |
| Nav item vertical padding | `0.5rem` | `0.5rem` | `1rem` |
| Table cell padding | `0.5rem 1rem` | `0.375rem 0.625rem` | `0.5rem 1rem` |
| Headings h1 … h6 | `1.75` / `1.375` / `1.125` / `1` / `0.9375` / `0.875rem` | h1 `1.5rem`, h2 `1.25rem`, others as default | `2` / `1.75` / `1.5` / `1.25` / `1.125` / `1rem` |

In the `comfortable` mode, the root font size grows with the width of the screen:

| Width | Root font size |
|-------|----------------|
| < 576px | `100%` |
| ≥ 576px | `106.25%` |
| ≥ 768px | `112.5%` |
| ≥ 1024px | `118.75%` |
| ≥ 1280px | `125%` |
| ≥ 1536px | `131.25%` |

The small and large sizes of the buttons and fields (`.btn-sm`, `.btn-lg`, `.input-sm`, `.input-lg`) are computed from the field padding, so they follow the mode too.

The page landmarks (`body > header`, `main`, `footer`) and the `section` elements keep the same vertical spacing in every mode (`--mu-landmark-spacing-vertical`, `1rem`), separate from the padding of the cards.

The variables of each mode are listed in [µVariables](mu.variables.md#density-modes).

---

## Custom sizes

A size of your own should use a variable of µCSS, or be computed from one, so that it follows the modes:

```css
.toolbar {
    padding: calc(var(--mu-spacing) / 2) var(--mu-spacing);
    margin-bottom: var(--mu-spacing);
}
```

To change a size in one mode only, override the variable in the rule of that mode:

```css
[data-density=compact] {
    --mu-table-cell-spacing-vertical: 0.25rem;
}
```

---

> See also: [µVariables](mu.variables.md) · [µTypography](mu.typography.md) · [µButton](mu.button.md) · [µForms](mu.forms.md)
