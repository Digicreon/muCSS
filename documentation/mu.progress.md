# µProgress

**µProgress** styles the native `<progress>` element and adds 11 color variants, part of the [µCSS](.) framework.

---

## Usage

```html
<progress value="75" max="100">75%</progress>
```

The bar is `0.5rem` high, full width, with the radius of the boxes (`--mu-border-radius`). The track uses `--mu-progress-background-color` and the filled part `--mu-progress-color` (the primary fill by default). The text content inside `<progress>` is a fallback for browsers that do not support the element.

---

## Color variants

A color class on the `<progress>` element sets `--mu-progress-color` (and `accent-color`) to the text color of a role, whose contrast with the page background is guaranteed by the theme (the solid colors of some roles, such as tertiary, are too close to the track):

| Class                | Bar color |
|----------------------|-----------|
| `.progress-primary`  | `--mu-primary` |
| `.progress-secondary`| `--mu-secondary` |
| `.progress-tertiary` | `--mu-tertiary` |
| `.progress-contrast` | `--mu-contrast` |
| `.progress-spark`    | `--mu-spark` |
| `.progress-accent`   | `--mu-accent` |
| `.progress-pop`      | `--mu-pop` |
| `.progress-success`  | `--mu-success` |
| `.progress-info`     | `--mu-info` |
| `.progress-warning`  | `--mu-warning` |
| `.progress-error`    | `--mu-error` |

### All 11 variants

```html
<label>Primary (75%)
	<progress class="progress-primary" value="75" max="100">75%</progress>
</label>
<label>Secondary (60%)
	<progress class="progress-secondary" value="60" max="100">60%</progress>
</label>
<label>Tertiary (45%)
	<progress class="progress-tertiary" value="45" max="100">45%</progress>
</label>
<label>Contrast (90%)
	<progress class="progress-contrast" value="90" max="100">90%</progress>
</label>
<label>Spark (40%)
	<progress class="progress-spark" value="40" max="100">40%</progress>
</label>
<label>Accent (70%)
	<progress class="progress-accent" value="70" max="100">70%</progress>
</label>
<label>Pop (55%)
	<progress class="progress-pop" value="55" max="100">55%</progress>
</label>
<label>Success (80%)
	<progress class="progress-success" value="80" max="100">80%</progress>
</label>
<label>Info (50%)
	<progress class="progress-info" value="50" max="100">50%</progress>
</label>
<label>Warning (35%)
	<progress class="progress-warning" value="35" max="100">35%</progress>
</label>
<label>Error (20%)
	<progress class="progress-error" value="20" max="100">20%</progress>
</label>
```

---

## Various values

The `value` attribute controls the fill level. Set `max` to define the scale (typically 100).

```html
<progress value="0" max="100">0%</progress>
<progress class="progress-success" value="25" max="100">25%</progress>
<progress class="progress-info" value="50" max="100">50%</progress>
<progress value="100" max="100">100%</progress>
```

---

## Indeterminate

Omit the `value` attribute to create an indeterminate progress bar (animated loading indicator):

```html
<progress class="progress-primary">Loading...</progress>
```

- When the user asks for reduced motion (`prefers-reduced-motion: reduce`), the animation is not shown: the bar stays empty.
- In right to left (`dir="rtl"`), a bar fills from the right and the indeterminate animation goes the other way.

---

## Variables

| Variable | Use |
|----------|-----|
| `--mu-progress-background-color` | Track (computed by the theme from the neutral color) |
| `--mu-progress-color` | Filled part; `--mu-primary-fill` by default, set by the color classes |

The color classes set the variable rather than the bar: a rule on the bar itself would hide the indeterminate animation. To give a bar a color of your own, set the variable:

```css
progress.brand {
    --mu-progress-color: #3a5ccc;
}
```

---

## CSS classes reference

| Class                | Description                          |
|----------------------|--------------------------------------|
| `.progress-primary`  | Primary color progress bar |
| `.progress-secondary`| Secondary color progress bar |
| `.progress-tertiary` | Tertiary (neutral) progress bar |
| `.progress-contrast` | Contrast color progress bar |
| `.progress-spark`    | Spark (light contrast) progress bar |
| `.progress-accent`   | Accent color progress bar |
| `.progress-pop`      | Pop (light accent) progress bar |
| `.progress-success`  | Success progress bar |
| `.progress-info`     | Info progress bar |
| `.progress-warning`  | Warning progress bar |
| `.progress-error`    | Error progress bar |

---

## Accessibility

- The `<progress>` element is natively accessible and announced by screen readers.
- Include fallback text content inside the element (e.g., `75%`) for older browsers.
- Wrap progress bars inside `<label>` elements to provide descriptive context.

---

> See also: [µLoading](mu.loading.md) · [µSpinner](mu.spinner.md) · [µRTL](mu.rtl.md)

→ [See example](../examples/progress.html)
