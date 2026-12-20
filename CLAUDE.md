# CLAUDE.md: µCSS Project Instructions

## Project overview

µCSS is a CSS framework derived from PicoCSS v2 (MIT), part of the Temma-UI project. Version 2.0 (branch `v2`) makes it fully standalone: the Pico code now lives in µCSS source files. The build is PHP; the theme generator also exists in JavaScript (Node only runs its command and tests, never the build). CSS files are plain CSS (no preprocessor).

## Key files

- `build/mu-build.php`: main build script, generates themed CSS files into `dist/`
- `build/mu.manifest.json`: ordered list of the CSS files concatenated into `dist/split/mu.core.css` (the theme colors, CSS variables only, come after it); the order decides the cascade (tooltip must precede button and modal; the grid must follow the forms; nav must follow mu.colors and hero, breadcrumb must follow nav; accordion precedes nav, and has more specific rules for what it keeps inside it; card must follow modal and dropdown; mu.utilities comes last); every `css/mu.*.css` file must be listed
- `build/mu.rules.json`: color rules (palette: lightness and intensity of each shade, hue and intensity of each family; neutral surfaces; role colors; contrast checks); `build/lib/MuColor.php`: color math (OKLCH, sRGB gamut, WCAG contrast); `build/lib/MuPalette.php`: computes the 380 palette colors; `build/mu-palette.php [--format=css|json]` prints them
- `build/lib/MuTheme.php`: theme engine, called by the build: chooses the role and neutral colors by contrast, checks the contrasts of the rules (the build fails if one is missed), writes the variables on two levels (values `--mu-{name}-light` / `-dark` on `:root`, then light and dark blocks of `var()`); `--mu-{role}-background` is the light tint (alerts, colored cards; `-background-strong` for their header/footer, `-separator` for their borders), `--mu-{role}-fill` the solid background (buttons, checkboxes, badges, `.bg-*`) with `--mu-{role}-inverse` text, `--mu-{role}-gradient` the gradient of colored banners (nav, header, hero), `--mu-{role}-inverse-filter` the CSS filter that gives the inverse color to the grey icons of a solid button (chevron, loading)
- `build/mu.theme.json`: array of 20 theme definitions (primary, contrast, accent chosen by hand; secondary, tertiary, semantic roles and neutral are derived)
- `build/mu-theme.php`: theme generator (CLI over `MuTheme`). A theme only needs `primary`; a color is a family (`red`), a shade (`red-250`) or a hex color, and a shade or hex color is kept as the role fill (a weak text contrast on it is only a warning). Missing `contrast`/`accent` come from the harmony (`triadic` by default, `split`, `complementary`, `analogous`, `monochrome` or two angles; rules in `roles.harmony`); the semantic roles then avoid the primary and the derived hues (warning if still under 20°). `neutral` accepts `auto` (hue of the primary); `name` names the output
- `build/mu-theme.mjs`: the same CLI in Node over `MuTheme.js` (same options, same output and messages), plus `--bundle=FILE` (full stylesheet: `dist/split/mu.core.min.css` + minified colors, or readable with `--no-minify`; its `minify()` is a copy of the one in `mu-build.php`, keep them identical) and `--page=FILE` (recap page); both give exactly what `mu-build.php --theme=… --output=… --page=…` writes. The generators are not packaged (no npm, no Composer): users take them from the repository
- `build/mu.color.template.css` (theme colors) and `build/mu.theme.template.html` (theme recap page) are filled by `MuTheme::template()`: `{{key}}` markers; a multi-line value repeats the text before its marker on each line; a marker alone on its line with an empty value removes the line. The build writes the 20 `examples/theme-*.html` pages (never edit them by hand) and the theme list of `examples/index.html` (between the `@mu-themes` comments)
- `build/lib/MuColor.js`, `MuPalette.js`, `MuTheme.js`: JavaScript version of the generator (ES modules without dependency, Node and browsers; `build/package.json` only marks them as modules). Same functions, same formulas in the same order, same messages: any change to a PHP file of `build/lib/` must be made in its JS twin. PHP functions whose JS equivalent differs are reproduced by the `Php` class of `MuColor.js` (PHP 8.3 `round()` with its pre-rounding, `json_encode()`, `wordwrap()` in bytes, 14-digit cache keys); JS objects list integer keys in increasing order, so the shades of `mu.rules.json` must stay in increasing order. No file access: the rules and the templates are given as text (`readRules(json)`, `css(colors, template)`, `page(..., template)`); `check()` returns `{errors, warnings}`
- `tests/themes/mu-theme-test.php`: reference tests of the generator (`{case}.json` → `{case}.css`, `{case}.warnings.txt`; `errors.json`: invalid themes and their messages; also checks `dist/split/mu.color.*.css` against `mu.theme.json`); `--update` rewrites the expected files after an intended change; `tests/themes/mu-theme-test.mjs` runs the same tests on the JS version (plus the recap pages `examples/theme-*.html` and `dist/mu.palette.css`), never writes the expected files: the PHP version is the reference; its computations are in `tests/themes/mu-theme-run.mjs` (no file access), which `--browser` runs in headless Chrome (local server on 127.0.0.1)
- `build/mu-compat.php`: reports CSS features that break the 2.0 browser baseline (Chrome 49+, Firefox 31+, Safari 10+, Edge 16+); the build runs it with `--strict` on every theme and fails on a baseline finding (`--no-check` skips it)
- `tests/visual/mu-visual.php`: visual regression tool (captures every example page in light/dark at 390/768/1280/1536 px with headless Chrome, in the default density or `--density=compact|comfortable`, compares two sets); captures in `tests/visual/shots/` (git-ignored)
- `css/mu.base.css`: root variables (theme-independent ones), density modes, document, landmarks, embedded content
- `css/mu.typography.css`, `css/mu.links.css`, `css/mu.code.css`: text elements
- `css/mu.forms.css`, `css/mu.forms.checkbox.css`, `css/mu.forms.range.css`: form elements, groups, field classes
- `css/mu.accessibility.css`: interaction cursors, reduced motion
- `css/mu.grid.css`: `.container` / `.container-fluid` and the 12-column responsive grid (breakpoints: sm 576px, md 768px, lg 1024px, xl 1280px, xxl 1536px)
- `css/mu.colors.css`: color utility classes (`.c-*`, `.bg-*`, `.border-*`)
- `css/mu.utilities.css`: display, positioning and cursor utilities (`.d-*`, `.sticky-top`, `.fixed-top`, `.fixed-bottom`, `.clickable`)
- `css/mu.component.*.css`: one file per component, native element styles and µCSS classes together (accordion, alert, badge, breadcrumb, button, card, dropdown, hero, loading, modal, nav, pagination, progress, skeleton, spinner, table, tabs, toast, tooltip)
- Code derived from Pico CSS keeps its copyright notice in the file header ("Portions derived from Pico CSS v2.1.1")
- `dist/`: build output, each file readable (`.css`) and minified (`.min.css`), 86 files: `split/mu.core.css` (structure), `split/mu.color.{name}.css` (20, variables only), `mu.{name}.css` (20 bundles, each exactly core + color), `mu.css` (azure), `mu.palette.css` (380 palette colors: variables, `.c-*`, `.bg-*`, `.border-*` classes)
- `examples/`: HTML demos (50 files: index + 19 component pages + 9 native element pages + the right-to-left page `rtl.html` + 20 theme recap pages, generated by the build)
- `documentation/`: one Markdown page per module (40 pages; `mu.colors.md`, `mu.density.md`, `mu.rtl.md`, `mu.theme.md` and `mu.variables.md` cover the cross-cutting topics); keep them in line with the CSS
- `README.md`: project documentation with installation, what's new in 2.0, components, grid, dark mode, density modes, themes, build
- `DECISIONS.md`: Pico CSS issues and pull requests already evaluated (applied, rejected, deferred); read it before analyzing a Pico topic again

