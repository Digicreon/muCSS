#!/usr/bin/env node
/**
 * µCSS theme generator: computes the colors of a theme (CSS variables) from one or more colors.
 * JavaScript version of mu-theme.php (same options, same output), plus the full stylesheet and the recap page.
 *
 * Usage: node mu-theme.mjs [--theme=FILE] [--primary=COLOR] [--contrast=COLOR] ... [--output=FILE]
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
 *   --bundle=FILE      write the full stylesheet of the theme into FILE: ../dist/split/mu.core.css followed by
 *                      the colors, as "php mu-build.php --theme=FILE --output=FILE" does
 *   --page=FILE        write the recap page of the theme into FILE; it loads the stylesheet of --bundle, or
 *                      contains it without --bundle
 *   --no-minify        with --bundle or --page: keep the stylesheet readable (it is minified by default)
 *
 * A COLOR is a palette family ("red"), a palette shade ("red-250") or a hex color ("#3a5ccc"). A shade or a hex
 * color is kept as the fill (solid background, e.g. buttons) of its role; the other colors of the role are computed.
 * The generator fails if a computed color misses a contrast of the rules; a given fill whose text misses the
 * contrast only gives a warning.
 * With --bundle or --page, the colors are only written if --output is given (not to the standard output).
 */
import { readFileSync, writeFileSync, realpathSync } from 'node:fs';
import { basename, dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { MuTheme, InvalidArgumentError, RuntimeError } from './lib/MuTheme.js';
import { Php } from './lib/MuColor.js';

const COLOR_OPTIONS = ['primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error', 'neutral'];
const VALUE_OPTIONS = [...COLOR_OPTIONS, 'theme', 'harmony', 'name', 'rules', 'output', 'bundle', 'page'];
const FLAG_OPTIONS = ['json', 'no-minify', 'help'];
const DIR = dirname(fileURLToPath(import.meta.url));

/**
 * Print an error and exit.
 * @param	{string}	message	Message.
 */
function fail(message) {
	process.stderr.write(`Error: ${message}\n`);
	process.exit(1);
}

/**
 * Read a file, or exit.
 * @param	{string}	file	Path.
 * @param	{string}	what	What the file is, for the error message.
 * @return	{string}
 */
function read(file, what) {
	try {
		return readFileSync(file, 'utf8');
	} catch (e) {
		fail(`cannot read ${what}: ${file}`);
	}
}

/**
 * Write a file, or exit.
 * @param	{string}	file	Path.
 * @param	{string}	content	Content.
 */
function write(file, content) {
	try {
		writeFileSync(file, content);
	} catch (e) {
		fail(`cannot write ${file}`);
	}
}

/**
 * Pad a text to a width counted in bytes, as PHP's printf() does.
 * @param	{string}	text	Text.
 * @param	{number}	width	Width.
 * @return	{string}
 */
function pad(text, width) {
	return text + ' '.repeat(Math.max(0, width - Buffer.byteLength(text)));
}

/**
 * Minify CSS text: remove the comments and the useless spaces. Strings and url() contents are left untouched.
 * Copy of minify() in mu-build.php ("\s" of PCRE, without the "u" flag, is the ASCII spaces only).
 * @param	{string}	css	CSS text.
 * @return	{string}	Minified text.
 */
function minify(css) {
	const kept = [];
	css = css.replace(/\/\*.*?\*\/|"(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*'|\burl\([ \t\n\v\f\r]*[^"' \t\n\v\f\r][^)]*\)/gs, (m) => {
		if (m.startsWith('/*')) {
			return '\x03';
		}
		kept.push(m);
		return '\x01' + (kept.length - 1) + '\x02';
	});
	// a comment next to a space or a separator disappears, otherwise it separates two values
	css = css.replace(/^\x03+|(?<=[ \t\n\v\f\r{}();:,])\x03+|\x03+(?=[ \t\n\v\f\r{}();:,\x03]|$)/g, '');
	css = css.replace(/\x03+/g, '/**/');
	css = css.replace(/[ \t\n\v\f\r]+/g, ' ');
	// not ':', which starts a pseudo-class in selectors, where the space before it is a descendant combinator
	css = css.replace(/[ \t\n\v\f\r]*([{};,])[ \t\n\v\f\r]*/g, '$1');
	// ':' only inside declaration blocks (the innermost ones)
	css = css.replace(/\{([^{}]*)\}/g, (m, block) => '{' + block.replace(/[ \t\n\v\f\r]*:[ \t\n\v\f\r]*/g, ':') + '}');
	css = css.replaceAll(';}', '}');
	return css.replace(/\x01(\d+)\x02/g, (m, i) => kept[Number(i)]);
}

