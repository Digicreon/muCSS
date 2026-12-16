#!/usr/bin/env php
<?php
/**
 * µCSS Build Script
 *
 * Assembles mu.css files by concatenating the CSS files listed in mu.manifest.json, in that order.
 * The "@colors" entry of the manifest marks where the theme colours (computed by lib/MuTheme.php from
 * mu.rules.json) are inserted. The order of the manifest decides the cascade.
 *
 * Reads an array of themes from mu.theme.json and generates one CSS file per theme in dist/.
 *
 * Usage: php mu-build.php [options]
 *   --dir=DIR           directory of the manifest, themes and color rules (default: directory of this script)
 *   --css-dir=DIR       directory of the CSS sources (default: ../css)
 *   --dist-dir=DIR      output directory (default: ../dist)
 *   --manifest=FILE     ordered list of CSS files (default: mu.manifest.json)
 *   --theme=FILE        theme definitions (default: mu.theme.json)
 *   --rules=FILE        color rules (default: mu.rules.json)
 *   --output=FILE       build only the first theme, into FILE
 *   --no-minify         keep the output readable (it is minified by default)
 *   --minify            minify the output (default)
 *   --no-banner         no µCSS banner (the license notice of the Pico CSS code is always kept)
 *   --no-check          do not run mu-compat.php (by default, the build fails if a rule breaks the browser baseline;
 *                       it always fails if a theme misses a contrast of the rules)
 *   --list              list the themes and the CSS files, without building
 *   --help              show this help
 */

require __DIR__ . '/lib/MuTheme.php';

const OPTIONS = ['dir:', 'css-dir:', 'dist-dir:', 'manifest:', 'output:', 'rules:', 'theme:', 'minify', 'no-minify', 'no-banner', 'no-check', 'list', 'help'];

/**
 * Prints an error and exits.
 * @param	string	$message	Error message.
 */
function fail(string $message) : never {
	fprintf(STDERR, "Error: %s\n", $message);
	exit(1);
}

// Read the options (getopt() ignores unknown options and missing values)
$opts = [];
for ($i = 1; $i < $argc; $i++) {
	if (!preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $argv[$i], $m)) {
		fail("unexpected argument: {$argv[$i]} (see --help)");
	}
	$name  = $m[1];
	$value = $m[2] ?? null;
	if (isset($opts[$name])) {
		fail("option given several times: --$name");
	}
	if (in_array("$name:", OPTIONS, true)) {
		// the value may be the next argument
		if ($value === null && !str_starts_with($argv[$i + 1] ?? '--', '--')) {
			$value = $argv[++$i];
		}
		if ($value === null || $value === '') {
			fail("missing value for option --$name");
		}
		$opts[$name] = $value;
	} elseif (!in_array($name, OPTIONS, true)) {
		fail("unknown option: --$name (see --help)");
	} elseif ($value !== null) {
		fail("option --$name takes no value");
	} else {
		$opts[$name] = true;
	}
}
if (isset($opts['help'])) {
	$lines = file(__FILE__);
	foreach ($lines as $line) {
		if (str_starts_with($line, ' */')) break;
		if (str_starts_with($line, ' *')) echo rtrim(substr($line, 3), "\n"), "\n";
	}
	exit(0);
}

$dir        = rtrim($opts['dir'] ?? __DIR__, '/');
$cssDir     = rtrim($opts['css-dir'] ?? dirname(__DIR__) . '/css', '/');
$distDir    = rtrim($opts['dist-dir'] ?? dirname(__DIR__) . '/dist', '/');
$outFile    = $opts['output'] ?? null;
$manifest   = $opts['manifest'] ?? $dir . '/mu.manifest.json';
$rulesFile  = $opts['rules'] ?? $dir . '/mu.rules.json';
$themeFile  = $opts['theme'] ?? $dir . '/mu.theme.json';
$minify     = !isset($opts['no-minify']);
$noBanner   = isset($opts['no-banner']);
$noCheck    = isset($opts['no-check']);
$listOnly   = isset($opts['list']);

// License notice of the Pico CSS code, kept in every generated file ("/*!" survives minifiers)
const LICENSE_NOTICE = "/*! Portions based on Pico CSS, Copyright 2019-2025 Pico CSS, MIT License */\n";

// Read version from package.json
$packageFile = dirname(__DIR__) . '/package.json';
$version = 'dev';
if (is_readable($packageFile)) {
	$pkg = json_decode(file_get_contents($packageFile), true);
	if (!empty($pkg['version'])) {
		$version = $pkg['version'];
	}
}

// --- Read themes ---
if (!is_readable($themeFile)) {
	fail("cannot read theme file: $themeFile");
}
$themes = json_decode(file_get_contents($themeFile), true);
if (!is_array($themes) || empty($themes)) {
	fail("invalid or empty themes in $themeFile");
}
// Support legacy single-object format
if (isset($themes['primary'])) {
	$themes = [$themes];
}