## Build commands

```bash
php build/mu-build.php              # Build all 20 themes → dist/
php build/mu-build.php --list       # List themes and base files
php build/mu-build.php --output=f --no-minify  # One readable stylesheet (dist/ always gets both versions)
php build/mu-build.php --output=f   # Backward compat: single theme → file
php build/mu-compat.php [--verbose]  # Browser baseline report (on a readable build)
php build/mu-palette.php [--format=json]  # Print the palette computed from mu.rules.json
php build/mu-theme.php --primary=#3a5ccc [--harmony=…] [--output=f]  # Colors of a custom theme
php build/mu-build.php --theme=my.json --output=f [--page=p.html]  # Full stylesheet (and recap page) of a custom theme
php tests/themes/mu-theme-test.php [--update]  # Reference tests of the theme generator
node build/mu-theme.mjs --primary=#3a5ccc [--bundle=f] [--page=p.html]  # Same generator in Node, full stylesheet and recap page
node tests/themes/mu-theme-test.mjs [--browser]  # Same tests on the JS generator (must give the same output), in Node or Chrome
php tests/visual/mu-visual.php capture <set> [--density=compact|comfortable]  # Capture all example pages
php tests/visual/mu-visual.php compare <ref> <set>    # Pixel comparison + HTML report
```