// --- Options: "--name=value" or "--name value" ---
const opts = {};
const argv = process.argv.slice(2);
for (let i = 0; i < argv.length; i++) {
	const m = argv[i].match(/^--([a-z-]+)(?:=(.*))?$/s);
	if (!m || (!VALUE_OPTIONS.includes(m[1]) && !FLAG_OPTIONS.includes(m[1]))) {
		fail(`unknown argument '${argv[i]}' (see --help).`);
	}
	const name = m[1];
	let value = m[2] ?? true;
	if (name in opts) {
		fail(`option --${name} given more than once.`);
	}
	if (VALUE_OPTIONS.includes(name) && value === true) {
		if (i + 1 >= argv.length || argv[i + 1].startsWith('--')) {
			fail(`missing value for option --${name}.`);
		}
		value = argv[++i];
	} else if (FLAG_OPTIONS.includes(name) && value !== true) {
		fail(`option --${name} takes no value.`);
	}
	opts[name] = value;
}
if (opts.help) {
	const doc = readFileSync(fileURLToPath(import.meta.url), 'utf8').match(/\/\*\*\n(.*?)\*\//s);
	process.stdout.write(doc[1].replace(/^ \* ?/gm, ''));
	process.exit(0);
}

// --- Theme: file, then options ---
let theme = {};
if (opts.theme !== undefined) {
	try {
		theme = JSON.parse(read(opts.theme, 'theme file'));
	} catch (e) {
		theme = null;
	}
	if (theme === null || typeof theme !== 'object' || Array.isArray(theme)) {
		fail(`the theme file must contain one JSON object: ${opts.theme}`);
	}
}
for (const key of [...COLOR_OPTIONS, 'name']) {
	if (opts[key] !== undefined) {
		theme[key] = opts[key];
	}
}
if (opts.harmony !== undefined) {
	theme.harmony = opts.harmony;
	const m = opts.harmony.match(/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/);
	if (m) {
		theme.harmony = [parseFloat(m[1]), parseFloat(m[2])];
	}
}

// --- Colors ---
let rules, colors, errors, warnings;
try {
	const rulesFile = opts.rules ?? join(DIR, 'mu.rules.json');
	rules = MuTheme.readRules(read(rulesFile, 'rules file'), basename(rulesFile));
	colors = MuTheme.compute(theme, rules);
	({ errors, warnings } = MuTheme.check(colors, rules));
} catch (e) {
	if (e instanceof InvalidArgumentError || e instanceof RuntimeError || e instanceof SyntaxError) {
		fail(e.message);
	}
	throw e;
}
const name = MuTheme.name(theme);
process.stderr.write(`Theme '${name}':\n`);
for (const [role, family] of Object.entries(colors.families)) {
	const fill = colors.roles[role] ? `  fill ${colors.roles[role].light.fill} / ${colors.roles[role].dark.fill}` : '';
	process.stderr.write(`  ${pad(role, 9)} ${pad(family, 36)}${fill}\n`);
}
for (const warning of warnings) {
	process.stderr.write(`Warning: ${warning}\n`);
}
if (errors.length) {
	process.stderr.write('  ' + errors.join('\n  ') + '\n');
	fail(`the theme misses ${errors.length} contrast(s) of the rules (see mu.rules.json)`);
}

// --- Colors output ---
const css = MuTheme.css(colors, read(join(DIR, 'mu.color.template.css'), 'template'));
let output = css;
if (opts.json) {
	const { internal, ...rest } = colors;
	output = JSON.stringify({ name, ...rest }, null, 4) + '\n';
}
if (opts.output !== undefined) {
	write(opts.output, output);
	process.stderr.write(`Written: ${opts.output}\n`);
} else if (opts.bundle === undefined && opts.page === undefined) {
	process.stdout.write(output);
}

// --- Full stylesheet and recap page, as mu-build.php writes them ---
if (opts.bundle !== undefined || opts.page !== undefined) {
	const version = JSON.parse(read(join(DIR, '..', 'package.json'), 'package.json')).version || 'dev';
	const split = join(DIR, '..', 'dist', 'split');
	const color = `\n/*! µCSS v${version} theme colors: ${name} */\n` + css;
	const bundle = opts['no-minify'] ? read(join(split, 'mu.core.css'), 'core stylesheet (build it first)') + color
	                                 : read(join(split, 'mu.core.min.css'), 'core stylesheet (build it first)')
	                                   + `/*! µCSS theme colors: ${name} */\n` + minify(color).trim() + '\n';
	if (opts.bundle !== undefined) {
		write(opts.bundle, bundle);
		process.stderr.write(`Written: ${opts.bundle} (full stylesheet${opts['no-minify'] ? '' : ', minified'})\n`);
	}
	if (opts.page !== undefined) {
		let stylesheet = `<style>\n${bundle.trim()}\n</style>`;
		if (opts.bundle !== undefined) {
			let href;
			try {
				href = relative(realpathSync(dirname(opts.page)), join(realpathSync(dirname(opts.bundle)), basename(opts.bundle)));
			} catch (e) {
				fail(`cannot write ${opts.page}`);
			}
			stylesheet = `<link rel="stylesheet" href="${Php.htmlspecialchars(href)}">`;
		}
		write(opts.page, MuTheme.page(colors, warnings, name, stylesheet, '', read(join(DIR, 'mu.theme.template.html'), 'template')));
		process.stderr.write(`Written: ${opts.page} (recap page)\n`);
	}
}
