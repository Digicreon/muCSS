#!/usr/bin/env node
/**
 * Reference tests of the JavaScript theme generator (build/lib/MuTheme.js): it must give exactly the same output as
 * the PHP generator, on the same files as mu-theme-test.php.
 *
 * Usage: node mu-theme-test.mjs [--verbose] [--browser] [--chrome=/path/to/chrome]
 *   --verbose   show every test, not only the failures
 *   --browser   run the computations in headless Chrome instead of Node (served on 127.0.0.1, random port)
 *   --chrome    Chrome or Chromium binary (default: the first found in the PATH)
 *
 * Tests:
 *   {case}.json → {case}.css and {case}.warnings.txt (expected files written by the PHP tests with --update)
 *   errors.json: invalid themes and their expected error messages
 *   dist/split/mu.color.{name}.css: the 20 themes of build/mu.theme.json
 *   examples/theme-{name}.html: their recap pages
 *   dist/mu.palette.css: the palette
 * The computations are in mu-theme-run.mjs, without file access, for Node and browsers. The expected files come from
 * the PHP generator, the reference: this script never writes them.
 */
import { readFileSync, readdirSync, existsSync, mkdtempSync, rmSync } from 'node:fs';
import { createServer } from 'node:http';
import { spawn, execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { dirname, join, normalize, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { run } from './mu-theme-run.mjs';

const args = process.argv.slice(2);
if (args.includes('--help')) {
	for (const line of readFileSync(fileURLToPath(import.meta.url), 'utf8').split('\n').slice(2)) {
		if (line.startsWith(' */')) break;
		if (line.startsWith(' *')) console.log(line.substring(3));
	}
	process.exit(0);
}
let chrome = null;
for (const arg of args) {
	if (arg.startsWith('--chrome=')) {
		chrome = arg.substring(9);
	} else if (arg !== '--verbose' && arg !== '--browser') {
		console.error(`Unknown option: ${arg} (see --help).`);
		process.exit(2);
	}
}
const verbose = args.includes('--verbose');
const browser = args.includes('--browser') || chrome !== null;
const dir = dirname(fileURLToPath(import.meta.url));
const root = join(dir, '..', '..');
const read = (file) => readFileSync(file, 'utf8');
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
 * Find a Chrome or Chromium binary in the PATH.
 * @return	{string}
 */
function findChrome() {
	for (const name of ['google-chrome', 'google-chrome-stable', 'chromium', 'chromium-browser']) {
		try {
			return execFileSync('which', [name], { encoding: 'utf8' }).trim();
		} catch (e) {
			// not this one
		}
	}
	console.error('Chrome not found, use --chrome=/path/to/chrome');
	process.exit(2);
}

// Chrome runs in its own process group, to stop and wait for all its processes (not on Windows)
const group = (process.platform !== 'win32');

/**
 * Stop Chrome and its child processes.
 * @param	{ChildProcess}	child	Chrome process.
 */
function killGroup(child) {
	try {
		if (group) {
			process.kill(-child.pid, 'SIGTERM');
		} else {
			child.kill();
		}
	} catch (e) {
		// already stopped
	}
}

/**
 * Wait until no process of a group is left.
 * @param	{number}	pid		Process group ID (the Chrome process).
 * @param	{number}	limit		Time after which it stops waiting.
 * @param	{Function}	callback	Called once the group is empty, or at the limit.
 */
function waitGroup(pid, limit, callback) {
	try {
		if (group && Date.now() < limit) {
			process.kill(-pid, 0);
			setTimeout(() => waitGroup(pid, limit, callback), 50);
			return;
		}
	} catch (e) {
		// no process left in the group
	}
	callback();
}

/**
 * Run the computations (run() of mu-theme-run.mjs) in headless Chrome. A local server gives Chrome a page that
 * imports the module, the modules of the generator, and the input; the page sends back the output.
 * @param	{Object}	input	Input of run().
 * @param	{string}	chrome	Chrome binary.
 * @return	{Promise<Object>}	{userAgent, output}.
 */
function runInChrome(input, chrome) {
	const page = `<!DOCTYPE html>
<meta charset="utf-8">
<script>
	addEventListener('error', (e) => fetch('/result', { method: 'POST', body: JSON.stringify({ crash: String(e.message) }) }));
</script>
<script type="module">
	import { run } from '/tests/themes/mu-theme-run.mjs';
	let result;
	try {
		result = { userAgent: navigator.userAgent, output: run(await (await fetch('/input')).json()) };
	} catch (e) {
		result = { crash: e.stack || String(e) };
	}
	await fetch('/result', { method: 'POST', body: JSON.stringify(result) });
</script>
`;
	const profile = mkdtempSync(join(tmpdir(), 'mu-theme-test-'));
	return new Promise((resolve) => {
		let child = null;
		const done = (error, result) => {
			clearTimeout(timer);
			process.removeListener('SIGINT', interrupt);
			server.close();
			// Chrome and its child processes write to the profile until they exit: remove it only then
			const finish = () => {
				rmSync(profile, { recursive: true, force: true, maxRetries: 5 });
				if (error) {
					console.error(`Browser: ${error}`);
					process.exit(2);
				}
				resolve(result);
			};
			if (child && child.pid !== undefined && child.exitCode === null && child.signalCode === null) {
				child.once('exit', () => waitGroup(child.pid, Date.now() + 5000, finish));
				killGroup(child);
			} else {
				finish();
			}
		};
		const timer = setTimeout(() => done('no result after 60 s'), 60000);
		// Chrome is not in the group of the terminal: stop it on Ctrl-C
		const interrupt = () => done('interrupted');
		process.once('SIGINT', interrupt);
		const server = createServer((req, res) => {
			const url = new URL(req.url, 'http://127.0.0.1');
			if (req.method === 'POST' && url.pathname === '/result') {
				let body = '';
				req.setEncoding('utf8');
				req.on('data', (chunk) => body += chunk);
				req.on('end', () => {
					res.end();
					const result = JSON.parse(body);
					if (result.crash) {
						done(result.crash);
					} else {
						done(null, result);
					}
				});
				return;
			}
			let type = 'text/javascript', content = null;
			if (url.pathname === '/') {
				[type, content] = ['text/html; charset=utf-8', page];
			} else if (url.pathname === '/input') {
				[type, content] = ['application/json', JSON.stringify(input)];
			} else if (url.pathname.endsWith('.js') || url.pathname.endsWith('.mjs')) {
				// only the modules of the repository
				const file = normalize(join(root, decodeURIComponent(url.pathname)));
				if (file.startsWith(normalize(root) + sep) && existsSync(file)) {
					content = readFileSync(file);
				}
			}
			res.writeHead(content === null ? 404 : 200, { 'Content-Type': type, 'Cache-Control': 'no-store' });
			res.end(content ?? '');
		});
		server.listen(0, '127.0.0.1', () => {
			const url = `http://127.0.0.1:${server.address().port}/`;
			child = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
			                          `--user-data-dir=${profile}`, url], { stdio: 'ignore', detached: group });
			child.on('error', (e) => done(`cannot run ${chrome}: ${e.message}`));
		});
	});
}

