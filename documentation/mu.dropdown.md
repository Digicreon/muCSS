# µDropdown

**µDropdown** provides pure CSS dropdown menus via the `<details class="dropdown">` element, styled by [µCSS](.). No JavaScript is required: the browser opens and closes the menu, and a click outside closes it (see below).

---

## Basic usage

A dropdown is built with `<details class="dropdown">`. The `<summary>` serves as the trigger and the `<ul>` list contains the options.

```html
<details class="dropdown">
    <summary>Select an option</summary>
    <ul>
        <li><a href="#">Option 1</a></li>
        <li><a href="#">Option 2</a></li>
        <li><a href="#">Option 3</a></li>
    </ul>
</details>
```

---

## Button style

Add `role="button"` to the `<summary>` to give it the appearance of a button.

```html
<details class="dropdown">
    <summary role="button">Actions</summary>
    <ul>
        <li><a href="#">Edit</a></li>
        <li><a href="#">Duplicate</a></li>
        <li><a href="#">Archive</a></li>
        <li><a href="#">Delete</a></li>
    </ul>
</details>
```

---

## Colors and styles

The button classes work on the `<summary role="button">`: `.btn-{role}` for the 11 color roles, and the styles `.btn-outline` and `.btn-cancel` (see [µButton](mu.button.md)):

| Class | Appearance |
|-------|------------|
| *(none)* | Solid primary (default) |
| `.btn-{role}` | Solid, in the color of the role (`secondary`, `tertiary`, `contrast`, `spark`, `accent`, `pop`, `success`, `info`, `warning`, `error`) |
| `.btn-outline` | Outline, with a role class or primary |
| `.btn-cancel` | Secondary outline |

```html
<details class="dropdown">
    <summary role="button">Primary</summary>
    <ul>
        <li><a href="#">Item A</a></li>
        <li><a href="#">Item B</a></li>
    </ul>
</details>

<details class="dropdown">
    <summary role="button" class="btn-secondary">Secondary</summary>
    <ul>
        <li><a href="#">Item A</a></li>
        <li><a href="#">Item B</a></li>
    </ul>
</details>

<details class="dropdown">
    <summary role="button" class="btn-outline btn-success">Outline success</summary>
    <ul>
        <li><a href="#">Item A</a></li>
        <li><a href="#">Item B</a></li>
    </ul>
</details>
```

On a solid button, the chevron takes the inverse color of the role.

---

## Select replacement

A dropdown can serve as a styled alternative to a native `<select>` by placing it inside a `<label>`.

```html
<label>Choose a fruit
    <details class="dropdown">
        <summary>Pick one...</summary>
        <ul>
            <li><a href="#">Apple</a></li>
            <li><a href="#">Banana</a></li>
            <li><a href="#">Cherry</a></li>
            <li><a href="#">Mango</a></li>
            <li><a href="#">Orange</a></li>
        </ul>
    </details>
</label>
```

**Note:** unlike a native `<select>`, the selected value is not managed automatically. A minimum of application JavaScript is required to update the `<summary>` text after selection.

---

## Structure

```
<details class="dropdown">
    <summary [role="button"] [class="btn-*"]>Trigger text</summary>
    <ul>
        <li><a href="#">Menu item</a></li>
        ...
    </ul>
</details>
```

| Element | Role |
|---------|------|
| `<details class="dropdown">` | Dropdown container |
| `<summary>` | Trigger (text or button) |
| `<summary role="button">` | Trigger with button appearance |
| `<ul>` | Options list |
| `<li><a>` | Clickable menu item |

---

## Accessibility

- The component relies on the native `<details>`/`<summary>` element, which is keyboard accessible by default (opens via `Enter` or `Space`).
- The `role="button"` attribute on `<summary>` informs assistive technologies that the element acts as a button.
- A click outside the menu closes it. This is not a native behavior of `<details>`: when a dropdown is open, µCSS stretches an invisible layer over the whole page (`details.dropdown[open] > summary::before`), so a click anywhere else lands on the `<summary>` and closes the menu. A nested dropdown has no such layer (it would cover the outer menu): a click outside closes the outer one.
- The `Escape` key does not close a `<details>` element: add it in your JavaScript if needed.

> See also: [µNav](mu.nav.md) · [µButton](mu.button.md)

→ [See example](../examples/dropdown.html)
