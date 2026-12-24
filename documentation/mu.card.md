# µCard

**µCard** provides colored card variants for the `<article>` element, part of the [µCSS](.) framework. It extends the default card styling with 11 color accents and automatic header/footer shading.

---

## Usage

Cards use the standard HTML `<article>` element. Add a color class to apply a colored variant with a tinted background.

```html
<article class="card-primary">
	<header>Card title</header>
	Card body content.
	<footer>Card footer</footer>
</article>
```

A card can contain any combination of `<header>`, body content, and `<footer>`. All three sections are optional.

### Body only

```html
<article class="card-info">
	<p>A simple card with content only, no header or footer.</p>
</article>
```

### Default card (no color)

Without a color class, `<article>` renders with the standard card styling:

```html
<article>
	<header>Standard card</header>
	This card uses the default styling without any color class.
	<footer>Footer</footer>
</article>
```

---

## Color variants

11 color classes are available, matching the µCSS color roles:

| Class             | Color role | Background                 |
|-------------------|------------|----------------------------|
| `.card-primary`   | Primary    | `--mu-primary-background`   |
| `.card-secondary` | Secondary  | `--mu-secondary-background` |
| `.card-tertiary`  | Tertiary   | `--mu-tertiary-background`  |
| `.card-contrast`  | Contrast   | `--mu-contrast-background`  |
| `.card-spark`     | Spark      | `--mu-spark-background`     |
| `.card-accent`    | Accent     | `--mu-accent-background`    |
| `.card-pop`       | Pop        | `--mu-pop-background`       |
| `.card-success`   | Success    | `--mu-success-background`   |
| `.card-info`      | Info       | `--mu-info-background`      |
| `.card-warning`   | Warning    | `--mu-warning-background`   |
| `.card-error`     | Error      | `--mu-error-background`     |

### Several variants

```html
<div class="row">
	<div class="col-12 col-md-6">
		<article class="card-primary">
			<header>Primary</header>
			Card body with primary accent.
			<footer>Card footer</footer>
		</article>
	</div>
	<div class="col-12 col-md-6">
		<article class="card-secondary">
			<header>Secondary</header>
			Card body with secondary accent.
			<footer>Card footer</footer>
		</article>
	</div>
	<div class="col-12 col-md-6">
		<article class="card-success">
			<header>Success</header>
			Card body with success accent.
			<footer>Card footer</footer>
		</article>
	</div>
	<div class="col-12 col-md-6">
		<article class="card-error">
			<header>Error</header>
			Card body with error accent.
			<footer>Card footer</footer>
		</article>
	</div>
</div>
```

---

## Visual structure

A card (`<article>`) has a 1px border (`--mu-card-border-color`), a light shadow (`--mu-card-box-shadow`) and the radius of every box (`--mu-border-radius`). Its padding is `--mu-block-spacing-vertical` / `-horizontal` (`1.25rem` by default, `1rem` in the compact and comfortable [density modes](mu.density.md)). The `<header>` and `<footer>` span the full width of the card, on a slightly shaded background (`--mu-card-sectioning-background-color`), with a separator line.

Colored cards apply the colors computed by the theme for their role:

| Part | Variable |
|------|----------|
| Background | `--mu-{role}-background` (light tint) |
| Header and footer background | `--mu-{role}-background-strong` (stronger tint) |
| Border and separators | `--mu-{role}-separator` |

The last content element of a card (e.g. a `<p>`) has no bottom margin, so the space before the bottom edge or the footer is only the card padding.

---

## CSS classes reference

| Class             | Description                                      |
|-------------------|--------------------------------------------------|
| `.card-primary`   | Primary color variant                            |
| `.card-secondary` | Secondary color variant                          |
| `.card-tertiary`  | Tertiary color variant                           |
| `.card-contrast`  | Contrast color variant                           |
| `.card-accent`    | Accent color variant                             |
| `.card-success`   | Success color variant                            |
| `.card-info`      | Info color variant                               |
| `.card-warning`   | Warning color variant                            |
| `.card-error`     | Error color variant                              |
| `.card-pop`       | Pop color variant (lighter accent)               |
| `.card-spark`     | Spark color variant (lighter contrast)           |

---

## Accessibility

- The `<article>` element is a semantic landmark: screen readers announce it as an article.
- Always include a heading (`<h2>` to `<h6>`) inside the card for screen reader navigation.
- Card `<header>` and `<footer>` are announced as part of the article structure.
- For clickable cards, make the heading link the primary interactive element rather than wrapping the entire card in `<a>`.

---

> See also: [µGrid](mu.grid.md) · [µHero](mu.hero.md)

→ [See example](../examples/card.html)