// --- Inputs ---
const input = {
	rules:         read(join(root, 'build', 'mu.rules.json')),
	colorTemplate: read(join(root, 'build', 'mu.color.template.css')),
	pageTemplate:  read(join(root, 'build', 'mu.theme.template.html')),
	cases:         [],
	errors:        [],
	themes:        JSON.parse(read(join(root, 'build', 'mu.theme.json'))),
};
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
	input.cases.push({ name, theme });
}

const errorCases = JSON.parse(read(join(dir, 'errors.json')));
input.errors = errorCases.map(c => c.theme);

// --- Outputs: computed here, or in Chrome ---
let output;
if (browser) {
	const result = await runInChrome(input, chrome ?? findChrome());
	console.log(`Browser: ${result.userAgent}`);
	output = result.output;
} else {
	output = run(input);
}

// --- Cases: input → colors and warnings ---
input.cases.forEach((c, i) => {
	const o = output.cases[i];
	report(c.name, o.failure ?? compare(join(dir, `${c.name}.css`), o.css) ?? compare(join(dir, `${c.name}.warnings.txt`), o.warnings));
});

// --- Invalid themes: expected error messages ---
errorCases.forEach((c, i) => {
	const message = output.errors[i];
	report(`errors.json #${i + 1} ${JSON.stringify(c.theme)}`, (message === c.error) ? null : `\n      expected: ${c.error}\n      actual:   ${message ?? '(no error)'}`);
});

// --- The provided themes: dist/split/ and the recap pages ---
for (const { name, css, page } of output.themes) {
	// without the banner of the build
	const dist = join(root, 'dist', 'split', `mu.color.${name}.css`);
	const expected = existsSync(dist) ? read(dist).replace(/^\n\/\*![^\n]*\*\/\n/, '') : null;
	report(`dist ${name}`, (expected === null) ? `cannot read ${dist}` : difference(expected, css));
	const file = join(root, 'examples', `theme-${name}.html`);
	report(`page ${name}`, existsSync(file) ? difference(read(file), page) : `cannot read ${file}`);
}

// --- The palette ---
const palette = join(root, 'dist', 'mu.palette.css');
report('palette', existsSync(palette) ? difference(read(palette).replace(/^\/\*![^\n]*\*\/\n/, ''), output.palette) : `cannot read ${palette}`);

console.log(`${failed ? '\n' : ''}${total} tests, ${failed} failed`);
process.exit(failed ? 1 : 0);