// --- Collect base files, in the order of the manifest ---
if (!is_readable($manifest)) {
	fail("cannot read manifest: $manifest");
}
$manifestFiles = json_decode(file_get_contents($manifest), true);
if (!is_array($manifestFiles) || !array_is_list($manifestFiles) || !in_array('@colors', $manifestFiles, true)) {
	fprintf(STDERR, "Error: invalid manifest (a list of files including \"@colors\" is expected): %s\n", $manifest);
	exit(1);
}
foreach ($manifestFiles as $entry) {
	if (!is_string($entry) || $entry === '') {
		fail("invalid entry in the manifest: " . json_encode($entry));
	}
}
if ($duplicates = array_diff_assoc($manifestFiles, array_unique($manifestFiles))) {
	fail("listed several times in the manifest: " . implode(', ', $duplicates));
}
// A source file missing from the manifest would be silently left out of the build
if ($unlisted = array_diff(array_map('basename', glob($cssDir . '/mu.*.css')), $manifestFiles)) {
	fail("CSS files missing from the manifest: " . implode(', ', $unlisted));
}
$baseFiles = [];
foreach ($manifestFiles as $entry) {
	if ($entry === '@colors') {
		$baseFiles[] = ['label' => 'theme colors', 'path' => null];
		continue;
	}
	$path = $cssDir . '/' . $entry;
	if (!is_file($path) || !is_readable($path)) {
		fail("file listed in the manifest not found: $path");
	}
	$baseFiles[] = ['label' => $entry, 'path' => $path];
}

/**
 * Minifies CSS text: removes the comments and the useless spaces. Strings and url() contents are left untouched.
 * @param	string	$css	CSS text.
 * @return	string	Minified text.
 */
function minify(string $css) : string {
	$kept = [];
	$css  = preg_replace_callback('~/\*.*?\*/|"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|\burl\(\s*[^"\'\s][^)]*\)~s', function ($m) use (&$kept) {
		if (str_starts_with($m[0], '/*')) {
			return "\x03";
		}
		$kept[] = $m[0];
		return "\x01" . (count($kept) - 1) . "\x02";
	}, $css);
	// a comment next to a space or a separator disappears, otherwise it separates two values
	$css = preg_replace('/^\x03+|(?<=[\s{}();:,])\x03+|\x03+(?=[\s{}();:,\x03]|$)/', '', $css);
	$css = preg_replace('/\x03+/', '/**/', $css);
	$css = preg_replace('/\s+/', ' ', $css);
	// not ':', which starts a pseudo-class in selectors, where the space before it is a descendant combinator
	$css = preg_replace('/\s*([{};,])\s*/', '$1', $css);
	// ':' only inside declaration blocks (the innermost ones)
	$css = preg_replace_callback('/\{([^{}]*)\}/', fn($m) => '{' . preg_replace('/\s*:\s*/', ':', $m[1]) . '}', $css);
	$css = str_replace(';}', '}', $css);
	return preg_replace_callback('/\x01(\d+)\x02/', fn($m) => $kept[(int)$m[1]], $css);
}

/**
 * Checks that a readable CSS text respects the browser baseline, and stops the build otherwise.
 * @param	string	$css	CSS text.
 * @param	string	$theme	Name of the theme.
 */
function checkCompatibility(string $css, string $theme) : void {
	$tmp = tempnam(sys_get_temp_dir(), 'mu-compat-');
	file_put_contents($tmp, $css);
	exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/mu-compat.php') . ' --strict --verbose ' . escapeshellarg($tmp) . ' 2>&1', $log, $status);
	unlink($tmp);
	if ($status !== 0) {
		fwrite(STDERR, implode("\n", preg_grep('/, comfort\]/', $log, PREG_GREP_INVERT)) . "\n");
		fail("the theme '$theme' breaks the browser baseline (see mu-compat.php; --no-check to build anyway)");
	}
}

function formatSize(int $b): string {
	if ($b < 1024) return $b . ' B';
	if ($b < 1048576) return round($b / 1024, 1) . ' KB';
	return round($b / 1048576, 1) . ' MB';
}

// --- List mode ---
if ($listOnly) {
	fprintf(STDERR, "µCSS themes (%d):\n\n", count($themes));
	foreach ($themes as $i => $theme) {
		$primary = MuTheme::name($theme);
		$file = $i === 0 ? "mu.css + mu.{$primary}.css" : "mu.{$primary}.css";
		fprintf(STDERR, "  %2d. %-10s → %s\n", $i + 1, $primary, $file);
	}
	fprintf(STDERR, "\nBase files:\n");
	foreach ($baseFiles as $j => $f) {
		if ($f['path'] === null) {
			fprintf(STDERR, "  %2d. %-30s (computed by lib/MuTheme.php)\n", $j + 1, $f['label']);
			continue;
		}
		fprintf(STDERR, "  %2d. %-30s (%s)\n", $j + 1, $f['label'], formatSize(filesize($f['path'])));
	}
	exit(0);
}

