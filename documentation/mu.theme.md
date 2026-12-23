# µTheme

**µTheme** describes the color themes of [µCSS](.): the 20 provided themes, the files to load, the palette, and the generator that computes a custom theme from one color. The roles and the variables of a theme are described in [µColors](mu.colors.md).

---

## Provided themes

Each theme is a full stylesheet, `mu.{name}.css`, named after its primary color. The default theme is **azure** (`mu.css`).

```html
<link rel="stylesheet" href="dist/mu.pink.min.css">
```

| Theme | Contrast | Accent |
|-------|----------|--------|
| azure (default) | fuchsia | lime |
| red | indigo | jade |
| pink | azure | lime |
| fuchsia | blue | lime |
| purple | pumpkin | jade |
| violet | pumpkin | jade |
| indigo | pink | lime |
| blue | pink | lime |
| cyan | fuchsia | lime |
| jade | violet | pumpkin |
| green | blue | pink |
| lime | pink | azure |
| yellow | purple | jade |
| amber | purple | jade |
| pumpkin | violet | jade |
| orange | violet | jade |
| sand | purple | jade |
| grey | violet | orange |
| zinc | violet | pumpkin |
| slate | pink | lime |

In every theme, `secondary` is the muted primary, `tertiary` and the surfaces come from the `violet` neutral color, and `success`, `info`, `warning`, `error` take the first of their candidate families that is far enough from the hues of the theme (see the table of the keys below). The `examples/theme-{name}.html` pages show the colors of each theme (text, fill and tint of each role, in light and dark modes) and all the components.

---

## Files

Every file of `dist/` exists readable (`.css`) and minified (`.min.css`); use the minified one in production.

| File | Content |
|------|---------|
| `mu.css` | Full stylesheet, azure theme |
| `mu.{name}.css` | Full stylesheet of a theme |
| `split/mu.core.css` | Structure only (elements, components, grid, utilities), without colors |
| `split/mu.color.{name}.css` | Colors of a theme only (CSS variables) |
| `mu.palette.css` | Optional: the 380 colors of the palette |

`mu.{name}.css` is exactly `split/mu.core.css` followed by `split/mu.color.{name}.css`. The two parts can be loaded separately, so that the structure is cached once for several themes, or followed by the colors of a custom theme:

```html
<link rel="stylesheet" href="dist/split/mu.core.min.css">
<link rel="stylesheet" href="my-colors.css">
```

---

## Palette

The themes are computed from a palette of 20 color families (red, pink, fuchsia, purple, violet, indigo, blue, azure, cyan, jade, green, lime, yellow, amber, pumpkin, orange, sand, grey, zinc, slate), with 19 shades each, from 50 (lightest) to 950 (darkest). The colors are computed in the OKLCH color space, from the rules of `build/mu.rules.json`.

The themes do not need the palette. To use its colors in your pages, load `mu.palette.css`; it gives each color as a variable and as classes:

```html
<link rel="stylesheet" href="dist/mu.palette.min.css">

<p class="c-red-600">Text</p>
<div class="bg-jade-100 border-jade-500" style="border: 1px solid">Box</div>
```

```css
.note {
    background-color: var(--mu-color-amber-100);
}
```

The palette colors are the same in light and dark modes.

---

## Custom theme

The theme generator computes all the colors of a theme from its primary color. It exists in PHP and in JavaScript (Node.js), with the same options and the same output; it is part of the [µCSS repository](https://github.com/Digicreon/muCSS) (it is not published as a package).

The [online theme generator](https://mucss.org/generator) runs the JavaScript version in the browser: it previews the theme and gives its files, without installing anything.

```bash
# Colors of a theme (CSS variables), to load after split/mu.core.css
php build/mu-theme.php --primary=#3a5ccc --output=my-colors.css
node build/mu-theme.mjs --primary=#3a5ccc --output=my-colors.css

# Full stylesheet and recap page
php build/mu-build.php --theme=my-theme.json --output=mu.brand.css --page=brand.html
node build/mu-theme.mjs --theme=my-theme.json --bundle=mu.brand.css --page=brand.html
```

The recap page shows the text, fill and tint of each role with their hex values in light and dark modes, the warnings of the generator, then all the components. `--help` lists all the options.

### Colors

A color is given in one of three ways:

| Form | Example | Effect |
|------|---------|--------|
| Palette family | `red` | The generator chooses the shades of each use |
| Palette shade | `red-250` | Kept as the solid background (fill) of the role; the other colors of the role are computed |
| Hex color | `#3a5ccc` (or `#35c`) | Same as a shade |

A computed color always reaches the contrasts of the rules. A given fill is kept even if its inverse text misses the contrast: the generator then gives a warning.

### Theme definition

The options can also be given as a JSON file (`--theme=my-theme.json`), with the same keys:

```json
{ "name": "brand", "primary": "#3a5ccc", "contrast": "pink", "harmony": "complementary", "neutral": "auto" }
```

| Key | Default |
|-----|---------|
| `primary` | Required |
| `contrast`, `accent` | From the harmony |
| `secondary` | Muted primary |
| `tertiary` | From the neutral color |
| `success` | First of green, jade, lime far enough (40°) from the hues of the theme |
| `info` | First of cyan, azure, blue |
| `warning` | First of amber, pumpkin, orange, yellow |
| `error` | First of red, pink |
| `neutral` | `violet`; `auto` takes the hue of the primary |
| `harmony` | `triadic` |
| `name` | The primary if it is a family or a shade, else `custom` |

### Harmonies

When `contrast` or `accent` is missing, it comes from the hue of the primary, turned by the angles of the harmony:

| Harmony | Contrast | Accent |
|---------|----------|--------|
| `triadic` (default) | +120° | -120° |
| `split` | +150° | -150° |
| `complementary` | 180° | 90° or -90° (the farthest from the semantic colors) |
| `analogous` | +30° | -30° |
| `monochrome` | Same hue, darker | Same hue, lighter |
| Two angles | `--harmony=180,90` | |

The semantic roles then keep away from the primary and from the derived hues; a warning is given if one is still less than 20° away.

---

> See also: [µColors](mu.colors.md) · [µDark Mode](mu.dark-mode.md) · [µVariables](mu.variables.md)