## Conventions

- Respond in **French** to the user
- Keep responses **concise and factual**
- All CSS variables use the `--mu-` prefix
- Components follow naming pattern `mu.component.{name}.css`
- 11 color roles: primary, secondary, tertiary, contrast, spark, accent, pop, success, info, warning, error (secondary is the muted primary, tertiary the neutral role, spark the light variant of contrast, pop the light variant of accent); surfaces and greys come from the `neutral` family (violet by default): never use a role (e.g. secondary) as a grey
- No JavaScript in CSS files: behavior is the application's JS responsibility
- Mobile-first, accessible (ARIA), semantic HTML
- The build is PHP only, no Node.js/SASS dependencies; the theme generator has a JS twin, kept identical (run both test scripts)
- Examples load `../dist/mu.css` (or `../dist/mu.{color}.css` for theme pages)
- Each example page: HTML5, `<main class="container">`, dark mode toggle and density button (inline `onclick`, no shared script, nothing stored), back link to index
- Browser baseline: rules use simple selectors only (no `:is()`, `:where()`, `:has()`, list in `:not()`, `:host`), no logical properties, `inset`, `aspect-ratio`, flex `gap` nor `color-mix()`; keep specificity low: style all the fields on `input`, then undo for the types that differ, instead of chaining `:not()`
- A recent feature goes in its own rule, preceded by a `/* @mu-comfort: ... */` comment, or in an `@supports` block. Fallbacks for older browsers go in `@supports not (accent-color: red)`: every browser knowing `accent-color` also knows `:focus-visible`, `:where()`, `:is()` and flex `gap`
- Right to left: physical properties plus a `[dir=rtl]` rule; every left/right value (margin, padding, position, float, text-align, background-position, translateX) needs its `[dir=rtl]` rule; check with `examples/rtl.html` (it has a direction toggle)
- After modifying CSS, always rebuild with `php build/mu-build.php`

## Density modes

`data-density` on `<html>` (the sizes are in `rem`, so the mode only works fully on the root). A mode only sets variables in `mu.base.css`, never weights, borders, shadows or radius:

- default (Pro, applications): root 93.75% (15 px) at every width, fields `0.4375rem 0.75rem`, nav `0.5rem`, cards `1.25rem`, `lg` sizes with 1.5 × the field vertical padding, h1-h6 1.75 / 1.375 / 1.125 / 1 / 0.9375 / 0.875rem
- `compact` (screens full of data): root 87.5% (14 px), spacings `0.75rem`, fields `0.375rem 0.625rem`, cards `1rem`, h1 1.5rem, h2 1.25rem, table cells `0.375rem 0.625rem`
- `comfortable` (content sites): the sizes and spacings of 1.x, root 100% growing to 131.25% at 576 / 768 / 1024 / 1280 / 1536 px (the coherence choices below apply to it too)

Size variables: `--mu-h1-font-size` … `--mu-h6-font-size` (heading top margin = 1.5 × size), `--mu-table-cell-spacing-vertical` / `-horizontal`, `--mu-landmark-spacing-vertical` (`body > header/main/footer` and `section`, 1rem in every mode; cards use `--mu-block-spacing-*`); `.btn-sm`/`.btn-lg` and `.input-sm`/`.input-lg` are derived from `--mu-form-element-spacing-*` (`lg`: vertical padding × `--mu-form-element-lg-scale`, 1.5, 1 in comfortable as in 1.x). A new size must be a variable of `mu.base.css` or derived from one, so that it follows the modes.

