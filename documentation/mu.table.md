# µTable

**µTable** provides the table styles of the [µCSS](.) framework: the default table, and classes for hover highlights, striped rows, bordered cells and compact padding.

---

## Default table

A `<table>` takes the full width of its container, with a 1px separator under each row (`--mu-table-border-color`) and tabular figures (digits of the same width, aligned in columns). The column headers (`<thead>`) are smaller (`0.8125rem`), in the muted color, weight 600, on a light background (`--mu-table-head-background-color`).

```html
<table>
    <thead>
        <tr><th>Product</th><th>Quantity</th><th>Price</th></tr>
    </thead>
    <tbody>
        <tr><td>Keyboard</td><td>12</td><td>49.90</td></tr>
        <tr><td>Mouse</td><td>148</td><td>19.00</td></tr>
        <tr><td>Screen</td><td>7</td><td>311.50</td></tr>
    </tbody>
</table>
```

The cell padding is `--mu-table-cell-spacing-vertical` / `-horizontal` (`0.5rem 1rem` by default, `0.375rem 0.625rem` in the compact [density mode](mu.density.md)).

---

## Usage

Apply one or more modifier classes directly on the `<table>` element:

```html
<table class="table-hover">
    <thead>
        <tr><th>Name</th><th>Role</th><th>Status</th></tr>
    </thead>
    <tbody>
        <tr><td>Alice</td><td>Developer</td><td>Active</td></tr>
        <tr><td>Bob</td><td>Designer</td><td>Active</td></tr>
        <tr><td>Charlie</td><td>Manager</td><td>Away</td></tr>
    </tbody>
</table>
```

---

## Variants

### Hover

Highlights a row when the user hovers over it.

```html
<table class="table-hover">
    ...
</table>
```

### Striped

Applies an alternating background on odd rows for better readability. In recent browsers, hidden rows (`hidden` attribute) are skipped, so the alternation stays correct. The Pico `table.striped` class is gone in µCSS 2.0.

```html
<table class="table-striped">
    ...
</table>
```

### Bordered

Adds a 1px border around the table and every cell, and a 2px line under the column headers.

```html
<table class="table-bordered">
    ...
</table>
```

### Compact

Reduces cell padding to `0.25rem 0.5rem` for denser data display, whatever the density mode.

```html
<table class="table-compact">
    ...
</table>
```

---

## Combining variants

All modifier classes can be combined freely. Common combinations:

### Hover + bordered

```html
<table class="table-hover table-bordered">
    <thead>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>
    </thead>
    <tbody>
        <tr><td>1</td><td>Alice</td><td>alice@example.com</td><td>Developer</td></tr>
        <tr><td>2</td><td>Bob</td><td>bob@example.com</td><td>Designer</td></tr>
    </tbody>
</table>
```

### Compact + bordered

```html
<table class="table-compact table-bordered">
    <thead>
        <tr><th>Key</th><th>Value</th><th>Type</th></tr>
    </thead>
    <tbody>
        <tr><td>host</td><td>localhost</td><td>string</td></tr>
        <tr><td>port</td><td>8080</td><td>integer</td></tr>
    </tbody>
</table>
```

### Striped + hover + bordered

```html
<table class="table-striped table-hover table-bordered">
    ...
</table>
```

---

## Class reference

| Class | Effect |
|---|---|
| `.table-hover` | Background highlight on row hover (`--mu-table-row-hover-background-color`) |
| `.table-striped` | Alternating background on odd rows (`--mu-table-row-stripped-background-color`) |
| `.table-bordered` | 1px solid border on table, `<th>`, and `<td>` (`--mu-table-bordered-border-color`) |
| `.table-compact` | Reduced padding: `0.25rem 0.5rem` |

---

## Responsive tables

For tables wider than their container, wrap them in a scrollable `<div>`:

```html
<div class="overflow-auto">
    <table class="table-bordered">
        ...
    </table>
</div>
```

---

## Implementation note

The base styles set `background-color` on individual `<th>` and `<td>` cells rather than on `<tr>` rows. For this reason, `.table-hover` and `.table-striped` target `th` and `td` elements directly instead of `tr`. This ensures the hover and stripe backgrounds correctly override default cell styles.

The colors of the rows and borders come from the neutral color of the theme; `--mu-table-bordered-border-color` is darker than the row separators, for visible but not heavy cell borders.

---

## Accessibility

- Use `<caption>` to provide a descriptive title for the table.
- Use `<thead>`, `<tbody>`, and `<tfoot>` to group rows semantically.
- Use `scope="col"` on header cells in `<thead>` and `scope="row"` on row headers.
- For complex tables, use `aria-describedby` to reference a longer description.
- Avoid using tables for layout: only use them for tabular data.

---

> See also: [µForms](mu.forms.md) · [µGrid](mu.grid.md)

→ [See example](../examples/table.html)
