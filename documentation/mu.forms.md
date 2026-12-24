# µForms

**µForms** provides form controls with size variants and validation states, part of the [µCSS](.) framework. It applies to `<input>`, `<textarea>`, and `<select>` elements.

---

## Labels and fields

Fields take the full width of their container. A `<label>` (and the `<legend>` of a `<fieldset>`) is displayed as a block, with a weight of 500 (`--mu-form-label-font-weight`). A field placed inside its label gets a small top margin.

```html
<label>Email
    <input type="email" placeholder="user@example.com">
</label>
```

---

## Input sizes

Two size modifiers adjust padding and font size. Without a size class, the default styling applies.

```html
<label>Small input
    <input type="text" class="input-sm" placeholder="Small input">
</label>
<label>Default input
    <input type="text" placeholder="Default input">
</label>
<label>Large input
    <input type="text" class="input-lg" placeholder="Large input">
</label>
```

### Size reference

The padding of the fields is `--mu-form-element-spacing-vertical` / `-horizontal`, the same as the buttons, so a field and a button side by side have the same height. The sizes are derived from it, and follow the [density mode](mu.density.md):

| Class | Padding | Default density | Font size |
|---|---|---|---|
| `.input-sm` | field padding × 0.5 (vertical), × 0.625 (horizontal) | `0.21875rem 0.46875rem` | `0.8125rem` |
| *(default)* | field padding | `0.4375rem 0.75rem` | `1rem` |
| `.input-lg` | vertical field padding × `--mu-form-element-lg-scale` (1.5; 1 in the comfortable mode) | `0.65625rem 0.75rem` | `1.125rem` |

The classes apply to `input`, `textarea` and `select`.

---

## Textarea sizes

```html
<label>Small textarea
    <textarea class="input-sm" placeholder="Small textarea"></textarea>
</label>
<label>Large textarea
    <textarea class="input-lg" placeholder="Large textarea"></textarea>
</label>
```

---

## Select sizes

```html
<label>Small select
    <select class="input-sm">
        <option>Option 1</option>
        <option>Option 2</option>
    </select>
</label>
<label>Large select
    <select class="input-lg">
        <option>Option 1</option>
        <option>Option 2</option>
    </select>
</label>
```

---

## Validation states

µForms provides two validation classes that set border color and focus ring color. For error states, use the native `aria-invalid="true"` attribute (built-in); `aria-invalid="false"` marks a valid field.

```html
<label>Success
    <input type="text" class="input-success" value="Valid value">
</label>
<label>Warning
    <input type="text" class="input-warning" value="Needs attention">
</label>
<label>Error (native)
    <input type="text" aria-invalid="true" value="Invalid value">
</label>
```

### Validation reference

| Class / Attribute | Border color | Focus ring color |
|---|---|---|
| `.input-success` | `--mu-success` | `--mu-success-focus` |
| `.input-warning` | `--mu-warning` | `--mu-warning-focus` |
| `aria-invalid="true"` | `--mu-form-element-invalid-border-color` | `--mu-form-element-invalid-focus-color` |
| `aria-invalid="false"` | `--mu-form-element-valid-border-color` | `--mu-form-element-valid-focus-color` |

With `aria-invalid`, text fields and textareas also show an icon at the end of the field, and the helper text that follows them takes the matching color (see [µForms (advanced)](mu.forms-advanced.md#validation-states--helper-text)).

---

## Validation on textarea

```html
<label>Success textarea
    <textarea class="input-success">This content is valid.</textarea>
</label>
<label>Warning textarea
    <textarea class="input-warning">This content needs review.</textarea>
</label>
```

---

## Validation on select

```html
<label>Success select
    <select class="input-success">
        <option>Valid choice</option>
    </select>
</label>
<label>Warning select
    <select class="input-warning">
        <option>Needs review</option>
    </select>
</label>
```

---

## Combining size and validation

Size and validation classes can be used together on the same element:

```html
<label>Small + success
    <input type="text" class="input-sm input-success" value="Small valid">
</label>
<label>Large + warning
    <input type="text" class="input-lg input-warning" value="Large needs attention">
</label>
```

---

## CSS classes reference

| Class | Type | Description |
|---|---|---|
| `.input-sm` | Size | Smaller padding and font size |
| `.input-lg` | Size | Larger padding and font size |
| `.input-success` | Validation | Success border and focus ring |
| `.input-warning` | Validation | Warning border and focus ring |

---

## Accessibility

- Use `aria-invalid="true"` for error states (native support).
- Always wrap form controls inside `<label>` elements for proper association.
- Validation colors supplement, but do not replace, text-based error messages.

---

> See also: [µForms (advanced)](mu.forms-advanced.md) · [µGroup](mu.group.md) · [µCheckbox & Radio](mu.checkbox-radio.md)

→ [See example](../examples/forms.html)
