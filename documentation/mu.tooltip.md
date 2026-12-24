# µTooltip

**µTooltip** provides pure CSS tooltips via the `data-tooltip` attribute, styled by [µCSS](.). No JavaScript is required: tooltips appear on hover or focus.

---

## Basic usage

Add the `data-tooltip` attribute to any HTML element to display a tooltip on hover. By default, the tooltip appears above the element.

```html
<span data-tooltip="This is a tooltip">Hover me</span>
```

An element with a tooltip that is not a link, a button or a field gets a dotted bottom border and a "help" cursor, so that the reader knows there is something to hover.

---

## Placement

The `data-placement` attribute controls the tooltip position. Four positions are available:

| Value | Position |
|---|---|
| `top` | Above (default) |
| `bottom` | Below |
| `left` | To the left |
| `right` | To the right |

```html
<span data-tooltip="Top tooltip" data-placement="top">Top</span>
<span data-tooltip="Bottom tooltip" data-placement="bottom">Bottom</span>
<span data-tooltip="Left tooltip" data-placement="left">Left</span>
<span data-tooltip="Right tooltip" data-placement="right">Right</span>
```

---

## On buttons

Tooltips work on buttons to provide additional context about the action.

```html
<button data-tooltip="Save your changes">Save</button>
<button class="btn-outline btn-error"
        data-tooltip="This action cannot be undone"
        data-placement="bottom">Delete</button>
```

---

## On links

Add a tooltip to a link to describe the destination or action.

```html
<p>Visit the <a href="#" data-tooltip="Go to the homepage">homepage</a>
or check the <a href="#" data-tooltip="Read the full documentation"
data-placement="bottom">documentation</a>.</p>
```

---

## On form fields

Tooltips can guide the user in a form. Browsers do not draw the `::before` and `::after` pseudo-elements of an `<input>`, so put the tooltip on an element next to the field, such as a help marker in its label:

```html
<label>Username <span data-tooltip="Must be 3-20 characters">(?)</span>
    <input type="text" placeholder="Enter username">
</label>
```

---

## Long text and line breaks

Long tooltip text wraps automatically (max-width: 20rem). You can also force explicit line breaks using `&#10;` in the attribute:

```html
<span data-tooltip="Line 1&#10;Line 2&#10;Line 3">Multiline tooltip</span>
```

---

## Appearance

- The tooltip uses the inverted surface of the theme (`--mu-inverted-background`, `--mu-inverted-color`): dark in light mode, light in dark mode, readable whatever the theme colors. Set `--mu-tooltip-background-color` and `--mu-tooltip-color` to give the tooltips other colors.
- An element with `data-tooltip` is displayed as `inline-block`, so that the tooltip is placed correctly in every browser.
- A busy element (`aria-busy="true"`) shows its loading indicator instead of its tooltip (both use `::before`).

---

## Attribute summary

| Attribute | Required | Description |
|---|---|---|
| `data-tooltip` | Yes | Text displayed in the tooltip |
| `data-placement` | No | Position: `top` (default), `bottom`, `left`, `right` |

---

## Accessibility

- Tooltips are keyboard accessible via focus (`:focus` in addition to `:hover`).
- The `data-tooltip` content is read by assistive technologies.
- Avoid placing essential information only in a tooltip; the content should remain understandable without hover interaction.

---

> See also: [µLink](mu.link.md)

→ [See example](../examples/tooltip.html)
