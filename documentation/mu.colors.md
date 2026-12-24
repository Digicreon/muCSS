# µColors

**µColors** describes the color system of [µCSS](.): 11 color roles, the CSS variables of each role, the neutral colors (surfaces, text, borders), the color classes of the components and the color utility classes. The colors are computed by the theme generator (see [µTheme](mu.theme.md)).

---

## Color roles

| Role | Purpose |
|------|---------|
| `primary` | Main color: links, buttons, active states |
| `secondary` | Muted primary: secondary actions, less important elements |
| `tertiary` | Neutral role: light grey buttons and badges, discreet elements |
| `contrast` | Second color of the theme, for strong emphasis |
| `spark` | Light variant of `contrast` |
| `accent` | Third color of the theme, eye-catching |
| `pop` | Light variant of `accent` |
| `success` | Positive feedback: validation, confirmations |
| `info` | Information: notices, tips |
| `warning` | Caution: alerts requiring attention |
| `error` | Negative feedback: errors, destructive actions |

Only `primary` is needed to define a theme: `contrast` and `accent` come from a color harmony, `secondary` from the primary, `tertiary` from the neutral color, and the four semantic roles keep away from the hues of the theme. `spark` and `pop` always come from `contrast` and `accent`. See [µTheme](mu.theme.md).

The surfaces and greys (backgrounds, text, borders) come from the `neutral` color of the theme (`violet` by default), not from a role: use the neutral variables below for greys, never `secondary`.

---

## CSS variables per role

Each role has these variables, with a value for the light mode and one for the dark mode:

| Variable | Description |
|----------|-------------|
| `--mu-{role}` | Text color (links, outline buttons, colored text) |
| `--mu-{role}-hover` | Text color on hover |
| `--mu-{role}-focus` | Focus ring (semi-transparent) |
| `--mu-{role}-underline` | Link underline (semi-transparent) |
| `--mu-{role}-border` | Border |
| `--mu-{role}-fill` | Solid background (buttons, badges, `.bg-*`) |
| `--mu-{role}-fill-hover` | Solid background on hover |
| `--mu-{role}-inverse` | Text on the solid background |
| `--mu-{role}-inverse-filter` | CSS filter that gives the inverse color to the grey icons of a solid button (chevron, loading) |
| `--mu-{role}-background` | Light tint (alerts, colored cards); a dark tint in dark mode |
| `--mu-{role}-background-strong` | Stronger tint (header and footer of colored cards) |
| `--mu-{role}-separator` | Separator on the tint (borders of colored cards) |
| `--mu-{role}-gradient` | Gradient of the colored banners (hero, nav, header) |

The colors are chosen by contrast (WCAG 2): the text of a role is readable on the page background, the inverse text on the solid background, the text on the tint. The build fails if a color misses a contrast of the rules.

### Example

```css
.custom-banner {
    color: var(--mu-info);
    background-color: var(--mu-info-background);
    border-left: 4px solid var(--mu-info-border);
}

.custom-banner:hover {
    color: var(--mu-info-hover);
}
```

---

## Neutral colors

The neutral color of the theme gives the surfaces, the text and the borders:

| Variable | Use |
|----------|-----|
| `--mu-background-color` | Page background |
| `--mu-color` | Text |
| `--mu-muted-color` | Secondary text (help text, column headers, captions) |
| `--mu-h1-color` … `--mu-h6-color` | Headings, graded from darker (h1) to lighter |
| `--mu-surface-color` | Light surface (hover of menus and table rows) |
| `--mu-muted-border-color` | Light borders and separators |
| `--mu-card-background-color`, `--mu-card-border-color`, `--mu-card-box-shadow` | Cards |
| `--mu-form-element-background-color`, `--mu-form-element-border-color`, `--mu-form-element-color` | Fields |
| `--mu-inverted-background`, `--mu-inverted-color` | Inverted surface (tooltips) |
| `--mu-mark-background-color`, `--mu-mark-color` | Highlighted text (`<mark>`) |

