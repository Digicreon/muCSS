# µLink

**µLink** describes the styling of hyperlinks (`<a>`) in [µCSS](.). Links use the theme's primary color with an animated underline, and can take any color role.

---

## Usage

A standard link uses the `<a>` tag without any additional class:

```html
<a href="#">Standard link</a>
```

The link is displayed in `--mu-primary` color with a semi-transparent underline. On hover, the color darkens and the underline intensifies.

---

## Colors

The color classes `.c-{role}` also color the underline and the hover state of a link:

```html
<a href="#">Primary link (default)</a>
<a href="#" class="c-secondary">Secondary link</a>
<a href="#" class="c-contrast">Contrast link</a>
<a href="#" class="c-error">Error link</a>
```

| Class | Color | Underline | Hover (color and underline) |
|-------|-------|-----------|-----------------------------|
| *(default)* | `--mu-primary` | `--mu-primary-underline` | `--mu-primary-hover` |
| `.c-{role}` | `--mu-{role}` | `--mu-{role}-underline` | `--mu-{role}-hover` |

The 11 roles are available: `primary`, `secondary`, `tertiary`, `contrast`, `spark`, `accent`, `pop`, `success`, `info`, `warning`, `error` (see [µColors](mu.colors.md)).

---

## States

Links support several visual states:

| State | Trigger | Effect |
|-------|---------|--------|
| Rest | | Primary color, semi-transparent underline |
| Hover | `:hover` | Hover color, solid underline |
| Active | `:active` | Same style as hover |
| Focus | `:focus` | Same style as hover |
| Focus visible | `:focus-visible` | Focus ring (`box-shadow`) |
| Current | `aria-current` | Same style as hover |

---

## Link as button

A link can be styled as a button with `.btn` (or `role="button"`):

```html
<a class="btn" href="#">Action</a>
```

The link then adopts the appearance of a button (see [µButton](mu.button.md)).

---

## `aria-current` attribute

Use `aria-current` to indicate the active page in a navigation:

```html
<nav>
    <ul>
        <li><a href="/" aria-current="page">Home</a></li>
        <li><a href="/about">About</a></li>
    </ul>
</nav>
```

The link with `aria-current` (except `aria-current="false"`) permanently receives the hover style.

---

## Underline

The underline is managed via `text-decoration-color` for a subtle rendering:

- **Rest**: underline with reduced opacity (`--mu-primary-underline`)
- **Hover**: solid underline, in the hover color (`--mu-primary-hover`)
- **Offset**: `text-underline-offset: 0.125em`

To remove the underline at rest (the hover, focus and `aria-current` states keep it):

```css
a {
    --mu-text-decoration: none;
}
```

---

## Accessibility

- Links must have descriptive text or an `aria-label` for screen readers.
- The focus ring (`:focus-visible`) is visible for keyboard navigation.
- The color transition uses `var(--mu-transition)` (`0.2s ease-in-out`) for smooth visual feedback.
- Avoid links without `href`; use `<button>` or `role="link"` with a keyboard handler.

---

> See also: [µButton](mu.button.md) · [µNav](mu.nav.md) · [µTypography](mu.typography.md)