// --- Build ---
// The color computations and the scripts run by the build are much slower with Xdebug: run again without it
if (extension_loaded('xdebug') && getenv('XDEBUG_MODE') !== 'off') {
	putenv('XDEBUG_MODE=off');
	passthru(implode(' ', array_map('escapeshellarg', [PHP_BINARY, ...$argv])), $status);
	exit($status);
}
try {
	$rules = MuTheme::readRules($rulesFile);
} catch (RuntimeException $e) {
	fail($e->getMessage());
}

// If --output is set, only build the first theme to that path (backward compat)
if ($outFile !== null) {
	$themes = [array_shift($themes)];
}

// Ensure dist directory exists
if ($outFile === null && !is_dir($distDir)) {
	if (!@mkdir($distDir, 0755, true)) {
		fail("cannot create dist directory: $distDir");
	}
}

// Read base file contents once
$baseContents = [];
foreach ($baseFiles as $f) {
	if ($f['path'] === null) {
		$baseContents[] = ['label' => $f['label'], 'content' => null];
		continue;
	}
	$content = file_get_contents($f['path']);
	$content = str_replace("\xEF\xBB\xBF", '', $content);
	$content = preg_replace('/@charset\s+"[^"]*"\s*;?\s*/', '', $content);
	$baseContents[] = ['label' => $f['label'], 'content' => trim($content)];
}

$built = 0;
foreach ($themes as $i => $theme) {
	$primary = MuTheme::name($theme);

	// Theme colors, and their contrasts
	fprintf(STDERR, "[%d/%d] Computing colors for '%s'...\n", $i + 1, count($themes), $primary);
	try {
		$colors = MuTheme::compute($theme, $rules);
		$errors = MuTheme::check($colors, $rules, $warnings);
	} catch (InvalidArgumentException | RuntimeException $e) {
		fail("theme '$primary': " . $e->getMessage());
	}
	if ($warnings) {
		foreach ($warnings as $warning) {
			fwrite(STDERR, "  Warning: $warning\n");
		}
	}
	if ($errors) {
		fwrite(STDERR, '  ' . implode("\n  ", $errors) . "\n");
		fail("the theme '$primary' misses " . count($errors) . " contrast(s) of the rules (see mu.rules.json)");
	}
	$colorsContent = MuTheme::css($colors);

	// Assemble, in the order of the manifest
	$parts = [];
	if (!$noBanner) {
		$parts[] = "/*!\n * µCSS v{$version}, theme: {$primary}\n * https://mucss.org - MIT License\n * Portions based on Pico CSS v2.1.1 (https://picocss.com), Copyright 2019-2025 Pico CSS, MIT License\n * Generated: " . date('Y-m-d H:i:s') . "\n */\n";
	}
	if ($noBanner) {
		$parts[] = LICENSE_NOTICE;
	}
	foreach ($baseContents as $bc) {
		$parts[] = "/* === {$bc['label']} === */\n";
		$parts[] = trim($bc['content'] ?? $colorsContent) . "\n\n";
	}

	$output = implode('', $parts);
	if (!$noCheck) {
		checkCompatibility($output, $primary);
	}

	if ($minify) {
		$output = minify($output);
		$banner = $noBanner ? LICENSE_NOTICE : "/*! µCSS (muCSS) - mucss.org - MIT License - portions based on Pico CSS, Copyright 2019-2025 Pico CSS, MIT License */\n";
		$output = $banner . trim($output) . "\n";
	}

	// Write output
	if ($outFile !== null) {
		// Backward compat: single file output
		$dest = $outFile;
		if (@file_put_contents($dest, $output) === false) {
			fail("cannot write $dest");
		}
		fprintf(STDERR, "  → %s (%s)%s\n", $dest, formatSize(strlen($output)), $minify ? ' [minified]' : '');
	} else {
		// Multi-theme output to dist/
		$namedDest = $distDir . "/mu.{$primary}.css";
		if (@file_put_contents($namedDest, $output) === false) {
			fail("cannot write $namedDest");
		}
		fprintf(STDERR, "  → %s (%s)%s\n", $namedDest, formatSize(strlen($output)), $minify ? ' [minified]' : '');

		// Theme index 0 also generates mu.css (default)
		if ($i === 0) {
			$defaultDest = $distDir . '/mu.css';
			if (@file_put_contents($defaultDest, $output) === false) {
				fail("cannot write $defaultDest");
			}
			fprintf(STDERR, "  → %s (default copy)%s\n", $defaultDest, $minify ? ' [minified]' : '');
		}
	}

	$built++;
}

fprintf(STDERR, "\nµCSS build complete: %d theme(s) built%s\n", $built, $minify ? ' [minified]' : '');
