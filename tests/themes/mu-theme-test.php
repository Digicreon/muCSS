#!/usr/bin/env php
<?php
/**
 * Reference tests of the theme generator: an input theme gives exactly the expected colors.
 *
 * Usage: php mu-theme-test.php [--update] [--verbose]
 *   --update    write the expected files from the current output (after an intended change of the rules or of the
 *               engine; check the differences with git diff)
 *   --verbose   show every test, not only the failures
 *
 * Files of this directory:
 *   {case}.json            input theme (same format as an entry of build/mu.theme.json)
 *   {case}.css             expected colors (output of MuTheme::css(), without the banner of the build)
 *   {case}.warnings.txt    expected warnings, one per line (no file: no warning expected)
 *   errors.json            invalid themes and their expected error messages
 * The 20 provided themes are also checked: dist/split/mu.color.{name}.css must match build/mu.theme.json (rebuild
 * with build/mu-build.php if they differ).
 *
 * The JavaScript version of the generator runs the same tests, on the same files.
 */
require dirname(__DIR__, 2) . '/build/lib/MuTheme.php';

$options = getopt('', ['update', 'verbose', 'help']);
if (isset($options['help'])) {
	foreach (file(__FILE__) as $line) {
		if (str_starts_with($line, ' */')) break;
		if (str_starts_with($line, ' *')) echo rtrim(substr($line, 3), "\n"), "\n";
	}
	exit(0);
}
$update  = isset($options['update']);
$verbose = isset($options['verbose']);
$root    = dirname(__DIR__, 2);
$rules   = MuTheme::readRules("$root/build/mu.rules.json");
$failed  = 0;
$total   = 0;

/**
 * Report the result of a test.
 * @param	string		$name	Test name.
 * @param	?string		$error	Why it failed, or null.
 */
function report(string $name, ?string $error): void {
	global $failed, $total, $verbose;
	$total++;
	if ($error !== null) {
		$failed++;
		echo "FAIL  $name: $error\n";
	} elseif ($verbose) {
		echo "ok    $name\n";
	}
}

/**
 * First difference between two texts.
 * @param	string	$expected	Expected text.
 * @param	string	$actual		Actual text.
 * @return	?string	Description of the first different line, or null if the texts are equal.
 */
function difference(string $expected, string $actual): ?string {
	if ($expected === $actual) {
		return null;
	}
	$e = explode("\n", $expected);
	$a = explode("\n", $actual);
	for ($i = 0; $i < max(count($e), count($a)); $i++) {
		if (($e[$i] ?? null) !== ($a[$i] ?? null)) {
			return sprintf("line %d\n      expected: %s\n      actual:   %s", $i + 1, $e[$i] ?? '(end)', $a[$i] ?? '(end)');
		}
	}
	return 'different line ends';
}

/**
 * Compare a text with an expected file, or write the file with --update.
 * @param	string	$file		Expected file (an absent file means an empty text).
 * @param	string	$actual		Actual text.
 * @return	?string	Difference, or null.
 */
function compare(string $file, string $actual): ?string {
	global $update;
	if ($update) {
		if ($actual === '') {
			@unlink($file);
		} else {
			file_put_contents($file, $actual);
		}
		return null;
	}
	return difference(is_file($file) ? file_get_contents($file) : '', $actual);
}

// --- Cases: input → colors and warnings ---
foreach (glob(__DIR__ . '/*.json') as $file) {
	$case = basename($file, '.json');
	if ($case === 'errors') {
		continue;
	}
	$theme = json_decode(file_get_contents($file), true);
	if (!is_array($theme)) {
		report($case, 'invalid JSON');
		continue;
	}
	try {
		$colors = MuTheme::compute($theme, $rules);
		$errors = MuTheme::check($colors, $rules, $warnings);
	} catch (InvalidArgumentException | RuntimeException $e) {
		report($case, 'error: ' . $e->getMessage());
		continue;
	}
	if ($errors) {
		report($case, "contrast errors:\n      " . implode("\n      ", $errors));
		continue;
	}
	$diff = compare(__DIR__ . "/$case.css", MuTheme::css($colors));
	$diff ??= compare(__DIR__ . "/$case.warnings.txt", $warnings ? implode("\n", $warnings) . "\n" : '');
	report($case, $diff);
}

// --- Invalid themes: expected error messages ---
$file  = __DIR__ . '/errors.json';
// objects kept as objects, so that --update writes "{}" back as it was
$cases = json_decode(file_get_contents($file));
foreach ($cases as $i => $case) {
	try {
		MuTheme::compute(json_decode(json_encode($case->theme), true), $rules);
		$message = null;
	} catch (InvalidArgumentException $e) {
		$message = $e->getMessage();
	}
	$name = 'errors.json #' . ($i + 1) . ' ' . json_encode($case->theme, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	if ($update) {
		$case->error = $message;
		report($name, ($message === null) ? 'no error' : null);
	} else {
		report($name, ($message === $case->error) ? null : sprintf("\n      expected: %s\n      actual:   %s", $case->error, $message ?? '(no error)'));
	}
}
if ($update) {
	$lines = array_map(fn($c) => "\t" . json_encode($c, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $cases);
	file_put_contents($file, "[\n" . implode(",\n", $lines) . "\n]\n");
}

// --- The provided themes: dist/split/ matches build/mu.theme.json ---
foreach (json_decode(file_get_contents("$root/build/mu.theme.json"), true) as $theme) {
	$name = MuTheme::name($theme);
	$dist = "$root/dist/split/mu.color.$name.css";
	if (!is_readable($dist)) {
		report("dist $name", "cannot read $dist");
		continue;
	}
	// without the banner of the build
	$expected = preg_replace('~^\n/\*![^\n]*\*/\n~', '', file_get_contents($dist));
	$diff = difference($expected, MuTheme::css(MuTheme::compute($theme, $rules)));
	report("dist $name", ($diff === null) ? null : "$diff\n      (rebuild with build/mu-build.php)");
}

printf("%s%d tests, %d failed%s\n", $failed ? "\n" : '', $total, $failed, $update ? ' (expected files updated)' : '');
exit($failed ? 1 : 0);
