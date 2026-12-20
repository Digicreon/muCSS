# µButton

**µButton** is the button component of [µCSS](.). Buttons come in 11 color roles, with solid, outline, cancel and link styles, three sizes, and work on `<button>`, `<input type="submit|button|reset">` and `<a>` elements.

---

## Basic usage

A `<button>` is a solid primary button, without any class:

```html
<button>Save</button>
```

A `.btn-{role}` class picks another color role:

```html
<button class="btn-secondary">Back</button>
```

The `.btn` class gives the look of a button to another element, such as a link. It is not needed on `<button>`:

```html
<a class="btn btn-primary" href="#">Link as button</a>
```

---

## Solid buttons (11 roles)

```html
<button class="btn-primary">Primary</button>
<button class="btn-secondary">Secondary</button>
<button class="btn-tertiary">Tertiary</button>
<button class="btn-contrast">Contrast</button>
<button class="btn-spark">Spark</button>
<button class="btn-accent">Accent</button>
<button class="btn-pop">Pop</button>
<button class="btn-success">Success</button>
<button class="btn-info">Info</button>
<button class="btn-warning">Warning</button>
<button class="btn-error">Error</button>
```

A solid button has the solid background of its role, with a border of the same color and the text color computed for it. On hover, the background takes the darker `-fill-hover` color.

| Class | Background | Text | Hover background |
|-------|-----------|------|------------------|
| `.btn-{role}` | `--mu-{role}-fill` | `--mu-{role}-inverse` | `--mu-{role}-fill-hover` |

`.btn-tertiary` (light neutral background) also gets a light border (`--mu-table-bordered-border-color`), so that it stands out from the page.

---

## Outline buttons

Add `.btn-outline` to a role class for a transparent button, with the border and the text in the color of the role:

```html
<button class="btn-outline btn-primary">Primary</button>
<button class="btn-outline btn-success">Success</button>
<button class="btn-outline btn-error">Error</button>
```

On hover, the button fills with the solid background of its role.

---

## Cancel buttons

`.btn-cancel` is a secondary outline button, for the action that dismisses a form or a dialog. `<input type="reset">` and `<button type="reset">` have the same style without class:

```html
<button class="btn-cancel">Cancel</button>
<button>Save</button>
```

---

## Link style

`.btn-link` gives a button the look of a text link (no background, no border, underlined), in the color of its role:

```html
<button class="btn-link">Primary link</button>
<button class="btn-link btn-error">Error link</button>
```

---

## Sizes

```html
<button class="btn-sm">Small</button>
<button>Default</button>
<button class="btn-lg">Large</button>
```

The padding of the buttons follows the padding of the fields (`--mu-form-element-spacing-vertical` / `-horizontal`), so a button is as high as a field next to it. Both depend on the [density mode](mu.density.md):

| Class | Font size | Padding | Default density |
|-------|-----------|---------|-----------------|
| `.btn-sm` | `0.8125rem` | field padding × 0.5 (vertical), × 0.625 (horizontal) | `0.21875rem 0.46875rem` |
| *(default)* | `1rem` | field padding | `0.4375rem 0.75rem` |
| `.btn-lg` | `1.125rem` | field padding × `--mu-form-element-lg-scale` (vertical), × 1.25 (horizontal) | `0.65625rem 0.9375rem` |

`--mu-form-element-lg-scale` is 1.5, and 1 in the `comfortable` mode.

---

## Links as buttons

Any `<a>` element can look like a button with `.btn`:

```html
<a class="btn btn-primary" href="#">Link as button</a>
<a class="btn btn-outline btn-success" href="#">Outline link</a>
<a class="btn btn-error btn-lg" href="#">Large link</a>
```

`role="button"` also gives the look of a button, without `.btn`.

---

## Disabled state

A disabled button has 65% opacity (`--mu-form-element-disabled-opacity`, shared with the fields), a "not allowed" cursor and no hover effect:

```html
<button disabled>Disabled</button>
<button class="btn-outline btn-error" disabled>Disabled outline</button>
<a class="btn btn-primary" href="#" aria-disabled="true">Disabled link</a>
```

Use the `disabled` attribute on buttons; the buttons of a `<fieldset disabled>` are disabled too. A link cannot be disabled: `aria-disabled="true"` dims it and removes its pointer events.

---

## Button groups

Buttons can be grouped with `role="group"`. Solid buttons get a subtle separator, and outline buttons have no double border:

```html
<div role="group">
    <button>Left</button>
    <button>Center</button>
    <button>Right</button>
</div>

<div role="group">
    <button class="btn-outline">Left</button>
    <button class="btn-outline">Center</button>
    <button class="btn-outline">Right</button>
</div>
```

See [µGroup](mu.group.md).

---

## CSS classes reference

| Class | Description |
|-------|-------------|
| `.btn` | Look of a button on another element (`inline-flex`, icons spaced by `0.5em`); not needed on `<button>` |
| `.btn-{role}` | Color role: `primary` (default), `secondary`, `tertiary`, `contrast`, `spark`, `accent`, `pop`, `success`, `info`, `warning`, `error` |
| `.btn-outline` | Transparent background, border and text in the color of the role; filled on hover |
| `.btn-cancel` | Secondary outline (also `[type=reset]`) |
| `.btn-link` | Look of a text link, in the color of the role |
| `.btn-sm` | Small size |
| `.btn-lg` | Large size |

---

## Styling details

| Property | Value |
|----------|-------|
| Border radius | `--mu-border-radius` (`0.375rem`, the radius of every box) |
| Font weight | `--mu-button-font-weight` (`500`) |
| Line height | `--mu-line-height` (`1.5`) |
| Transition | `background-color`, `border-color`, `color`, `box-shadow` over `--mu-transition` (`0.2s ease-in-out`) |

---

## Customization

A role class only sets the palette variables of the button; the style classes (`.btn-outline`, `.btn-cancel`, `.btn-link`) then decide what each state shows. A class of your own can give a button any palette:

```css
.btn-brand {
    --mu-button-fill: #6b21a8;
    --mu-button-fill-hover: #581c87;
    --mu-button-inverse: #fff;
    --mu-button-text: #6b21a8;
    --mu-button-text-hover: #581c87;
    --mu-button-focus: rgba(107, 33, 168, 0.375);
}
```

| Variable | Use |
|----------|-----|
| `--mu-button-fill` / `--mu-button-fill-hover` | Solid background, at rest and on hover |
| `--mu-button-inverse` | Text on the solid background |
| `--mu-button-inverse-filter` | CSS filter that gives the inverse color to the grey icons (chevron, loading) |
| `--mu-button-text` / `--mu-button-text-hover` | Text and border of the outline and link styles |
| `--mu-button-focus` | Focus ring |

---

## Accessibility

- A focused button shows a ring (`--mu-outline-width`) in the `-focus` color of its role; `.btn` adds a 2px outline on `:focus-visible`.
- Use `<button>` for actions and `<a>` for navigation.
- A link with `aria-disabled="true"` should also lose its `href`, or have it ignored by the application.

---

> See also: [µLink](mu.link.md) · [µGroup](mu.group.md) · [µForms](mu.forms.md)

→ [See example](../examples/button.html)
