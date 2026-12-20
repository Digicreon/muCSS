# µContainer

**µContainer** provides the `.container` and `.container-fluid` layout classes in [µCSS](.). The container centers content horizontally and applies a responsive maximum width adapted to each breakpoint.

---

## Usage

Wrap the main content in an element with the `.container` class:

```html
<main class="container">
    <h1>My content</h1>
    <p>Centered, with a constrained width.</p>
</main>
```

---

## `.container`: constrained width

The container is fluid (100%) on mobile, then constrained to a maximum width at each breakpoint:

| Breakpoint | Minimum width | `max-width` |
|------------|---------------|-------------|
| XS | < 576px | 100% (fluid) |
| SM | ≥ 576px | 510px |
| MD | ≥ 768px | 700px |
| LG | ≥ 1024px | 950px |
| XL | ≥ 1280px | 1200px |
| XXL | ≥ 1536px | 1450px |

In fluid mode (< 576px), a horizontal padding of `var(--mu-spacing)` (1rem) is applied. From 576px onward, the padding is removed and the maximum width takes over.

---

## `.container-fluid`: full width

The fluid container always occupies 100% of the width, with constant horizontal padding:

```html
<section class="container-fluid">
    <p>Full-width content with side padding.</p>
</section>
```

---

## Typical page structure

µCSS recommends the `<body> > <header> + <main> + <footer>` structure, each containing a `.container`:

```html
<body>
    <header>
        <nav class="container">
            <ul><li><strong>My site</strong></li></ul>
            <ul><li><a href="#">Link</a></li></ul>
        </nav>
    </header>
    <main class="container">
        <h1>Title</h1>
        <p>Main content.</p>
    </main>
    <footer class="container">
        <p>Footer</p>
    </footer>
</body>
```

The `<body> > header`, `<body> > main`, and `<body> > footer` elements receive a vertical padding of `var(--mu-landmark-spacing-vertical)` (`1rem` in every [density mode](mu.density.md)).

---

## Customization

The `--mu-spacing` variable (default: `1rem`) controls the horizontal padding of the container in fluid mode:

```css
:root {
    --mu-spacing: 1.5rem;
}
```

---

> See also: [µGrid](mu.grid.md)
