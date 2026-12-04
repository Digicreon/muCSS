#!/usr/bin/env php
<?php
/**
 * µCSS palette: prints the 380 colors of the palette (20 families, shades 50 to 950), computed from build/mu.rules.json.
 *
 * Usage: php mu-palette.php [--format=css|json] [--rules=mu.rules.json]
 *   --format=css   CSS variables (--mu-color-{family}-{shade}), the default
 *   --format=json  {"family": {"shade": "#rrggbb"}}
 */
require __DIR__ . '/lib/MuPalette.php';

$opts = getopt('', ['format:', 'rules:', 'help'], $rest);
if (isset($opts['help'])) {
	fprintf(STDOUT, "Usage: php %s [--format=css|json] [--rules=mu.rules.json]\n", basename($argv[0]));
	exit(0);
}
if ($rest < $argc) {
	fprintf(STDERR, "Error: unknown argument '%s' (see --help).\n", $argv[$rest]);
	exit(1);
}
foreach ($opts as $name => $value) {
	if (is_array($value)) {
		fprintf(STDERR, "Error: option --%s given more than once.\n", $name);
		exit(1);
	}
}
$format = $opts['format'] ?? 'css';
if ($format !== 'css' && $format !== 'json') {
	fprintf(STDERR, "Error: --format must be 'css' or 'json'.\n");
	exit(1);
}

try {
	$palette = MuPalette::compute(MuPalette::readRules($opts['rules'] ?? __DIR__ . '/mu.rules.json'));
} catch (RuntimeException $e) {
	fprintf(STDERR, "Error: %s\n", $e->getMessage());
	exit(1);
}

if ($format === 'json') {
	echo json_encode($palette, JSON_PRETTY_PRINT | JSON_FORCE_OBJECT), "\n";
	exit(0);
}
echo ":root {\n";
foreach ($palette as $family => $shades) {
	echo "\t/* $family */\n";
	foreach ($shades as $shade => $hex) {
		echo "\t--mu-color-$family-$shade: $hex;\n";
	}
}
echo "}\n";
