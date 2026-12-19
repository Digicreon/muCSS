#!/usr/bin/env node
/**
 * Reference tests of the JavaScript theme generator (build/lib/MuTheme.js): it must give exactly the same output as
 * the PHP generator, on the same files as mu-theme-test.php.
 *
 * Usage: node mu-theme-test.mjs [--verbose]
 *   --verbose   show every test, not only the failures
 *
 * Tests:
 *   {case}.json → {case}.css and {case}.warnings.txt (expected files written by the PHP tests with --update)
 *   errors.json: invalid themes and their expected error messages
 *   dist/split/mu.color.{name}.css: the 20 themes of build/mu.theme.json
 *   examples/theme-{name}.html: their recap pages
 *   dist/mu.palette.css: the palette
 * The expected files come from the PHP generator, the reference: this script never writes them.
 */
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { MuTheme, InvalidArgumentError } from '../../build/lib/MuTheme.js';
import { MuPalette } from '../../build/lib/MuPalette.js';

const args = process.argv.slice(2);
if (args.includes('--help')) {
	for (const line of readFileSync(fileURLToPath(import.meta.url), 'utf8').split('\n').slice(2)) {
		if (line.startsWith(' */')) break;
		if (line.startsWith(' *')) console.log(line.substring(3));
	}
	process.exit(0);
}
for (const arg of args) {
	if (arg !== '--verbose') {
		console.error(`Unknown option: ${arg} (see --help).`);
		process.exit(2);
	}
}
const verbose = args.includes('--verbose');
const dir = dirname(fileURLToPath(import.meta.url));
const root = join(dir, '..', '..');
const read = (file) => readFileSync(file, 'utf8');
const rules = MuTheme.readRules(read(join(root, 'build', 'mu.rules.json')));
const colorTemplate = read(join(root, 'build', 'mu.color.template.css'));
const pageTemplate = read(join(root, 'build', 'mu.theme.template.html'));
let failed = 0;
let total = 0;

/**
 * Report the result of a test.
 * @param	{string}	name	Test name.
 * @param	{?string}	error	Why it failed, or null.
 */
function report(name, error) {
	total++;
	if (error !== null) {
		failed++;
		console.log(`FAIL  ${name}: ${error}`);
	} else if (verbose) {
		console.log(`ok    ${name}`);
	}
}

/**
 * First difference between two texts.
 * @param	{string}	expected	Expected text.
 * @param	{string}	actual		Actual text.
 * @return	{?string}	Description of the first different line, or null if the texts are equal.
 */
function difference(expected, actual) {
	if (expected === actual) {
		return null;
	}
	const e = expected.split('\n');
	const a = actual.split('\n');
	for (let i = 0; i < Math.max(e.length, a.length); i++) {
		if (e[i] !== a[i]) {
			return `line ${i + 1}\n      expected: ${e[i] ?? '(end)'}\n      actual:   ${a[i] ?? '(end)'}`;
		}
	}
	return 'different line ends';
}

/**
 * Compare a text with an expected file.
 * @param	{string}	file	Expected file (an absent file means an empty text).
 * @param	{string}	actual	Actual text.
 * @return	{?string}	Difference, or null.
 */
function compare(file, actual) {
	return difference(existsSync(file) ? read(file) : '', actual);
}

/**
 * Error message of a call, or null.
 * @param	{Function}	fn	Function.
 * @param	{Function}	type	Error class to catch (others are thrown).
 * @return	{?string}
 */
function errorOf(fn, type) {
	try {
		fn();
		return null;
	} catch (e) {
		if (e instanceof type) {
			return e.message;
		}
		throw e;
	}
}

// --- Cases: input → colors and warnings ---
for (const file of readdirSync(dir).filter(f => f.endsWith('.json')).sort()) {
	const name = file.replace(/\.json$/, '');
	if (name === 'errors') {
		continue;
	}
	let theme;
	try {
		theme = JSON.parse(read(join(dir, file)));
	} catch (e) {
		theme = null;
	}
	if (theme === null || typeof theme !== 'object') {
		report(name, 'invalid JSON');
		continue;
	}
	let colors, result;
	try {
		colors = MuTheme.compute(theme, rules);
		result = MuTheme.check(colors, rules);
	} catch (e) {
		report(name, 'error: ' + e.message);
		continue;
	}
	if (result.errors.length) {
		report(name, 'contrast errors:\n      ' + result.errors.join('\n      '));
		continue;
	}
	const warnings = result.warnings.length ? result.warnings.join('\n') + '\n' : '';
	report(name, compare(join(dir, `${name}.css`), MuTheme.css(colors, colorTemplate)) ?? compare(join(dir, `${name}.warnings.txt`), warnings));
}

// --- Invalid themes: expected error messages ---
JSON.parse(read(join(dir, 'errors.json'))).forEach((c, i) => {
	const message = errorOf(() => MuTheme.compute(c.theme, rules), InvalidArgumentError);
	report(`errors.json #${i + 1} ${JSON.stringify(c.theme)}`, (message === c.error) ? null : `\n      expected: ${c.error}\n      actual:   ${message ?? '(no error)'}`);
});

// --- The provided themes: dist/split/ and the recap pages ---
for (const theme of JSON.parse(read(join(root, 'build', 'mu.theme.json')))) {
	const name = MuTheme.name(theme);
	const colors = MuTheme.compute(theme, rules);
	const { warnings } = MuTheme.check(colors, rules);
	// without the banner of the build
	const dist = join(root, 'dist', 'split', `mu.color.${name}.css`);
	const expected = existsSync(dist) ? read(dist).replace(/^\n\/\*![^\n]*\*\/\n/, '') : null;
	report(`dist ${name}`, (expected === null) ? `cannot read ${dist}` : difference(expected, MuTheme.css(colors, colorTemplate)));
	const page = join(root, 'examples', `theme-${name}.html`);
	const html = MuTheme.page(colors, warnings, name, `<link rel="stylesheet" href="../dist/mu.${name}.css">`,
	                          '<a href="index.html">&larr; Back to examples</a>&nbsp;&nbsp;', pageTemplate);
	report(`page ${name}`, existsSync(page) ? difference(read(page), html) : `cannot read ${page}`);
}

// --- The palette ---
const palette = join(root, 'dist', 'mu.palette.css');
report('palette', existsSync(palette) ? difference(read(palette).replace(/^\/\*![^\n]*\*\/\n/, ''), MuPalette.css(MuPalette.compute(rules.palette))) : `cannot read ${palette}`);

console.log(`${failed ? '\n' : ''}${total} tests, ${failed} failed`);
process.exit(failed ? 1 : 0);
