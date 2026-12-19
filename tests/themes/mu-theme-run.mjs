/**
 * Computations of the JavaScript generator tests (mu-theme-test.mjs): this module only computes, without file access,
 * so that the same computations run in Node and in a browser (mu-theme-test.mjs --browser). The test script reads the
 * inputs, and compares the outputs with the expected files.
 */
import { MuTheme, InvalidArgumentError } from '../../build/lib/MuTheme.js';
import { MuPalette } from '../../build/lib/MuPalette.js';

/**
 * Compute the outputs of the tests.
 * @param	{Object}	input	{rules: text of mu.rules.json, colorTemplate, pageTemplate: texts of the templates,
 *				cases: [{name, theme}], errors: [theme], themes: [theme] (mu.theme.json)}.
 * @return	{Object}	{cases: [{css, warnings} or {failure}], errors: [message or null],
 *				themes: [{name, css, page}], palette: CSS}.
 */
export function run(input) {
	const rules = MuTheme.readRules(input.rules);
	const output = { cases: [], errors: [], themes: [], palette: null };

	// cases: input → colors and warnings
	for (const c of input.cases) {
		let colors, result;
		try {
			colors = MuTheme.compute(c.theme, rules);
			result = MuTheme.check(colors, rules);
		} catch (e) {
			output.cases.push({ failure: 'error: ' + e.message });
			continue;
		}
		if (result.errors.length) {
			output.cases.push({ failure: 'contrast errors:\n      ' + result.errors.join('\n      ') });
			continue;
		}
		output.cases.push({
			css:      MuTheme.css(colors, input.colorTemplate),
			warnings: result.warnings.length ? result.warnings.join('\n') + '\n' : '',
		});
	}

	// invalid themes: error messages
	for (const theme of input.errors) {
		try {
			MuTheme.compute(theme, rules);
			output.errors.push(null);
		} catch (e) {
			if (!(e instanceof InvalidArgumentError)) {
				throw e;
			}
			output.errors.push(e.message);
		}
	}

	// the provided themes: colors and recap pages
	for (const theme of input.themes) {
		const name = MuTheme.name(theme);
		const colors = MuTheme.compute(theme, rules);
		const { warnings } = MuTheme.check(colors, rules);
		output.themes.push({
			name: name,
			css:  MuTheme.css(colors, input.colorTemplate),
			page: MuTheme.page(colors, warnings, name, `<link rel="stylesheet" href="../dist/mu.${name}.css">`,
			                   '<a href="index.html">&larr; Back to examples</a>&nbsp;&nbsp;', input.pageTemplate),
		});
	}

	// the palette
	output.palette = MuPalette.css(MuPalette.compute(rules.palette));
	return output;
}
