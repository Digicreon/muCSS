# µDark Mode

**µDark Mode** manages the toggle between light and dark themes in [µCSS](.). Dark mode is activated either automatically via the user's system preference (`prefers-color-scheme`), or manually via the `data-theme` attribute on the root element.

---

## Usage

No configuration is required for automatic mode. µCSS detects the system preference and adapts colors accordingly.

To force a theme, add `data-theme` on `<html>`:

```html
<html data-theme="dark">
```

---

## Available modes

| Mode | Trigger | CSS Selector |
|------|---------|--------------|
| Light (default) | System preference or `data-theme="light"` | `[data-theme=light]`, `:root:not([data-theme=dark])` |
| Auto dark | `prefers-color-scheme: dark` without `data-theme` | `@media only screen and (prefers-color-scheme: dark) { :root:not([data-theme]) }` |
| Forced dark | `data-theme="dark"` | `[data-theme=dark]` |

The `[data-theme=light]` and `[data-theme=dark]` selectors are not limited to `<html>`: on another element, they switch the color variables for that element and its content, so the components inside take the colors of that mode.

---

## Manual toggle

A JavaScript button allows the user to toggle between themes:

```html
<button id="theme-toggle">Toggle theme</button>

<script>
const btn = document.getElementById('theme-toggle');
btn.addEventListener('click', () => {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');
    html.setAttribute('data-theme', current === 'dark' ? 'light' : 'dark');
});
</script>
```

---

## How the colors switch

Every color of the theme has two values, written once on `:root`: `--mu-{name}-light` and `--mu-{name}-dark`. The light and dark blocks only point to them:

```css
[data-theme=light],
:root:not([data-theme=dark])  { --mu-primary: var(--mu-primary-light); }
[data-theme=dark]             { --mu-primary: var(--mu-primary-dark); }
```

The values of a theme are listed on its recap page (`examples/theme-{name}.html`); the variables are described in [µColors](mu.colors.md) and [µVariables](mu.variables.md#colors).

---

## `color-scheme` property

µCSS sets `color-scheme: light` or `color-scheme: dark` depending on the active theme. This native CSS property informs the browser of the color scheme, which affects scrollbars, native form fields, and other browser UI elements.

---

## Color customization

To change a color in one mode, override its value for that mode on `:root`; the mode blocks do not need to be changed:

```css
:root {
    /* background of the dark mode */
    --mu-background-color-dark: #1a1a2e;
    /* primary color of the light mode */
    --mu-primary-light: #c2185b;
}
```

---

## Accessibility

- Theme toggling must not modify the content or structure of the page.
- The colors are chosen by contrast (WCAG 2), with the same rules in both modes.
- Using `prefers-color-scheme` as the default mode respects user preferences.

---

> See also: [µColors](mu.colors.md) · [µVariables](mu.variables.md)
