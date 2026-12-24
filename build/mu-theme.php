#!/usr/bin/env php
<?php
/**
 * µCSS theme generator: computes the colors of a theme (CSS variables) from one or more colors.
 *
 * Usage: php mu-theme.php [--theme=FILE] [--primary=COLOR] [--contrast=COLOR] ... [--output=FILE]
 *   --theme=FILE       theme definition (JSON object, same format as an entry of mu.theme.json);
 *                      the options below override its keys
 *   --primary=COLOR    primary color (required, here or in the theme file)
 *   --secondary, --tertiary, --contrast, --accent, --success, --info, --warning, --error=COLOR
 *                      other roles, derived when missing
 *   --neutral=COLOR    color of the surfaces and greys (default: violet), or "auto" (hue of the primary)
 *   --harmony=H        how contrast and accent are derived: triadic (default), split, complementary,
 *                      analogous, monochrome, or two angles ("180,90")
 *   --name=NAME        theme name (default: the primary if it is a family or a shade, else "custom")
 *   --rules=FILE       color rules (default: mu.rules.json)
 *   --output=FILE      write the CSS to FILE instead of the standard output
 *   --json             print the computed colors as JSON instead of the CSS
 *
 * A COLOR is a palette family ("red"), a palette shade ("red-250") or a hex color ("#3a5ccc"). A shade or a hex
 * color is kept as the fill (solid background, e.g. buttons) of its role; the other colors of the role are computed.
 * The generator fails if a computed color misses a contrast of the rules; a given fill whose text misses the
 * contrast only gives a warning.
 */
require __DIR__ . '/lib/MuTheme.php';

const COLOR_OPTIONS = ['primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error', 'neutral'];

/**
 * Print an error and exit.
 * @param	string	$message	Message.
 */
function fail(string $message): never {
	fprintf(STDERR, "Error: %s\n", $message);
	exit(1);
}

$longOptions = array_merge(array_map(fn($o) => "$o:", COLOR_OPTIONS), ['theme:', 'harmony:', 'name:', 'rules:', 'output:', 'json', 'help']);
$opts = getopt('', $longOptions, $rest);
if (isset($opts['help'])) {
	$doc = file_get_contents(__FILE__);
	preg_match('#/\*\*\n(.*?)\*/#s', $doc, $m);
	fwrite(STDOUT, preg_replace('/^ \* ?/m', '', $m[1]));
	exit(0);
}
if ($rest < $argc) {
	fail("unknown argument '{$argv[$rest]}' (see --help).");
}
foreach ($opts as $name => $value) {
	if (is_array($value)) {
		fail("option --$name given more than once.");
	}
}

// theme: file, then options
$theme = [];
if (isset($opts['theme'])) {
	if (!is_readable($opts['theme'])) {
		fail("cannot read theme file: {$opts['theme']}");
	}
	$theme = json_decode(file_get_contents($opts['theme']), true);
	if (!is_array($theme) || array_is_list($theme)) {
		fail("the theme file must contain one JSON object: {$opts['theme']}");
	}
}
foreach (array_merge(COLOR_OPTIONS, ['name']) as $key) {
	if (isset($opts[$key])) {
		$theme[$key] = $opts[$key];
	}
}
if (isset($opts['harmony'])) {
	$theme['harmony'] = $opts['harmony'];
	if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $opts['harmony'], $m)) {
		$theme['harmony'] = [(float)$m[1], (float)$m[2]];
	}
}

// colors
try {
	$rules = MuTheme::readRules($opts['rules'] ?? __DIR__ . '/mu.rules.json');
	$colors = MuTheme::compute($theme, $rules);
	$errors = MuTheme::check($colors, $rules, $warnings);
} catch (InvalidArgumentException | RuntimeException $e) {
	fail($e->getMessage());
}
$name = MuTheme::name($theme);
fprintf(STDERR, "Theme '%s':\n", $name);
foreach ($colors['families'] as $role => $family) {
	$fill = isset($colors['roles'][$role]) ? sprintf('  fill %s / %s', $colors['roles'][$role]['light']['fill'], $colors['roles'][$role]['dark']['fill']) : '';
	fprintf(STDERR, "  %-9s %-36s%s\n", $role, $family, $fill);
}
if ($warnings) {
	foreach ($warnings as $warning) {
		fwrite(STDERR, "Warning: $warning\n");
	}
}
if ($errors) {
	fwrite(STDERR, '  ' . implode("\n  ", $errors) . "\n");
	fail("the theme misses " . count($errors) . " contrast(s) of the rules (see mu.rules.json)");
}

// output
$output = isset($opts['json']) ? json_encode(['name' => $name] + array_diff_key($colors, ['internal' => 1]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
                               : MuTheme::css($colors);
if (isset($opts['output'])) {
	if (file_put_contents($opts['output'], $output) === false) {
		fail("cannot write {$opts['output']}");
	}
	fprintf(STDERR, "Written: %s\n", $opts['output']);
} else {
	fwrite(STDOUT, $output);
}