The full list is in [µVariables](mu.variables.md).

---

## Utility classes

`css/mu.colors.css` provides color classes for the 11 roles:

| Class | Effect |
|-------|--------|
| `.c-{role}` | Text color (`--mu-{role}`); on a link, also the underline and the hover color |
| `.c-inverse` | Inverse text of the primary role (for text on a primary solid background) |
| `.bg-{role}` | Solid background (`--mu-{role}-fill`) with its inverse text; links, headings, paragraphs, lists (`ul`, `ol`, `dl`), quotes, addresses, `pre` and tables inside take the inverse color |
| `.border-{role}` | Border color (`--mu-{role}`) |

```html
<p class="c-error">Red text</p>
<div class="bg-accent">Accent background, text and links in the inverse color</div>
<div class="border-success" style="border: 2px solid">Green border</div>
```

> **Note:** a `<nav>` with a `.bg-*` class, or the parent of a `<nav>` (e.g. `<header>`), also gets the gradient of the role (same as [µHero](mu.hero.md)). See [µNav](mu.nav.md#colored-navbars).

The 380 colors of the palette also exist as classes (`.c-red-500`, `.bg-red-500`, `.border-red-500`) in the optional `mu.palette.css` (see [µTheme](mu.theme.md#palette)).

---

## Color classes by component

These components take a class for each of the 11 roles:

| Component | Classes | Style |
|-----------|---------|-------|
| [Button](mu.button.md) | `.btn-{role}` (with `.btn-outline`, `.btn-link`) | Solid background with inverse text; outline: transparent, colored text and border |
| [Alert](mu.alert.md) | `.alert-{role}` | Colored text on the tint |
| [Badge](mu.badge.md) | `.badge-{role}` (with `.badge-outline`) | Solid background with inverse text; outline: colored text and border |
| [Card](mu.card.md) | `.card-{role}` | Tinted background, stronger tint on the header and footer, colored separators |
| [Hero](mu.hero.md) | `.hero-{role}` | Gradient background with inverse text |
| [Spinner](mu.spinner.md) | `.spinner-{role}` | Colored arc |
| [Progress](mu.progress.md) | `.progress-{role}` | Colored bar |

```html
<button class="btn-success">Save</button>
<div class="alert alert-warning">Caution: this action cannot be undone.</div>
<span class="badge badge-outline badge-error">Expired</span>
<article class="card-info"><header>Note</header><p>Tinted card.</p></article>
<progress class="progress-success" value="75" max="100"></progress>
```

### Forms

Form validation uses three roles:

| Class | Style |
|-------|-------|
| `.input-success` | Success border and focus ring |
| `.input-warning` | Warning border and focus ring |
| `aria-invalid="true"` | Error border and focus ring (built in); `aria-invalid="false"` gives the success style |

### Components with implicit colors

These components use the primary role without color classes: pagination (current page), tabs (active tab), breadcrumb (links), accordion (focus). Tables, skeletons, modals and toasts only use neutral colors (toasts take the alert colors with `.alert-{role}`).

---

## Customization

The color variables have two levels. The values are on `:root` (`--mu-primary-light`, `--mu-primary-dark`); the light and dark modes then only point to them (`--mu-primary: var(--mu-primary-light)`). To change a color, override its values in a `:root` rule of your own stylesheet, loaded after µCSS:

```css
:root {
    --mu-primary-light: #c2185b;
    --mu-primary-dark: #f06292;
    --mu-primary-hover-light: #a01048;
    --mu-primary-hover-dark: #f48fb1;
}
```

The other variables of the role (focus, underline, fill, tint...) keep their computed values: to change a whole role, or all the colors of the theme, generate a custom theme instead (see [µTheme](mu.theme.md#custom-theme)).

---

> See also: [µTheme](mu.theme.md) · [µVariables](mu.variables.md) · [µDark Mode](mu.dark-mode.md) · [µButton](mu.button.md) · [µAlert](mu.alert.md)

→ [See example](../examples/colors.html)
