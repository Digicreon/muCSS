# µVar

**µVar** styles the `<var>` HTML element to match the appearance of `<code>`, `<kbd>`, and `<samp>` in [µCSS](.). The styles are defined in `css/mu.code.css`, with the other code elements.

---

## Usage

Use `<var>` for a variable name in code or in a mathematical expression:

```html
<p>Set <var>x</var> to the return value of <code>getData()</code>.</p>
<p>The area of a rectangle is <var>width</var> × <var>height</var>.</p>
```

No class is needed: the style applies directly to the `<var>` element.

---

## Style

| Property | Value |
|---|---|
| Font family | `--mu-font-family-monospace` |
| Font size | `0.875em` |
| Font style | `italic` |
| Padding | `0.125rem 0.375rem` |
| Border radius | `--mu-border-radius` |
| Background | `--mu-code-background-color` |
| Color | `--mu-code-color` |

---

## Comparison

| Element | Meaning | Italic |
|---|---|---|
| `<code>` | Code fragment | No |
| `<kbd>` | Keyboard input | No |
| `<samp>` | Program output | No |
| `<var>` | Variable or placeholder | Yes |

---

## Accessibility

- Use `<var>` only for variable names or placeholders, not for emphasis (use `<em>`).

---

> See also: [µCode](mu.code.md) · [µTypography](mu.typography.md)

→ [See example](../examples/typography.html)
