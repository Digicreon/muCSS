<p align="center"><a href="https://mucss.org/" target="_blank">
	<img src="https://static.digicreon.com/main/mucss/mucss-icon-128x128.png" alt="µCSS logo">
</a></p>

# µCSS

Full-featured themeable CSS framework with no dependency.

## Features

- **20 color themes**: one CSS file per theme, ready to use, light and dark modes
- **Custom themes from one color**: a generator computes every color of a theme by contrast (WCAG 2), in PHP or JavaScript
- **3 density modes**: default (applications), compact (data screens), comfortable (content sites)
- **Right to left**: `dir="rtl"` mirrors every component with a side
- **12-column responsive grid**: 6 breakpoints, offsets, ordering, display utilities
- **18 UI components**: Accordion, Alert, Badge, Breadcrumb, Button, Card, Forms, Hero, Modal, Nav, Pagination, Progress, Skeleton, Spinner, Table, Toast, Tabs, Var
- **Utility classes**: color (text, background, border), positioning (sticky, fixed)
- **Pure CSS**: no JavaScript dependency, plain CSS without preprocessor
- **Old browsers supported**: Chrome 49+, Firefox 31+, Safari 10+, Edge 16+

## What's new in 2.0

- µCSS no longer depends on Pico CSS: the code derived from Pico is part of the µCSS sources.
- New color engine: a palette of 380 colors computed in OKLCH, and themes whose colors are chosen by contrast; custom themes from one color (see [Build](#build)).
- Density modes: default (16px), compact (14px) and comfortable (18px) (see [Density modes](#density-modes)).
- One button class system (`.btn-{role}`, `.btn-outline`, `.btn-cancel`, `.btn-link`); the Pico classes `.secondary`, `.contrast` and `.outline` are gone. Colored links use `.c-{role}`.
- Solid backgrounds use `--mu-{role}-fill` (`--mu-{role}-background` is the light tint); the color variables have two levels (values `--mu-{name}-light` / `-dark`, then the variables of the current mode).
- Right-to-left support for every component with a side: fields, nav, dropdowns, accordion, alerts, badges, grid offsets (see [Right to left](#right-to-left)).
- The Pico `.grid` class is gone: use the µCSS grid (`.row`, `.col-*`). The Pico `table.striped` class is gone too: use `.table-striped`.
- `dist/` files come readable (`.css`) and minified (`.min.css`), plus `split/` files (structure, theme colors) and the optional palette.

## Installation

### CDN (jsDelivr)

```html
<!-- Default theme (azure) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@digicreon/mucss/dist/mu.min.css">

<!-- Or pick a specific color theme -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@digicreon/mucss/dist/mu.violet.min.css">
```

### npm

```bash
npm install @digicreon/mucss
```

### Local

```html
<!-- Default theme (azure) -->
<link rel="stylesheet" href="dist/mu.min.css">

<!-- Or pick a specific color theme -->
<link rel="stylesheet" href="dist/mu.violet.min.css">
```

Each file is self-contained (native elements + colors + grid + all components). Every file comes readable (`.css`) and minified (`.min.css`): use the minified one in production.

Other files of `dist/`:

- `split/mu.core.css` (structure, no colors) and `split/mu.color.{name}.css` (colors of a theme, CSS variables only): `mu.{name}.css` is exactly the first followed by the second, so the structure can be cached once for several themes, or followed by the colors of a custom theme.
- `mu.palette.css` (optional): the 380 colors of the palette (20 families, shades 50 to 950) as variables (`--mu-color-red-500`) and classes (`.c-red-500`, `.bg-red-500`, `.border-red-500`).

## Available themes

See [documentation/mu.theme.md](documentation/mu.theme.md) for the colors of each theme, the palette and custom themes.

| | | | |
|---|---|---|---|
| azure (default) | red | pink | fuchsia |
| purple | violet | indigo | blue |
| cyan | jade | green | lime |
| yellow | amber | pumpkin | orange |
| sand | grey | zinc | slate |

## µCSS components

| Component | Description | Example |
|-----------|-------------|---------|
| Accordion | Collapsible sections using `<details>` | [accordion.html](examples/accordion.html) |
| Alert | Notification banners, 11 colors, dismissible | [alert.html](examples/alert.html) |
| Badge | Inline labels, pills, outline, attached | [badge.html](examples/badge.html) |
| Breadcrumb | Navigation trail, 4 separator styles, boxed | [breadcrumb.html](examples/breadcrumb.html) |
| Button | 11 colors (`.btn-{role}`), outline, cancel, link, 3 sizes, disabled | [button.html](examples/button.html) |
| Card | Colored `<article>` with header/footer | [card.html](examples/card.html) |
| Forms | Input sizes (sm/lg) and validation states | [forms.html](examples/forms.html) |
| Hero | Full-width hero sections, 11 colors, gradient | [hero.html](examples/hero.html) |
| Modal | Dialog sizes (sm/default/lg/fullscreen) | [modal.html](examples/modal.html) |
| Nav | Responsive navbar, burger menu, colored, sticky/fixed | [nav.html](examples/nav.html) |
| Pagination | Aligned, sized, borderless, responsive | [pagination.html](examples/pagination.html) |
| Progress | Colored progress bars | [progress.html](examples/progress.html) |
| Skeleton | Loading placeholders, text, title, avatar, image | [skeleton.html](examples/skeleton.html) |
| Spinner | Loading spinners, 11 colors, 3 sizes | [spinner.html](examples/spinner.html) |
| Table | Hover, striped, bordered, compact | [table.html](examples/table.html) |
| Toast | Fixed-position notifications, 6 positions, 11 colors | [toast.html](examples/toast.html) |
| Tabs | Standard, pills, aligned, fullwidth | [tabs.html](examples/tabs.html) |
| Var | Style `<var>` like `<code>`/`<kbd>`/`<samp>`, with italic | |

## Native elements

| Component | Description | Example |
|-----------|-------------|---------|
| Typography | Headings, blockquote, lists, code, kbd, mark | [typography.html](examples/typography.html) |
| Tooltip | `data-tooltip` with 4 placements | [tooltip.html](examples/tooltip.html) |
| Dropdown | `<details class="dropdown">` menus | [dropdown.html](examples/dropdown.html) |
| Group | Input/button groups via `role="group"` | [group.html](examples/group.html) |
| Loading | Loading states via `aria-busy="true"` | [loading.html](examples/loading.html) |
| Switch | Toggle switches via `<input role="switch">` | [switch.html](examples/switch.html) |
| Checkbox & Radio | Checkboxes, radios, indeterminate, validation | [checkbox-radio.html](examples/checkbox-radio.html) |
| Range | Range sliders with output | [range.html](examples/range.html) |
| Forms (advanced) | Color, date, time, file, search, helper text | [forms-advanced.html](examples/forms-advanced.html) |

## Grid

Flexbox 12-column grid with 6 breakpoints:

| Breakpoint | Prefix | Min-width |
|------------|--------|-----------|
| Default | `col-` | 0 |
| Small | `col-sm-` | 576px |
| Medium | `col-md-` | 768px |
| Large | `col-lg-` | 1024px |
| Extra-large | `col-xl-` | 1280px |
| Extra-extra-large | `col-xxl-` | 1536px |

```html
<div class="row">
  <div class="col-12 col-md-6 col-lg-4">Responsive column</div>
  <div class="col-12 col-md-6 col-lg-8">Responsive column</div>
</div>
```

Offsets (`offset-{n}`, `offset-md-{n}`...), ordering (`order-first`, `order-md-2`...) and display utilities (`d-none`, `d-md-block`...) are included.

See [grid example](examples/grid.html).

## Utilities

### Color classes

34 utility classes for text, background, and border colors:

- `.c-{role}`: text color (`.c-primary`, `.c-success`, …); on a link, also the underline and the hover color
- `.bg-{role}`: solid background of the role, with its own inverse text (black or white, chosen by contrast), also on links
- `.border-{role}`: border color
- `.c-inverse`: inverse text of the primary color, for text on its solid fill

On `<nav>` or its parent (e.g. `<header>`), `.bg-*` classes also apply a gradient, computed by the build and checked for contrast like the solid background (the parent needs `:has()`; older browsers keep the solid background).

### Positioning

| Class | Effect |
|-------|--------|
| `.sticky-top` | Sticks to top on scroll (stays in flow) |
| `.fixed-top` | Fixed to viewport top (out of flow) |
| `.fixed-bottom` | Fixed to viewport bottom (out of flow) |

On `<nav>`, these classes automatically add `z-index` and `box-shadow`.

### Cursor

| Class | Effect |
|-------|--------|
| `.clickable` | Pointer cursor on hover (for JS-interactive elements) |

## Dark mode

µCSS supports three modes:

```html
<!-- Automatic (follows OS preference) -->
<html>

<!-- Force light -->
<html data-theme="light">

<!-- Force dark -->
<html data-theme="dark">
```

## Density modes

The `data-density` attribute on `<html>` changes the sizes and spacings (all in `rem`):

```html
<!-- Default: applications, 16px root font size -->
<html>

<!-- Screens full of data: 14px -->
<html data-density="compact">

<!-- Content sites: 18px -->
<html data-density="comfortable">
```

The weights, borders, shadows and radius stay the same. See [documentation/mu.density.md](documentation/mu.density.md).

## Right to left

The `dir="rtl"` attribute on `<html>` mirrors the components: field icons and `select` chevron, checkboxes and switches, groups, nav and burger menu, breadcrumb, dropdown and accordion chevrons, alert and modal close buttons, attached badges, loading indicator, blockquote border, `.hero-start`, grid offsets.

```html
<html lang="ar" dir="rtl">
```

To mirror only a part of a page, put `dir="rtl"` on a container (`<div>`, `<section>`, `<form>`…): the components inside it are mirrored, not the container itself.

The toast positions (`.toast-top-right`…) and the tooltip positions (`data-placement`) stay physical. See [documentation/mu.rtl.md](documentation/mu.rtl.md) and [examples/rtl.html](examples/rtl.html).

## Browser support

Chrome 49+, Firefox 31+, Safari 10+ and Edge 16+ (browsers supporting CSS variables). Recent features are only used for comfort, with a fallback: for example, older browsers show the focus ring after a click too, and ignore the operating system's dark mode (`data-theme="dark"` works).

- Modals use the native `<dialog>` element: browsers older than Chrome 37, Firefox 98, Safari 15.4 and Edge 79 need a JavaScript polyfill.
- µCSS does not style the content of Web Components (Shadow DOM).

## Build

Requires PHP. No other dependencies (the theme generator also exists in JavaScript, see below).

```bash
php build/mu-build.php              # Build all 20 themes into dist/ (readable and minified)
php build/mu-build.php --list       # List themes and base files
php build/mu-build.php --no-check   # Skip the browser baseline check
```

The build also writes the recap page of each theme (`examples/theme-*.html`, from `build/mu.theme.template.html`: the colors of the theme, then all the components) and the list of the themes in `examples/index.html`.

### Custom theme

A theme only needs a primary color. A color is a palette family (`red`), a palette shade (`red-250`) or a hex color (`#3a5ccc`); a shade or a hex color is kept as is for the solid backgrounds (buttons, badges), and the other colors of the role are computed to reach the contrasts.

The generator also runs online, in the browser: [mucss.org/generator](https://mucss.org/generator) previews the theme and gives its files.

```bash
php build/mu-theme.php --primary=#3a5ccc                    # Theme colors (CSS variables) on the standard output
php build/mu-theme.php --primary=red-250 --harmony=analogous --output=my-colors.css
php build/mu-theme.php --help                               # All the options
```

The same keys can be given as a JSON file (`--theme=my-theme.json`), which also builds a full stylesheet:

```json
{ "name": "brand", "primary": "#3a5ccc", "contrast": "pink", "harmony": "complementary", "neutral": "auto" }
```

```bash
php build/mu-build.php --theme=my-theme.json --output=mu.brand.css
php build/mu-build.php --theme=my-theme.json --output=mu.brand.css --page=brand.html
```

`--page` writes the recap page of the theme: the text, fill and tint of each role with their hex values in light and dark modes, the warnings, then all the components. Without `--output`, the page contains the stylesheet.

The colors alone (`mu-theme.php`) can also follow `dist/split/mu.core.min.css`, in a second `<link>` or concatenated to it.

- `contrast` and `accent`, when missing, come from the `harmony`: `triadic` (default, ±120° from the primary hue), `split` (±150°), `complementary` (180° and 90°), `analogous` (±30°), `monochrome` (same hue, darker and lighter), or two angles (`--harmony=180,90`).
- `secondary` (muted primary), `tertiary` (neutral) and the semantic roles are derived too; the semantic roles keep away from the primary and from the derived hues.
- `neutral` (surfaces and greys) is `violet` by default; `auto` takes the hue of the primary.

Without PHP, the same generator runs on Node.js, with the same options and the same output, plus the full stylesheet and the recap page (it needs the built `dist/split/mu.core.css`, part of the repository):

```bash
node build/mu-theme.mjs --primary=#3a5ccc                   # Same as mu-theme.php
node build/mu-theme.mjs --theme=my-theme.json --bundle=mu.brand.css --page=brand.html
```

`--bundle` writes the full stylesheet (minified, unless `--no-minify`), exactly what `mu-build.php --output` writes. The JavaScript modules (`build/lib/MuColor.js`, `MuPalette.js`, `MuTheme.js`) have no dependency and no file access: they also run in browsers. The generator is not published as a package: take it from this repository.

### Tests

```bash
php tests/themes/mu-theme-test.php            # Theme generator: input themes give exactly the expected colors
php tests/themes/mu-theme-test.php --update   # Rewrite the expected files after an intended change
node tests/themes/mu-theme-test.mjs           # Same tests on the JavaScript generator (same expected files)
node tests/themes/mu-theme-test.mjs --browser # The same, computed in headless Chrome
php tests/visual/mu-visual.php capture <set>  # Capture every example page (headless Chrome)
php tests/visual/mu-visual.php compare <ref> <set>
```

## Project structure

```
mucss/
  build/
    mu-build.php          # Build script
    mu.rules.json         # Color rules: palette, neutral surfaces, roles, contrast checks
    mu.theme.json         # 20 theme definitions
    mu-palette.php        # Prints the palette (380 colors)
    mu-theme.php          # Theme generator
    mu-theme.mjs          # Theme generator, JavaScript version (Node.js)
    mu.color.template.css # Template of the theme colors
    mu.theme.template.html # Template of the theme recap pages
    lib/                  # Color math, palette and theme engine (MuColor, MuPalette, MuTheme), in PHP and JS
    mu.manifest.json      # Ordered list of the CSS files
    mu-compat.php         # Browser baseline checker
  css/
    mu.base.css           # Root variables, document, landmarks
    mu.typography.css     # Text elements (also mu.links.css, mu.code.css)
    mu.forms*.css         # Form elements
    mu.accessibility.css  # Cursors, reduced motion
    mu.grid.css           # Containers and 12-column grid
    mu.colors.css         # Color utility classes
    mu.utilities.css      # Display and positioning utilities
    mu.component.*.css    # Components, one file each
  dist/                   # Build output (86 CSS files, see Installation)
  documentation/          # Component and feature documentation
  examples/               # HTML demos for each component
  tests/themes/           # Reference tests of the theme generator
  tests/visual/           # Visual regression tool
```

## Color roles

Each theme maps 11 semantic roles to color families:

**primary** · **secondary** · **tertiary** · **contrast** · **spark** · **accent** · **pop** · **success** · **info** · **warning** · **error**

Only `primary` is needed: `contrast` and `accent` come from a color harmony, `secondary` is the muted primary, `tertiary` comes from the neutral color, and the semantic roles keep away from the hues of the theme. `pop` and `spark` are the light variants of `accent` and `contrast`; they cannot be set in a theme. The surfaces and greys come from the `neutral` color (`violet` by default), not from a role.

See [documentation/mu.colors.md](documentation/mu.colors.md) for the variables of each role, and [Utilities](#utilities) for the color classes.

## Contributors

- [Amaury Bouchard](https://github.com/Amaury): author
- [nullterminated](https://github.com/nullterminated): digicreon/mujs#8
- [azmeuk](https://github.com/azmeuk): picocss/pico#701, picocss/pico#700
- [Frozenlock](https://github.com/Frozenlock): picocss/pico#540
- [Yohn](https://github.com/Yohn): picocss/pico#663, picocss/pico#664, picocss/pico#665
- [Bleksak](https://github.com/Bleksak): picocss/pico#715
- [ManiShah7](https://github.com/ManiShah7): picocss/pico#694 (fix for picocss/pico#678)
- [irfanfadilah](https://github.com/irfanfadilah): picocss/pico#651
- [gustav-langer](https://github.com/gustav-langer): picocss/pico#561

## License

See [LICENSE](LICENSE). µCSS is derived from [Pico CSS](https://picocss.com/) v2.1.1 (MIT License).
