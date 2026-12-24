# µForms (advanced)

**µForms (advanced)** describes the specialized native input types styled by [µCSS](.). These include color pickers, date/time inputs, file uploads, search fields, and other input types, all styled automatically without additional classes.

---

## Color picker

The `<input type="color">` renders a native color picker widget.

```html
<label>Pick a color
    <input type="color" value="#0172ad">
</label>
```

---

## Date & time inputs

µCSS styles all native date and time input types consistently: a calendar icon (a clock for `time`) is shown at the end of the field. Firefox keeps its own native icon.

```html
<label>Date
    <input type="date">
</label>
<label>Time
    <input type="time">
</label>
<label>Date and time
    <input type="datetime-local">
</label>
<label>Month
    <input type="month">
</label>
<label>Week
    <input type="week">
</label>
```

| Input type | Description |
|---|---|
| `date` | Date picker (year-month-day) |
| `time` | Time picker (hours-minutes) |
| `datetime-local` | Combined date and time picker |
| `month` | Month and year picker |
| `week` | Week and year picker |

---

## File upload

The `<input type="file">` renders a styled file selection button, in the colors of the secondary role, followed by the file name in a muted color. Add `multiple` to allow selecting more than one file.

```html
<label>Choose a file
    <input type="file">
</label>
<label>Multiple files
    <input type="file" multiple>
</label>
```

---

## Search

The `<input type="search">` renders a text field with a search-specific style: fully rounded ends (pill shape) and a magnifier icon at the start of the field (some browsers also add a clear button).

```html
<label>Search
    <input type="search" placeholder="Search...">
</label>
```

### Search with group

Wrap a search input and button inside a `<div role="search">` for a grouped search bar layout, with rounded ends (see [µGroup](mu.group.md#search-group)).

```html
<div role="search">
    <input type="search" placeholder="Search...">
    <button>Go</button>
</div>
```

---

## Other input types

µCSS styles several additional input types natively.

```html
<label>Number
    <input type="number" value="42" min="0" max="100">
</label>
<label>URL
    <input type="url" placeholder="https://example.com">
</label>
<label>Telephone
    <input type="tel" placeholder="+1 (555) 123-4567">
</label>
<label>Password
    <input type="password" value="secret123">
</label>
```

---

## Disabled & readonly

Use `disabled` to prevent all interaction, or `readonly` to allow selection and copying but prevent editing. A disabled field is shown at 65% opacity (`--mu-form-element-disabled-opacity`, shared with the buttons), as are the fields of a `<fieldset disabled>`. A readonly field keeps its normal border and background when focused, without focus ring.

```html
<label>Disabled input
    <input type="text" value="Cannot edit" disabled>
</label>
<label>Readonly input
    <input type="text" value="Read only" readonly>
</label>
```

| Attribute | User can select text | User can edit | Submitted with form |
|---|---|---|---|
| `disabled` | No | No | No |
| `readonly` | Yes | No | Yes |

---

## Validation states & helper text

Use `aria-invalid` to indicate validation state visually. Add a `<small>` element right after the field (inside the `<label>` or not) for helper or error messages. A helper text is shown in a muted color; it also works after a `<select>`, a `<textarea>`, a `<fieldset>` or a group (`role="group"`, `role="search"`).

```html
<label>Email
    <input type="email" placeholder="user@example.com" aria-invalid="true">
    <small>Please enter a valid email address.</small>
</label>
<label>Username
    <input type="text" value="johndoe" aria-invalid="false">
    <small>Username is available.</small>
</label>
```

| `aria-invalid` value | Visual feedback |
|---|---|
| `"true"` | Error border, focus ring and icon; helper text in `--mu-del-color` |
| `"false"` | Success border, focus ring and icon; helper text in `--mu-ins-color` |

The icon is shown in text fields and textareas (not in selects, nor in date and time fields, which keep their own icon). After a group, the helper text takes the validation color of the fields it contains (in recent browsers).

---

## Accessibility

- Always wrap inputs in a `<label>` to provide an accessible name.
- Use `aria-invalid` to communicate validation state to screen readers.
- The `<small>` helper text following an input is visually associated; for explicit screen reader association, use `aria-describedby`.
- `disabled` and `readonly` states are natively communicated to assistive technologies.
- The `role="search"` landmark on the search group container helps screen readers identify the search region.
- File inputs announce the selected file name(s) to screen readers.
- Date and time pickers use native browser widgets that provide built-in keyboard and screen reader support.

---

> See also: [µForms](mu.forms.md) · [µGroup](mu.group.md)

→ [See example](../examples/forms-advanced.html)