## Design choices

Choices that differ from Pico CSS, the code µCSS is derived from. The former Pico bug fixes are now part of the modules, in the original rule or next to it (Pico issue numbers are in `DECISIONS.md`):

- Cards: the last content element of an `article` has no bottom margin; a 1px border (`--mu-card-border-color`, `--card-separator` on colored cards) and a light shadow (`--mu-card-box-shadow`) instead of the Pico halo; colored cards shade their `header`/`footer` with the computed `-background-strong` and `-separator` colors. Dropdowns: 1px border and a moderate drop shadow (`--mu-dropdown-box-shadow`). The shadows are computed by the theme from `neutral.shadows` of `mu.rules.json` (layers, `{rgb}` = neutral color); the halo (`--mu-box-shadow`) remains for sticky navs
- One radius for every box (`--mu-border-radius`, 0.375rem): buttons, fields, cards, alerts, badges, tabs, pagination, accordion; only circles, pills and focus rings differ
- Headings: weight 600, `letter-spacing: -0.011em`; labels: weight 500 (`--mu-form-label-font-weight`)
- `.tabs li { list-style: none }` and `.breadcrumb li` / `.breadcrumb li a` reset the generic list and nav spacing
- `.table-hover` / `.table-striped` color `th`/`td`, not `tr` (cells have their own `background-color`)
- No `color-mix()`: shades are computed by the build (cards, hero, nav, tables)
- Tables are full width by default (`:where(table) { width: 100% }`), no `.table-fullwidth` class; tabular figures (`font-variant-numeric: tabular-nums`); column headers (`thead`) in 0.8125rem, muted color, weight 600, with the same 1px rule as the rows (Pico: 3px)
- `nav a { text-decoration: none }`, even on hover; nav/header with `.bg-*` get the computed `--mu-{role}-gradient` (same as hero) over the solid background
- Nested lists have no bottom margin
- `nav li::before` uses a plain space without float (the float broke dropdown text in Safari 18.2+)
- `nav details.dropdown { display: inline-block }` (full-width nav dropdowns in Firefox)
- Helper text (`<small>`) after a `[role=group]` / `[role=search]` is styled like after a field
- Tooltips: `[data-tooltip]` is `inline-block` (Chromium misplaced inline ones); they use `--mu-inverted-background` / `--mu-inverted-color` (the themed contrast color is not always readable); text wraps (`white-space: pre-line`, explicit line breaks allowed) up to `max-width: 20rem`
- Busy element with a tooltip: the loading indicator takes the place of the tooltip (both use `::before`)
- Classes that should not be mixed on the same element (`.btn.badge`, `.modal-close.col-6`...) are not handled
- Nested dropdowns: the inner one has no click-catching overlay (it covered the outer menu)
- `small` applies `font-size: var(--mu-font-size)` (0.875em)
- Inline `code, kbd, samp` padding: `0.125rem 0.375rem`
- Buttons: one class system, `.btn-*` (the Pico `.secondary`, `.contrast`, `.outline` classes are gone, no aliases); `.btn` is only needed on non-button elements. `<button>` and `.btn` share one rule (field padding, so a button is as high as a field; border, `--mu-border-radius`, weight 500 `--mu-button-font-weight`); `.btn` only adds `inline-flex`. A `.btn-{role}` class only sets the palette variables (`--mu-button-fill`, `-fill-hover`, `-inverse`, `-text`, `-text-hover`, `-focus`, `-inverse-filter`); the style classes (`.btn-outline`, `.btn-cancel`, `.btn-link`) set the rest/hover variables; the state rules (hover, focus, disabled) only switch variables, so a component can still override a property with a simple class. `.btn-cancel` and `[type=reset]` are a secondary outline. Disabled: 65% opacity (`--mu-form-element-disabled-opacity`, shared with fields), `not-allowed` cursor, no hover; only links (`.btn[aria-disabled=true]`) lose their pointer events. Colored links use `.c-{role}` (underline and hover follow the color)
