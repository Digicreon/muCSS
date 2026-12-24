# µCode

**µCode** describes the styling of source code elements in [µCSS](.): inline code (`<code>`), code blocks (`<pre>`), keyboard shortcuts (`<kbd>`), and sample output (`<samp>`).

---

## Usage

An inline code fragment uses the `<code>` tag:

```html
<p>Use <code>var(--mu-primary)</code> for the primary color.</p>
```

---

## Inline code

The `<code>`, `<kbd>`, and `<samp>` elements are displayed as `inline-block` with a colored background and border-radius:

```html
<p>The <code>npm install</code> command installs the dependencies.</p>
<p>Press <kbd>Ctrl</kbd> + <kbd>C</kbd> to copy.</p>
<p>The program prints <samp>Hello World</samp>.</p>
```

| Element | Background | Text color |
|---------|------------|------------|
| `<code>` | `--mu-code-background-color` | `--mu-code-color` |
| `<samp>` | `--mu-code-background-color` | `--mu-code-color` |
| `<kbd>` | `--mu-code-kbd-background-color` | `--mu-code-kbd-color` |

The `<kbd>` element uses inverted colors (the text color as background, the page background as text) and a bolder weight, to visually stand out as a keyboard shortcut.

---

## Code block

Wrap `<code>` inside `<pre>` for a code block with horizontal scrolling:

```html
<pre><code>function hello() {
    console.log("Hello, World!");
    return true;
}</code></pre>
```

The block receives a padding of `var(--mu-spacing)` and `overflow-x: auto` to handle long lines.

---

## Typographic properties

All code elements use the theme's monospace font:

| Property | Value |
|----------|-------|
| Font | `--mu-font-family-monospace`, `0.875em` |
| Size | `0.875em` (relative to parent) |
| Weight | `--mu-font-weight` (`bolder` for `<kbd>`) |
| Border-radius | `--mu-border-radius` |
| Padding (inline) | `0.125rem 0.375rem` |
| Padding (block) | `var(--mu-spacing)` |

---

## Customization

The background of the code elements is a theme color, written on two levels (see [µVariables](mu.variables.md)): override its light and dark values on `:root`, in a stylesheet loaded after µCSS.

```css
:root {
    /* Inline code background, in light and dark modes */
    --mu-code-background-color-light: #f0f0f0;
    --mu-code-background-color-dark: #2a2a2a;
}
```

The other code colors are derived from the page colors: `--mu-code-color` is the muted color, `<kbd>` uses `--mu-color` as background and `--mu-background-color` as text. They are set by the light and dark mode rules, so an override on `:root` has no effect: set them on the elements.

```css
/* Code text color */
code, samp, pre {
    --mu-code-color: #333;
}

/* Keyboard keys */
kbd {
    --mu-code-kbd-background-color: #333;
    --mu-code-kbd-color: #fff;
}
```

---

> See also: [µTypography](mu.typography.md) · [µVariables](mu.variables.md)
