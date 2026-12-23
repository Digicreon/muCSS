/**
 * µCSS theme colors: role and surface colors of a theme, for light and dark modes, written as CSS variables.
 *
 * JavaScript version of MuTheme.php: same operations, same order, same scans, same messages. ES module, without
 * dependency and without file access (for Node and browsers): the rules and the templates are given as text or objects.
 * Differences with the PHP API:
 * - readRules() takes the content of mu.rules.json (text or decoded object), not a path;
 * - check() returns {errors, warnings};
 * - css() and page() take the text of their template (build/mu.color.template.css, build/mu.theme.template.html).
 *
 * Colors are chosen by contrast (WCAG 2), following the rules of build/mu.rules.json. Each value is written once
 * (level 1, "--mu-primary-light", "--mu-primary-dark" on :root), then the light and dark mode blocks only point to
 * them (level 2, "--mu-primary: var(--mu-primary-light)").
 *
 * A theme is an object: role => color. Only "primary" is required; the other roles are derived when missing ("contrast"
 * and "accent" by the harmony, "secondary" from the primary, "tertiary" from the neutral, the semantic roles from their
 * candidate families). A color is a palette family ("red", shade chosen by the engine), a palette shade ("red-250") or
 * a hex color ("#3a5ccc"); a shade or a hex color is kept as the fill (solid background) of the role. Other keys:
 * "neutral" (family, shade, hex color or "auto": hue of the primary), "harmony" (name or pair of angles), "name".
 *
 * The regular expressions end with "\n?$" where PHP has "$" (which also matches before a final newline).
 */
import { InvalidArgumentError, MuColor, Php, RuntimeError } from './MuColor.js';
import { MuPalette } from './MuPalette.js';

export { InvalidArgumentError, RuntimeError };

/** Hex colors by source and lightness (cache of hex()). */
const hexCache = new Map();

export class MuTheme {
	/** Roles, in output order. */
	static ROLES = ['primary', 'secondary', 'tertiary', 'contrast', 'spark', 'accent', 'pop', 'success', 'info', 'warning', 'error'];
	/** Keys a theme may give. */
	static THEME_KEYS = ['name', 'primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error', 'neutral', 'harmony'];
	/** Keys of a theme whose value is a color. */
	static COLOR_KEYS = ['primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error'];
	/** Roles derived by the harmony when missing. */
	static HARMONY_ROLES = ['contrast', 'accent'];
	/** Light variants: role => role it derives from. */
	static LIGHT_VARIANTS = { spark: 'contrast', pop: 'accent' };
	/** Semantic roles. */
	static SEMANTIC_ROLES = ['success', 'info', 'warning', 'error'];
	/** Variables of a role: kind => suffix of the variable name. */
	static KINDS = {
		'base':              '',
		'hover':             '-hover',
		'focus':             '-focus',
		'underline':         '-underline',
		'border':            '-border',
		'fill':              '-fill',
		'fill-hover':        '-fill-hover',
		'inverse':           '-inverse',
		'inverse-filter':    '-inverse-filter',
		'background':        '-background',
		'background-strong': '-background-strong',
		'separator':         '-separator',
		'gradient':          '-gradient',
	};
	/** Modes. */
	static MODES = ['light', 'dark'];
	/** Lightness scans go by steps of 1/SCAN_STEPS. */
	static SCAN_STEPS = 1000;
	/** Pointers written in the light and dark mode blocks: variable => variable it points to. */
	static ALIASES = {
		'blockquote-border-color':          'muted-border-color',
		'blockquote-footer-color':          'muted-color',
		'code-color':                       'muted-color',
		'h6-color':                         'muted-color',
		'form-element-placeholder-color':   'muted-color',
		'code-kbd-background-color':        'color',
		'code-kbd-color':                   'background-color',
		'form-element-active-border-color': 'primary-border',
		'form-element-focus-color':         'primary-border',
		'form-element-invalid-focus-color': 'form-element-invalid-active-border-color',
		'form-element-valid-focus-color':   'form-element-valid-active-border-color',
		'switch-checked-background-color':  'primary-fill',
		'range-thumb-border-color':         'background-color',
		'range-thumb-color':                'form-element-border-color',
		'range-thumb-active-color':         'primary-fill',
		'progress-color':                   'primary-fill',
		'accordion-active-summary-color':   'primary-hover',
		'accordion-close-summary-color':    'color',
		'accordion-open-summary-color':     'muted-color',
		'dropdown-color':                   'color',
	};
	/** Colors that come from the roles (written after them). */
	static OTHER_NAMES = new Set([
		'text-selection-color', 'mark-background-color', 'mark-color', 'ins-color', 'del-color',
		'form-element-valid-border-color', 'form-element-valid-active-border-color',
		'form-element-invalid-border-color', 'form-element-invalid-active-border-color', 'icon-valid', 'icon-invalid',
	]);

	/**
	 * Form validation icon (valid).
	 * @param	{string}	stroke	Stroke color, URL-encoded.
	 * @return	{string}
	 */
	static iconValid(stroke) {
		return `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${stroke}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'%3E%3C/polyline%3E%3C/svg%3E")`;
	}

	/**
	 * Form validation icon (invalid).
	 * @param	{string}	stroke	Stroke color, URL-encoded.
	 * @return	{string}
	 */
	static iconInvalid(stroke) {
		return `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${stroke}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'%3E%3C/circle%3E%3Cline x1='12' y1='8' x2='12' y2='12'%3E%3C/line%3E%3Cline x1='12' y1='16' x2='12.01' y2='16'%3E%3C/line%3E%3C/svg%3E")`;
	}

	/**
	 * Read the color rules (palette, neutral, roles, checks).
	 * @param	{string|Object}	json	Content of the rules file (text, or decoded object).
	 * @param	{string}	file	Name of the rules file, for the error messages.
	 * @return	{Object}	The rules; their "palette" part is validated by MuPalette.readRules().
	 * @throws	{RuntimeError}	If the rules are not valid.
	 */
	static readRules(json, file = 'mu.rules.json') {
		const palette = MuPalette.readRules(json, file);
		const rules = (typeof json === 'string') ? JSON.parse(json) : json;
		for (const section of ['neutral', 'roles', 'checks']) {
			if (!MuPalette.isObject(rules[section])) {
				throw new RuntimeError(`'${file}' has no valid '${section}' section.`);
			}
		}
		return { ...rules, palette };
	}

	/**
	 * Compute the colors of a theme.
	 * @param	{Object}	theme	Theme (see the module description).
	 * @param	{Object}	rules	Rules, as returned by readRules().
	 * @return	{Object}	{families: role => description, roles: role => mode => kind => value,
	 *			colors: mode => name => value, internal: mode => name => hex (colors only used by the checks),
	 *			given: roles whose fill was given (shade or hex color), warnings: messages}.
	 * @throws	{InvalidArgumentError}	If the theme is not valid.
	 * @throws	{RuntimeError}	If the rules are not valid.
	 */
	static compute(theme, rules) {
		MuTheme.validateTheme(theme, rules);
		const out = { families: {}, roles: {}, colors: {}, internal: {}, given: [], warnings: [] };

		// primary
		const inputs = {};
		for (const key of MuTheme.COLOR_KEYS) {
			if (MuTheme.isset(theme, key)) {
				inputs[key] = MuTheme.input(theme[key], rules);
				if (inputs[key].fill !== null) {
					out.given.push(key);
				}
			}
		}
		const primary = inputs.primary.source;
		const primaryFill = inputs.primary.fill ?? MuTheme.fill(primary, rules);
		const isGrey = (MuTheme.chroma(primary, primaryFill.l) < MuTheme.rule(rules, 'roles.greyChroma'));

		// neutral colors
		const neutralValue = theme.neutral ?? MuTheme.rule(rules, 'neutral.family');
		let neutral, neutralLabel;
		if (neutralValue === 'auto') {
			neutral = MuTheme.neutralSource(primary, rules);
			neutralLabel = 'auto (' + inputs.primary.label + ')';
		} else {
			neutral = MuTheme.neutralSource(MuTheme.input(neutralValue, rules).source, rules);
			neutralLabel = neutralValue;
		}
		for (const mode of MuTheme.MODES) {
			out.colors[mode] = MuTheme.neutralColors(neutral, mode, rules);
		}

		// semantic roles away from the primary, then harmony roles (the complementary harmony moves away from the
		// semantic hues), then semantic roles away from the primary and the derived harmony roles
		const avoid = isGrey ? [] : [primary.hue];
		const semanticHues = {};
		for (const role of MuTheme.SEMANTIC_ROLES) {
			semanticHues[role] = MuTheme.isset(inputs, role) ? inputs[role].source.hue : MuTheme.rule(rules, 'palette.families.' + MuTheme.semanticFamily(role, avoid, rules) + '.hue');
		}
		const derived = [];
		const [harmonyName, angles] = MuTheme.harmony(theme.harmony ?? MuTheme.rule(rules, 'roles.harmony.default'), rules);
		MuTheme.HARMONY_ROLES.forEach((role, i) => {
			if (MuTheme.isset(inputs, role)) {
				return;
			}
			const angle = MuTheme.harmonyAngle(angles[i], primary.hue, semanticHues);
			let source, fill;
			if (angle == 0) {
				// same hue: the fill moves away from the primary fill
				source = primary;
				fill = MuTheme.fillNear(source, primaryFill.l + MuTheme.rule(rules, `roles.harmony.sameHueFill.${role}`), rules);
			} else {
				source = MuTheme.wheelSource(primary.hue + angle, rules);
				fill = null;
			}
			inputs[role] = { source, fill, label: `${harmonyName} ${MuTheme.signed(angle)}°, hue ${Php.int(Php.round(source.hue))}` };
			if (angle != 0) {
				avoid.push(source.hue);
				derived.push(role);
			}
		});
		for (const role of MuTheme.SEMANTIC_ROLES) {
			if (!MuTheme.isset(inputs, role)) {
				const family = MuTheme.semanticFamily(role, avoid, rules);
				inputs[role] = { source: MuTheme.familySource(family, rules), fill: null, label: family };
			}
		}
		// a derived harmony role still near a semantic role is only a warning
		for (const role of derived) {
			for (const semantic of MuTheme.SEMANTIC_ROLES) {
				const distance = MuTheme.hueDistance(inputs[role].source.hue, inputs[semantic].source.hue);
				if (distance < MuTheme.rule(rules, 'roles.harmony.warningAngle')) {
					out.warnings.push(`${role} (${inputs[role].label}) is only ${Php.int(Php.round(distance))}° from ${semantic} (${inputs[semantic].label}): give "${role}" or "${semantic}" in the theme to change it.`);
				}
			}
		}

		// roles
		for (const role of MuTheme.ROLES) {
			if (role === 'tertiary' && !MuTheme.isset(inputs, 'tertiary')) {
				out.families[role] = 'neutral';
				out.roles[role] = MuTheme.tertiary(neutral, out.colors, out.internal, rules);
				continue;
			}
			if (Object.hasOwn(MuTheme.LIGHT_VARIANTS, role)) {
				const parent = MuTheme.LIGHT_VARIANTS[role];
				out.families[role] = inputs[parent].label + ' (light)';
				out.roles[role] = MuTheme.lightVariant(inputs[parent].source, out.roles[parent], out.colors, out.internal, role, rules);
				continue;
			}
			let source, fill;
			if (role === 'secondary' && !MuTheme.isset(inputs, 'secondary')) {
				[source, fill] = MuTheme.secondarySource(primary, primaryFill, rules);
				out.families[role] = inputs.primary.label + ' (muted)';
			} else {
				source = inputs[role].source;
				fill = (role === 'primary') ? primaryFill : (inputs[role].fill ?? MuTheme.fill(source, rules));
				out.families[role] = inputs[role].label;
			}
			out.roles[role] = MuTheme.role(source, fill, out.colors, out.internal, role, rules);
		}
		out.families.neutral = neutralLabel;

		// filter that gives the inverse color to the icons of a solid background (the icons are grey images)
		for (const byMode of Object.values(out.roles)) {
			for (const mode of MuTheme.MODES) {
				byMode[mode]['inverse-filter'] = (MuColor.luminance(byMode[mode].inverse) > 0.18) ? 'brightness(0) invert(1)' : 'brightness(0)';
			}
		}

		// colors that come from the roles
		for (const mode of MuTheme.MODES) {
			const roles = out.roles;
			MuTheme.union(out.colors[mode], {
				'text-selection-color':                     MuTheme.rgba(roles.primary[mode].base, MuTheme.rule(rules, `roles.selection.${mode}`)),
				'mark-background-color':                    roles.warning[mode].background,
				'mark-color':                               out.colors[mode].color,
				'ins-color':                                roles.success[mode].base,
				'del-color':                                roles.error[mode].base,
				'form-element-valid-border-color':          roles.success[mode].border,
				'form-element-valid-active-border-color':   roles.success[mode].base,
				'form-element-invalid-border-color':        roles.error[mode].border,
				'form-element-invalid-active-border-color': roles.error[mode].base,
				'icon-valid':                               MuTheme.iconValid('%23' + roles.success[mode].base.substring(1)),
				'icon-invalid':                             MuTheme.iconInvalid('%23' + roles.error[mode].base.substring(1)),
			});
		}
		return out;
	}

	/**
	 * Check the contrasts listed in the rules.
	 * A missed contrast of the inverse text on a fill given by the theme (shade or hex color) is only a warning; the
	 * warnings of compute() are added.
	 * @param	{Object}	colors	Theme colors, as returned by compute().
	 * @param	{Object}	rules	Rules, as returned by readRules().
	 * @return	{Object}	{errors: one message per contrast that is not reached (empty if all are),
	 *			warnings: one message per warning}.
	 * @throws	{RuntimeError}	If a check names an unknown color.
	 */
	static check(colors, rules) {
		const errors = [];
		const warnings = [...(colors.warnings ?? [])];
		for (const mode of MuTheme.MODES) {
			const values = MuTheme.flatten(colors, mode);
			for (const check of MuTheme.rule(rules, 'checks.list')) {
				const roles = JSON.stringify(check).includes('{role}') ? MuTheme.ROLES : [null];
				for (const role of roles) {
					const name = check.color.replaceAll('{role}', role ?? '');
					const color = MuTheme.checkedColor(values, name);
					for (let on of check.on) {
						on = on.replaceAll('{role}', role ?? '');
						const ratio = MuColor.contrast(color, MuTheme.checkedColor(values, on));
						if (ratio < check.min) {
							const message = `${mode}: --mu-${name} on --mu-${on} = ${Php.round(Math.floor(ratio * 100) / 100, 2).toFixed(2)}:1 (${check.min} required)`;
							if (check.color === '{role}-inverse' && (colors.given ?? []).includes(role)) {
								warnings.push(`text contrast on a given fill, ${message}`);
							} else {
								errors.push(message);
							}
						}
					}
				}
			}
		}
		return { errors, warnings };
	}

	/**
	 * Write the CSS of a theme, from the template build/mu.color.template.css.
	 * @param	{Object}	colors	Theme colors, as returned by compute().
	 * @param	{string}	template	Text of the template.
	 * @return	{string}
	 */
	static css(colors, template) {
		const names = MuTheme.variableNames(colors);
		const list = [];
		for (const [role, family] of Object.entries(colors.families)) {
			list.push(`${role} ${family}`);
		}
		// level 1: the values
		const values = [`/* neutral (${colors.families.neutral}) */`];
		for (const [group, groupNames] of Object.entries(names)) {
			if (group !== 'neutral') {
				values.push('', (group === 'other') ? '/* from the roles */' : `/* ${group} (${colors.families[group]}) */`);
			}
			for (const [name, value] of Object.entries(groupNames)) {
				values.push(`--mu-${name}-light: ${value.light};`, `--mu-${name}-dark: ${value.dark};`);
			}
		}
		// level 2: the light and dark modes
		const block = (mode) => {
			const lines = [`color-scheme: ${mode};`];
			for (const groupNames of Object.values(names)) {
				for (const name of Object.keys(groupNames)) {
					lines.push(`--mu-${name}: var(--mu-${name}-${mode});`);
				}
			}
			for (const [name, target] of Object.entries(MuTheme.ALIASES)) {
				lines.push(`--mu-${name}: var(--mu-${target});`);
			}
			return lines.join('\n');
		};
		return MuTheme.template(template, {
			families: Php.wordwrap(list.join(', '), 110),
			values:   values.join('\n'),
			light:    block('light'),
			dark:     block('dark'),
		});
	}

	/**
	 * Write the recap page of a theme (all the components), from the template build/mu.theme.template.html. It starts
	 * with the colors of the roles and of the neutral, with their hex values, and the warnings of the theme.
	 * @param	{Object}	colors		Theme colors, as returned by compute().
	 * @param	{string[]}	warnings	Warnings, as returned by check().
	 * @param	{string}	name		Theme name.
	 * @param	{string}	stylesheet	HTML that loads the full stylesheet of the theme ("<link>" or "<style>").
	 * @param	{string}	back		HTML of the link back to the examples, or an empty string.
	 * @param	{string}	template	Text of the template.
	 * @return	{string}
	 */
	static page(colors, warnings, name, stylesheet, back, template) {
		const hex = (light, dark) => '<small>' + ((light === dark) ? light : `${light} / ${dark}`) + '</small>';
		const cell = (style, text, light, dark) => `<td><span class="swatch" style="${style}">${text}</span>` + hex(light, dark) + '</td>';
		const row = (role, from, cells) => `<tr>\n\t<th scope="row">${role}</th>\n\t<td>` + Php.htmlspecialchars(from) + '</td>\n\t' + cells.join('\n\t') + '\n</tr>';
		const rows = [];
		for (const role of MuTheme.ROLES) {
			const [l, d] = [colors.roles[role].light, colors.roles[role].dark];
			rows.push(row(role, colors.families[role], [
				cell(`color: var(--mu-${role})`, 'Aa', l.base, d.base),
				cell(`background: var(--mu-${role}-fill); color: var(--mu-${role}-inverse)`, 'Aa', l.fill, d.fill),
				cell(`background: var(--mu-${role}-background); color: var(--mu-${role})`, 'Aa', l.background, d.background),
			]));
		}
		const [l, d] = [colors.colors.light, colors.colors.dark];
		rows.push(row('neutral', colors.families.neutral, [
			cell('color: var(--mu-color)', 'Aa', l.color, d.color),
			cell('background: var(--mu-surface-color); color: var(--mu-color)', 'Aa', l['surface-color'], d['surface-color']),
			cell('background: var(--mu-background-color); color: var(--mu-color)', 'Aa', l['background-color'], d['background-color']),
		]));
		const section = [
			'<!-- Colors -->',
			'<section>',
			'\t<h2>Colors</h2>',
			'\t<p>Text, fill (solid background) and tint (light background) of each role. Hex values: light mode / dark mode.</p>',
			'\t<div class="overflow-auto">',
			'\t\t<table>',
			'\t\t\t<thead>',
			'\t\t\t\t<tr><th scope="col">Role</th><th scope="col">From</th><th scope="col">Text</th><th scope="col">Fill</th><th scope="col">Tint</th></tr>',
			'\t\t\t</thead>',
			'\t\t\t<tbody>',
			'\t\t\t\t' + rows.join('\n').replaceAll('\n', '\n\t\t\t\t'),
			'\t\t\t</tbody>',
			'\t\t</table>',
			'\t</div>',
		];
		if (warnings.length) {
			section.push('\t<div class="alert alert-warning">', '\t\t<strong class="alert-title">Warnings</strong>', '\t\t<ul>');
			for (const warning of warnings) {
				section.push('\t\t\t<li>' + Php.htmlspecialchars(warning) + '</li>');
			}
			section.push('\t\t</ul>', '\t</div>');
		}
		section.push('</section>');
		return MuTheme.template(template, {
			name:       name,
			title:      Php.ucfirst(name),
			stylesheet: stylesheet,
			back:       back,
			colors:     section.join('\n'),
		});
	}

	/**
	 * Fill a template: each "{{key}}" marker is replaced by its value. When a value has several lines, the text before
	 * the marker on its line is repeated before each of them (the indentation, or " * " in a comment), except on the
	 * empty lines. A marker alone on its line with an empty value removes the line. The PHP version of the generator
	 * fills the same templates the same way.
	 * @param	{string}	template	Template.
	 * @param	{Object}	values		Values: key => text.
	 * @return	{string}
	 * @throws	{RuntimeError}	If a marker has no value.
	 */
	static template(template, values) {
		// a marker alone on its line, without value: the line disappears
		template = template.replace(/^[ \t]*\{\{([a-z]+)\}\}[ \t]*\n/gm, (m0, key) => (MuTheme.isset(values, key) && values[key] === '') ? '' : m0);
		return template.replace(/^(.*?)\{\{([a-z]+)\}\}/gm, (m0, before, key) => {
			if (!MuTheme.isset(values, key)) {
				throw new RuntimeError(`no value for the template marker {{${key}}}.`);
			}
			const lines = String(values[key]).split('\n');
			const first = lines.shift();
			let out = (first === '' && lines.length) ? MuTheme.rtrim(before) : before + first;
			for (const line of lines) {
				out += '\n' + ((line === '') ? MuTheme.rtrim(before) : before + line);
			}
			return out;
		});
	}

	/**
	 * Minify CSS text: remove the comments and the useless spaces. Strings and url() contents are left untouched. Same
	 * text as the PHP version ("\s" of PCRE, without the "u" flag, is the ASCII spaces only).
	 * @param	{string}	css	CSS text.
	 * @return	{string}	Minified text.
	 */
	static minify(css) {
		const kept = [];
		css = css.replace(/\/\*.*?\*\/|"(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*'|\burl\([ \t\n\v\f\r]*[^"' \t\n\v\f\r][^)]*\)/gs, (m) => {
			if (m.startsWith('/*')) {
				return '\x03';
			}
			kept.push(m);
			return '\x01' + (kept.length - 1) + '\x02';
		});
		// a comment next to a space or a separator disappears, otherwise it separates two values
		css = css.replace(/^\x03+|([ \t\n\v\f\r{}();:,])\x03+|\x03+(?=[ \t\n\v\f\r{}();:,\x03]|$)/g, (m, before) => before ?? '');
		css = css.replace(/\x03+/g, '/**/');
		css = css.replace(/[ \t\n\v\f\r]+/g, ' ');
		// not ':', which starts a pseudo-class in selectors, where the space before it is a descendant combinator
		css = css.replace(/[ \t\n\v\f\r]*([{};,])[ \t\n\v\f\r]*/g, '$1');
		// ':' only inside declaration blocks (the innermost ones)
		css = css.replace(/\{([^{}]*)\}/g, (m, block) => '{' + block.replace(/[ \t\n\v\f\r]*:[ \t\n\v\f\r]*/g, ':') + '}');
		css = css.replaceAll(';}', '}');
		return css.replace(/\x01(\d+)\x02/g, (m, i) => kept[Number(i)]);
	}

	/* ********** THEME ********** */

	/**
	 * Check the keys and values of a theme.
	 * @param	{Object}	theme	Theme.
	 * @param	{Object}	rules	Rules.
	 * @throws	{InvalidArgumentError}	If the theme is not valid.
	 */
	static validateTheme(theme, rules) {
		for (const [key, value] of Object.entries(MuPalette.isObject(theme) ? theme : {})) {
			if (!MuTheme.THEME_KEYS.includes(key)) {
				throw new InvalidArgumentError(`unknown key '${key}' (expected: ` + MuTheme.THEME_KEYS.join(', ') + ').');
			}
			if (key === 'harmony') {
				MuTheme.harmony(value, rules);
			} else if (key === 'name') {
				if (typeof value !== 'string' || !/^[a-z0-9][a-z0-9_-]*\n?$/i.test(value)) {
					throw new InvalidArgumentError(`'name': ` + Php.jsonEncode(value, false) + ' is not a valid name (letters, digits, "-" and "_").');
				}
			} else if (typeof value !== 'string' || (!MuTheme.isColor(value, rules) && !(key === 'neutral' && value === 'auto'))) {
				throw new InvalidArgumentError(`'${key}': ` + Php.jsonEncode(value) + ' is not a palette family, a palette shade ("red-250") nor a hex color ("#3a5ccc")'
				                               + ((key === 'neutral') ? ', nor "auto".' : '.'));
			}
		}
		if (!MuTheme.isset(theme, 'primary')) {
			throw new InvalidArgumentError("missing key 'primary'.");
		}
	}

	/**
	 * Tell whether a value is a color a theme may give: family, shade or hex color.
	 * @param	{string}	value	Value.
	 * @param	{Object}	rules	Rules.
	 * @return	{boolean}
	 */
	static isColor(value, rules) {
		if (MuTheme.isset(rules.palette.families, value) || /^#([0-9a-f]{3}|[0-9a-f]{6})\n?$/i.test(value)) {
			return true;
		}
		const m = /^([a-z]+)-(\d+)\n?$/.exec(value);
		return (m !== null && MuTheme.isset(rules.palette.families, m[1]) && MuTheme.isset(rules.palette.shades, m[2]));
	}

	/**
	 * Name of a theme: its "name" key, else its primary if it is a family or a shade, else "custom".
	 * @param	{Object}	theme	Theme.
	 * @return	{string}
	 */
	static name(theme) {
		if (MuTheme.isset(theme, 'name')) {
			return theme.name;
		}
		const primary = theme.primary ?? '';
		return (typeof primary === 'string' && /^[a-z]+(-\d+)?\n?$/.test(primary)) ? primary : 'custom';
	}

	/**
	 * Angles of a harmony.
	 * @param	{*}	harmony	Name of a harmony of the rules, or pair of angles.
	 * @param	{Object}	rules	Rules.
	 * @return	{Array}	[name, [contrast angle, accent angle]]; an angle may be a list of candidates.
	 * @throws	{InvalidArgumentError}	If the harmony is not valid.
	 */
	static harmony(harmony, rules) {
		const angles = MuTheme.rule(rules, 'roles.harmony.angles');
		if (typeof harmony === 'string' && MuTheme.isset(angles, harmony)) {
			return [harmony, angles[harmony]];
		}
		if (Php.isList(harmony)) {
			const list = Php.values(harmony);
			if (list.length === 2 && typeof list[0] === 'number' && typeof list[1] === 'number') {
				return ['angles', [list[0], list[1]]];
			}
		}
		throw new InvalidArgumentError(`'harmony': ` + Php.jsonEncode(harmony) + ' is not a harmony (' + Object.keys(angles).join(', ') + ') nor a pair of angles.');
	}

	/**
	 * Angle of a harmony role: the angle, or among candidate angles, the one whose hue is farthest from the semantic hues.
	 * @param	{number|number[]}	angle	Angle, or list of candidate angles.
	 * @param	{number}	hue	Hue of the primary.
	 * @param	{Object}	semanticHues	Hues of the semantic roles.
	 * @return	{number}
	 */
	static harmonyAngle(angle, hue, semanticHues) {
		if (!Php.isList(angle)) {
			return Number(angle);
		}
		let best = null;
		let bestDistance = -1;
		for (const candidate of Php.values(angle)) {
			let distance = 360;
			for (const semanticHue of Object.values(semanticHues)) {
				distance = Math.min(distance, MuTheme.hueDistance(hue + candidate, semanticHue));
			}
			if (distance > bestDistance) {
				best = Number(candidate);
				bestDistance = distance;
			}
		}
		return best;
	}

	/**
	 * Family of a semantic role not given by the theme: the first candidate far enough ("semanticAngle") from the hues
	 * to avoid, or the one farthest from them.
	 * @param	{string}	role	Semantic role.
	 * @param	{number[]}	avoid	Hues to avoid (primary unless it is grey, derived harmony roles).
	 * @param	{Object}	rules	Rules.
	 * @return	{string}	Family name.
	 */
	static semanticFamily(role, avoid, rules) {
		const angle = MuTheme.rule(rules, 'roles.semanticAngle');
		let best = null;
		let bestDistance = -1;
		for (const family of MuTheme.rule(rules, `roles.defaults.${role}`)) {
			const hue = MuTheme.rule(rules, `palette.families.${family}.hue`);
			let distance = 360;
			for (const avoided of avoid) {
				distance = Math.min(distance, MuTheme.hueDistance(hue, avoided));
			}
			if (distance >= angle) {
				return family;
			}
			if (distance > bestDistance) {
				best = family;
				bestDistance = distance;
			}
		}
		return best;
	}

	/**
	 * Distance between two hues.
	 * @param	{number}	a	Hue, in degrees.
	 * @param	{number}	b	Hue, in degrees.
	 * @return	{number}	0..180.
	 */
	static hueDistance(a, b) {
		const d = Php.fmod(Math.abs(a - b), 360);
		return Math.min(d, 360 - d);
	}

	/* ********** SOURCES ********** */

	/**
	 * Color source of a palette family.
	 * @param	{string}	family	Family name.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Source: {hue, intensity, palette}.
	 */
	static familySource(family, rules) {
		const def = rules.palette.families[family];
		return { hue: def.hue, intensity: def.intensity, palette: rules.palette };
	}

	/**
	 * Color source of a color given by a theme, and its fill if it is a shade or a hex color.
	 * @param	{string}	value	Family, shade ("red-250") or hex color.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	{source, fill (or null), label}.
	 */
	static input(value, rules) {
		if (MuTheme.isset(rules.palette.families, value)) {
			return { source: MuTheme.familySource(value, rules), fill: null, label: value };
		}
		const contrast = MuTheme.rule(rules, 'roles.contrast.fill');
		if (value[0] !== '#') {
			const [family, shade] = value.split('-');
			const source = MuTheme.familySource(family, rules);
			return { source, fill: MuTheme.fillAt(source, rules.palette.shades[shade].lightness, contrast), label: value };
		}
		// hex color: its hue, with the intensity that gives its chroma at its lightness, at most 1 (the most vivid
		// families); a grey below 'hexGreyChroma'
		const hex = MuColor.rgbToHex(MuColor.hexToRgb(value));
		const [l, c, h] = MuColor.hexToOklch(hex);
		const max = MuPalette.chromaAt(rules.palette, h, 1, l);
		const intensity = (c < MuTheme.rule(rules, 'roles.hexGreyChroma') || max <= 0) ? 0 : Math.min(1, c / max);
		const source = { hue: h, intensity, palette: rules.palette };
		return { source, fill: { l, hex, inverse: MuTheme.inverse(hex, contrast) }, label: hex };
	}

	/**
	 * Color source of a hue of the color wheel: its intensity is interpolated between the two nearest families of the
	 * wheel (rule "roles.harmony.wheel").
	 * @param	{number}	hue	Hue, in degrees (any value).
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Source.
	 */
	static wheelSource(hue, rules) {
		hue = Php.fmod(Php.fmod(hue, 360) + 360, 360);
		const wheel = [];
		for (const family of MuTheme.rule(rules, 'roles.harmony.wheel')) {
			wheel.push(MuTheme.familySource(family, rules));
		}
		wheel.sort((a, b) => (a.hue < b.hue) ? -1 : ((a.hue > b.hue) ? 1 : 0));
		let below = wheel[wheel.length - 1];
		let above = wheel[0];
		for (const family of wheel) {
			if (family.hue <= hue) {
				below = family;
			} else {
				above = family;
				break;
			}
		}
		const span = Php.fmod(above.hue - below.hue + 360, 360);
		const t = (span > 0) ? Php.fmod(hue - below.hue + 360, 360) / span : 0;
		return { hue, intensity: below.intensity + t * (above.intensity - below.intensity), palette: rules.palette };
	}

	/**
	 * Color source of the neutral colors.
	 * @param	{Object}	family	Source of the color the neutral comes from.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Source: {hue, chroma, fade: [light, dark]}.
	 */
	static neutralSource(family, rules) {
		const shade = String(MuTheme.rule(rules, 'neutral.chroma.shade'));
		const l = MuTheme.rule(rules, `palette.shades.${shade}.lightness`);
		const chroma = Math.min(MuTheme.chroma(family, l) * MuTheme.rule(rules, 'neutral.chroma.factor'), MuTheme.rule(rules, 'neutral.chroma.max'));
		return {
			hue:    family.hue,
			chroma: chroma,
			fade:   [MuTheme.rule(rules, 'neutral.chroma.fadeLight'), MuTheme.rule(rules, 'neutral.chroma.fadeDark')],
		};
	}

	/**
	 * Color source and fill of the secondary role (muted primary): the primary range, with a chroma reduced so that
	 * the fill has the wanted chroma.
	 * @param	{Object}	primary	Source of the primary.
	 * @param	{Object}	primaryFill	Fill of the primary.
	 * @param	{Object}	rules	Rules.
	 * @return	{Array}	[source, fill].
	 */
	static secondarySource(primary, primaryFill, rules) {
		const primaryChroma = MuTheme.chroma(primary, primaryFill.l);
		let l = primaryFill.l;
		const source = { ...primary };
		if (primaryChroma < MuTheme.rule(rules, 'roles.secondary.greyChroma')) {
			// lightness moved away from the text (toward it if that leaves the fill range), kept within the fill range
			const min = MuTheme.rule(rules, 'roles.fill.minLightness');
			const max = MuTheme.rule(rules, 'roles.fill.maxLightness');
			let shift = MuTheme.rule(rules, 'roles.secondary.greyShift') * ((primaryFill.inverse === '#fff') ? -1 : 1);
			if (l + shift < min || l + shift > max) {
				shift = -shift;
			}
			l = Math.max(min, Math.min(max, l + shift));
		} else {
			// the whole range of the primary is muted by the same factor
			const chroma = Math.max(MuTheme.rule(rules, 'roles.secondary.min'), Math.min(MuTheme.rule(rules, 'roles.secondary.max'), primaryChroma * MuTheme.rule(rules, 'roles.secondary.ratio')));
			source.intensity *= chroma / primaryChroma;
		}
		return [source, MuTheme.fillAt(source, l, MuTheme.rule(rules, 'roles.contrast.fill'))];
	}

	/**
	 * Chroma of a source at a lightness.
	 * @param	{Object}	source	Color source.
	 * @param	{number}	l	Lightness, 0..1.
	 * @return	{number}
	 */
	static chroma(source, l) {
		let chroma;
		if (MuTheme.isset(source, 'intensity')) {
			chroma = MuPalette.chromaAt(source.palette, source.hue, source.intensity, l);
		} else {
			chroma = source.chroma;
			if (MuTheme.isset(source, 'fade')) {
				chroma *= Math.min(1, (1 - l) / source.fade[0]) * Math.min(1, l / source.fade[1]);
			}
			chroma = MuColor.maxChroma(l, chroma, source.hue);
		}
		return chroma * (MuTheme.isset(source, 'chromaScale') ? source.chromaScale : 1);
	}

	/**
	 * Hex color of a source at a lightness.
	 * @param	{Object}	source	Color source.
	 * @param	{number}	l	Lightness (clamped to 0..1).
	 * @param	{number}	shift	Hue shift, in degrees.
	 * @return	{string}
	 */
	static hex(source, l, shift = 0) {
		l = Math.max(0.0, Math.min(1.0, l));
		const key = [
			Php.key(source.hue),
			MuTheme.isset(source, 'intensity') ? Php.key(source.intensity) : '',
			MuTheme.isset(source, 'chroma') ? Php.key(source.chroma) : '',
			MuTheme.isset(source, 'fade') ? source.fade.map(Php.key).join(',') : '',
			MuTheme.isset(source, 'chromaScale') ? Php.key(source.chromaScale) : '',
			Php.key(l),
			Php.key(shift),
		].join('|');
		if (!hexCache.has(key)) {
			hexCache.set(key, MuColor.oklchToHex(l, MuTheme.chroma(source, l), Php.fmod(source.hue + shift + 360, 360)));
		}
		return hexCache.get(key);
	}

	/**
	 * First lightness of a scan whose color passes a test.
	 * @param	{Object}	source	Color source.
	 * @param	{number}	from	First lightness.
	 * @param	{number}	to	Last lightness (the scan goes up or down to it, by steps of 1/SCAN_STEPS).
	 * @param	{number}	shift	Hue shift, in degrees.
	 * @param	{Function}	test	Test: function(hex): boolean.
	 * @return	{?Object}	{l, hex}, or null if no color passes.
	 */
	static scan(source, from, to, shift, test) {
		let i = Php.int(Php.round(Math.max(0.0, Math.min(1.0, from)) * MuTheme.SCAN_STEPS));
		const last = Php.int(Php.round(Math.max(0.0, Math.min(1.0, to)) * MuTheme.SCAN_STEPS));
		const step = (last >= i) ? 1 : -1;
		for (; ; i += step) {
			const l = i / MuTheme.SCAN_STEPS;
			const hex = MuTheme.hex(source, l, shift);
			if (test(hex)) {
				return { l, hex };
			}
			if (i === last) {
				return null;
			}
		}
	}

	/**
	 * Lowest contrast between a color and a list of colors.
	 * @param	{string}	hex	Color.
	 * @param	{string[]}	others	Colors.
	 * @return	{number}
	 */
	static minContrast(hex, others) {
		let min = 21.0;
		for (const other of others) {
			min = Math.min(min, MuColor.contrast(hex, other));
		}
		return min;
	}

	/* ********** NEUTRAL ********** */

	/**
	 * Neutral colors of a mode.
	 * @param	{Object}	neutral	Neutral source.
	 * @param	{string}	mode	"light" or "dark".
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Name => CSS value.
	 */
	static neutralColors(neutral, mode, rules) {
		const colors = {};
		for (const [name, def] of Object.entries(MuTheme.rule(rules, 'neutral.colors'))) {
			const spec = MuPalette.isObject(def) ? (def[mode] ?? null) : null;
			if (typeof spec === 'number') {
				colors[name] = MuTheme.hex(neutral, spec);
			} else if (typeof spec === 'string') {
				colors[name] = spec;
			} else if (MuTheme.isset(spec, 'contrast') && MuTheme.isset(spec, 'against')) {
				const against = spec.against.map(n => {
					if (!MuTheme.isset(colors, n)) {
						throw new RuntimeError(`neutral color '${name}': '${n}' must be listed before it.`);
					}
					return colors[n];
				});
				const found = MuTheme.scan(neutral, (mode === 'light') ? 1 : 0, (mode === 'light') ? 0 : 1, 0, hex => MuTheme.minContrast(hex, against) >= spec.contrast);
				if (found === null) {
					throw new RuntimeError(`neutral color '${name}' (${mode}): contrast ${spec.contrast} cannot be reached.`);
				}
				colors[name] = found.hex;
			} else if (MuTheme.isset(spec, 'lightness') && MuTheme.isset(spec, 'alpha')) {
				colors[name] = MuTheme.rgba(MuTheme.hex(neutral, spec.lightness), spec.alpha);
			} else if (MuTheme.isset(spec, 'shadow') && MuTheme.isset(spec, 'layers')) {
				colors[name] = MuTheme.rule(rules, `neutral.shadows.${spec.layers}`).replaceAll('{rgb}', MuTheme.rgbList(MuTheme.hex(neutral, spec.shadow)));
			} else {
				throw new RuntimeError(`neutral color '${name}': invalid '${mode}' value.`);
			}
		}
		return colors;
	}

	/* ********** ROLES ********** */

	/**
	 * Fill (solid background) of a source: the most vivid color reaching the contrast with white text, or with black
	 * text if it is enough more vivid. A grey source gets a fixed lightness.
	 * @param	{Object}	source	Color source.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	{l, hex, inverse: '#fff' or '#000'}.
	 */
	static fill(source, rules) {
		const [yellowFrom, yellowTo] = MuTheme.rule(rules, 'roles.fill.yellowHues');
		const isYellow = (source.hue >= yellowFrom && source.hue <= yellowTo);
		const max = MuTheme.rule(rules, isYellow ? 'roles.fill.yellowMaxLightness' : 'roles.fill.maxLightness');
		const min = MuTheme.rule(rules, 'roles.fill.minLightness');
		const contrast = MuTheme.rule(rules, 'roles.contrast.fill');
		let white = null;
		let black = null;
		for (let i = Php.int(Php.round(min * MuTheme.SCAN_STEPS)); i <= Php.int(Php.round(max * MuTheme.SCAN_STEPS)); i++) {
			const l = i / MuTheme.SCAN_STEPS;
			const c = MuTheme.chroma(source, l);
			const hex = MuColor.oklchToHex(l, c, source.hue);
			if (MuColor.contrast(hex, '#fff') >= contrast && (white === null || c > white.c)) {
				white = { l, c };
			}
			if (MuColor.contrast(hex, '#000') >= contrast && (black === null || c > black.c)) {
				black = { l, c };
			}
		}
		const whiteChroma = white?.c ?? 0;
		const blackChroma = black?.c ?? 0;
		if (Math.max(whiteChroma, blackChroma) < MuTheme.rule(rules, 'roles.greyChroma')) {
			return MuTheme.fillAt(source, MuTheme.rule(rules, 'roles.fill.greyLightness'), contrast);
		}
		if (black !== null && (white === null || blackChroma >= whiteChroma * MuTheme.rule(rules, 'roles.fill.blackRatio'))) {
			return { l: black.l, hex: MuTheme.hex(source, black.l), inverse: '#000' };
		}
		return { l: white.l, hex: MuTheme.hex(source, white.l), inverse: '#fff' };
	}

	/**
	 * Fill of a source near a lightness (kept within the fill lightness range): if neither white nor black text reaches
	 * the contrast, the nearest darker lightness where white text does.
	 * @param	{Object}	source	Color source.
	 * @param	{number}	l	Wanted lightness.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	{l, hex, inverse: '#fff' or '#000'}.
	 */
	static fillNear(source, l, rules) {
		const contrast = MuTheme.rule(rules, 'roles.contrast.fill');
		l = Math.max(MuTheme.rule(rules, 'roles.fill.minLightness'), Math.min(MuTheme.rule(rules, 'roles.fill.maxLightness'), Php.round(l * MuTheme.SCAN_STEPS) / MuTheme.SCAN_STEPS));
		const fill = MuTheme.fillAt(source, l, contrast);
		if (MuColor.contrast(fill.hex, fill.inverse) >= contrast) {
			return fill;
		}
		const found = MuTheme.scan(source, l, 0, 0, hex => MuColor.contrast(hex, '#fff') >= contrast);
		return { l: found.l, hex: found.hex, inverse: '#fff' };
	}

	/**
	 * Fill of a source at a given lightness.
	 * @param	{Object}	source	Color source.
	 * @param	{number}	l	Lightness.
	 * @param	{number}	contrast	Contrast wanted with the text.
	 * @return	{Object}	{l, hex, inverse: '#fff' or '#000'}.
	 */
	static fillAt(source, l, contrast) {
		const hex = MuTheme.hex(source, l);
		return { l, hex, inverse: MuTheme.inverse(hex, contrast) };
	}

	/**
	 * Text color on a fill: white if it reaches the contrast, else the one with the higher contrast.
	 * @param	{string}	hex	Fill color.
	 * @param	{number}	contrast	Contrast wanted.
	 * @return	{string}	"#fff" or "#000".
	 */
	static inverse(hex, contrast) {
		const white = MuColor.contrast(hex, '#fff');
		return (white >= contrast || white >= MuColor.contrast(hex, '#000')) ? '#fff' : '#000';
	}

	/**
	 * Hue shift of light mode text (out of the olive hues).
	 * @param	{number}	hue	Hue.
	 * @param	{Object}	rules	Rules.
	 * @return	{number}	Shift, in degrees.
	 */
	static textShift(hue, rules) {
		for (const range of MuTheme.rule(rules, 'roles.text.hueShifts')) {
			if (hue >= range.from && hue < range.to) {
				return range.shift;
			}
		}
		return 0;
	}

	/**
	 * Colors of a role, for both modes.
	 * @param	{Object}	source	Color source.
	 * @param	{Object}	fill	Fill.
	 * @param	{Object}	colors	Neutral colors, by mode.
	 * @param	{Object}	internal	Colors used by the checks only (gradient ends), by mode; filled by this method.
	 * @param	{string}	role	Role name.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Mode => kind => CSS value.
	 */
	static role(source, fill, colors, internal, role, rules) {
		const out = {};
		const textContrast = MuTheme.rule(rules, 'roles.contrast.text');
		let shift = MuTheme.textShift(source.hue, rules);
		for (const mode of MuTheme.MODES) {
			const background = MuTheme.hex(source, MuTheme.rule(rules, `roles.background.${mode}`));
			const against = [colors[mode]['background-color'], colors[mode]['card-background-color'], background];
			const test = hex => MuTheme.minContrast(hex, against) >= textContrast;
			let base;
			if (mode === 'light') {
				base = MuTheme.scan(source, 1, 0, shift, test);
			} else if (test(fill.hex)) {
				base = fill;
				shift = 0;
			} else {
				shift = 0;
				base = MuTheme.scan(source, fill.l, 1, 0, test);
			}
			if (base === null) {
				throw new RuntimeError(`${role} (${mode}): no text color reaches the contrast ${textContrast}.`);
			}
			const hover = MuTheme.hex(source, base.l + ((mode === 'light') ? -1 : 1) * MuTheme.rule(rules, 'roles.text.hover'), shift);
			out[mode] = MuTheme.roleColors(source, fill, base.hex, hover, base.hex, background, MuTheme.hex(source, MuTheme.rule(rules, `roles.backgroundStrong.${mode}`)), internal, mode, role, rules);
		}
		return out;
	}

	/**
	 * Colors of a light variant (spark, pop): same text color as its role in light mode, lighter in dark mode;
	 * light fill and tint. The fill is lighter than the fill of the role, and pastel (its chroma is scaled down).
	 * @param	{Object}	source	Color source of the role it derives from.
	 * @param	{Object}	parent	Colors of the role it derives from.
	 * @param	{Object}	colors	Neutral colors, by mode.
	 * @param	{Object}	internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	{string}	role	Role name.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Mode => kind => CSS value.
	 */
	static lightVariant(source, parent, colors, internal, role, rules) {
		const l = Math.min(Math.max(MuTheme.rule(rules, 'roles.lightVariant.fill'), MuColor.hexToOklch(parent.light.fill)[0] + MuTheme.rule(rules, 'roles.lightVariant.gap')), MuTheme.rule(rules, 'roles.lightVariant.maxFill'));
		const chroma = MuTheme.chroma(source, l);
		const maxChroma = MuTheme.rule(rules, 'roles.lightVariant.maxChroma');
		const pastel = { ...source, chromaScale: (chroma > maxChroma) ? maxChroma / chroma : 1 };
		const fill = MuTheme.fillAt(pastel, l, MuTheme.rule(rules, 'roles.contrast.fill'));
		const textContrast = MuTheme.rule(rules, 'roles.contrast.text');
		const out = {};
		for (const mode of MuTheme.MODES) {
			const background = MuTheme.hex(source, MuTheme.rule(rules, `roles.lightVariant.background.${mode}`));
			let base, hover;
			if (mode === 'light') {
				base = parent.light.base;
				hover = parent.light.hover;
			} else {
				const against = [colors[mode]['background-color'], colors[mode]['card-background-color'], background];
				const from = MuColor.hexToOklch(parent.dark.base)[0] + MuTheme.rule(rules, 'roles.lightVariant.darkShift');
				const found = MuTheme.scan(source, from, 1, 0, hex => MuTheme.minContrast(hex, against) >= textContrast);
				if (found === null) {
					throw new RuntimeError(`${role} (${mode}): no text color reaches the contrast ${textContrast}.`);
				}
				base = found.hex;
				hover = MuTheme.hex(source, found.l + MuTheme.rule(rules, 'roles.text.hover'));
			}
			const strong = MuTheme.hex(source, MuTheme.rule(rules, `roles.lightVariant.background.${mode}`) + MuTheme.rule(rules, `roles.backgroundStrong.${mode}`) - MuTheme.rule(rules, `roles.background.${mode}`));
			out[mode] = MuTheme.roleColors(pastel, fill, base, hover, base, background, strong, internal, mode, role, rules);
		}
		return out;
	}

	/**
	 * Colors of the neutral tertiary role.
	 * @param	{Object}	neutral	Neutral source.
	 * @param	{Object}	colors	Neutral colors, by mode.
	 * @param	{Object}	internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Mode => kind => CSS value.
	 */
	static tertiary(neutral, colors, internal, rules) {
		const out = {};
		for (const mode of MuTheme.MODES) {
			const fill = MuTheme.hex(neutral, MuTheme.rule(rules, `roles.tertiary.fill.${mode}`));
			const fillHover = MuTheme.hex(neutral, MuTheme.rule(rules, `roles.tertiary.fillHover.${mode}`));
			const base = colors[mode].color;
			internal[mode] ??= {};
			internal[mode]['tertiary-gradient-start'] = fill;
			internal[mode]['tertiary-gradient-end'] = fillHover;
			out[mode] = {
				'base':              base,
				'hover':             colors[mode]['h1-color'],
				'focus':             MuTheme.rgba(base, MuTheme.rule(rules, 'roles.alpha.focus')),
				'underline':         MuTheme.rgba(base, MuTheme.rule(rules, 'roles.alpha.underline')),
				'border':            colors[mode]['form-element-border-color'],
				'fill':              fill,
				'fill-hover':        fillHover,
				'inverse':           base,
				'background':        fill,
				'background-strong': fillHover,
				'separator':         MuTheme.rgba(base, MuTheme.rule(rules, 'roles.alpha.separator')),
				'gradient':          MuTheme.gradient(fill, fillHover),
			};
		}
		return out;
	}

	/**
	 * Colors of a role in one mode, from its text, fill and tint.
	 * @param	{Object}	source	Color source.
	 * @param	{Object}	fill	Fill.
	 * @param	{string}	base	Text color.
	 * @param	{string}	hover	Text color on hover.
	 * @param	{string}	border	Border color.
	 * @param	{string}	background	Tint.
	 * @param	{string}	strong	Stronger tint.
	 * @param	{Object}	internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	{string}	mode	"light" or "dark".
	 * @param	{string}	role	Role name.
	 * @param	{Object}	rules	Rules.
	 * @return	{Object}	Kind => CSS value.
	 */
	static roleColors(source, fill, base, hover, border, background, strong, internal, mode, role, rules) {
		const step = MuTheme.rule(rules, 'roles.fill.hover');
		const fillHover = MuTheme.hex(source, fill.l + ((fill.inverse === '#fff') ? -step : step));
		let startHex, endHex;
		if (fill.inverse === '#fff') {
			const [start, end] = MuTheme.rule(rules, 'roles.gradient.white');
			startHex = MuTheme.hex(source, fill.l + start);
			endHex = MuTheme.hex(source, fill.l + end);
		} else {
			const [start, end] = MuTheme.rule(rules, 'roles.gradient.black');
			startHex = MuTheme.hex(source, fill.l + start);
			const found = MuTheme.scan(source, fill.l + end, fill.l, MuTheme.textShift(source.hue, rules), hex => MuColor.contrast(hex, '#000') >= MuTheme.rule(rules, 'roles.contrast.fill'));
			endHex = found?.hex ?? fill.hex;
		}
		internal[mode] ??= {};
		internal[mode][`${role}-gradient-start`] = startHex;
		internal[mode][`${role}-gradient-end`] = endHex;
		return {
			'base':              base,
			'hover':             hover,
			'focus':             MuTheme.rgba(base, MuTheme.rule(rules, 'roles.alpha.focus')),
			'underline':         MuTheme.rgba(base, MuTheme.rule(rules, 'roles.alpha.underline')),
			'border':            border,
			'fill':              fill.hex,
			'fill-hover':        fillHover,
			'inverse':           fill.inverse,
			'background':        background,
			'background-strong': strong,
			'separator':         MuTheme.rgba(base, MuTheme.rule(rules, 'roles.alpha.separator')),
			'gradient':          MuTheme.gradient(startHex, endHex),
		};
	}

	/* ********** OUTPUT ********** */

	/**
	 * Variable names and values, grouped for the output: "neutral", then each role, then "other".
	 * @param	{Object}	colors	Theme colors.
	 * @return	{Object}	Group => name (without "--mu-" nor mode) => {light, dark}.
	 */
	static variableNames(colors) {
		const groups = { neutral: {} };
		const other = {};
		for (const [name, light] of Object.entries(colors.colors.light)) {
			const value = { light, dark: colors.colors.dark[name] };
			if (MuTheme.OTHER_NAMES.has(name)) {
				other[name] = value;
			} else {
				groups.neutral[name] = value;
			}
		}
		for (const role of MuTheme.ROLES) {
			groups[role] = {};
			for (const [kind, suffix] of Object.entries(MuTheme.KINDS)) {
				groups[role][role + suffix] = { light: colors.roles[role].light[kind], dark: colors.roles[role].dark[kind] };
			}
		}
		groups.other = other;
		return groups;
	}

	/**
	 * All the colors of a mode, by variable name (without "--mu-"), for the checks.
	 * @param	{Object}	colors	Theme colors.
	 * @param	{string}	mode	"light" or "dark".
	 * @return	{Object}	Name => CSS value.
	 */
	static flatten(colors, mode) {
		const values = MuTheme.union({ ...colors.colors[mode] }, colors.internal?.[mode] ?? {});
		for (const [role, byMode] of Object.entries(colors.roles)) {
			for (const [kind, suffix] of Object.entries(MuTheme.KINDS)) {
				values[role + suffix] = byMode[mode][kind];
			}
		}
		return values;
	}

	/**
	 * Hex value of a checked color.
	 * @param	{Object}	values	Colors of a mode.
	 * @param	{string}	name	Variable name.
	 * @return	{string}
	 * @throws	{RuntimeError}	If the color is unknown or is not a hex color.
	 */
	static checkedColor(values, name) {
		if (!MuTheme.isset(values, name) || !/^#[0-9a-f]{3}(?:[0-9a-f]{3})?\n?$/i.test(values[name])) {
			throw new RuntimeError(`contrast check: '${name}' is not a known hex color.`);
		}
		return values[name];
	}

	/**
	 * CSS gradient of a colored banner.
	 * @param	{string}	start	First color.
	 * @param	{string}	end	Last color.
	 * @return	{string}
	 */
	static gradient(start, end) {
		return `linear-gradient(135deg, ${start} 0%, ${end} 100%)`;
	}

	/**
	 * CSS rgba() color.
	 * @param	{string}	hex	Hex color.
	 * @param	{number}	alpha	Opacity, 0..1.
	 * @return	{string}
	 */
	static rgba(hex, alpha) {
		return 'rgba(' + MuTheme.rgbList(hex) + ', ' + alpha.toFixed(4).replace(/0+$/, '').replace(/\.$/, '') + ')';
	}

	/**
	 * Channels of a hex color, as "r, g, b" (0..255).
	 * @param	{string}	hex	Hex color.
	 * @return	{string}
	 */
	static rgbList(hex) {
		return MuColor.hexToRgb(hex).map(v => Php.int(Php.round(v * 255))).join(', ');
	}

	/**
	 * Value of a rule.
	 * @param	{Object}	rules	Rules.
	 * @param	{string}	path	Dotted path ("roles.fill.hover").
	 * @return	{*}
	 * @throws	{RuntimeError}	If the rule is missing.
	 */
	static rule(rules, path) {
		let value = rules;
		for (const key of path.split('.')) {
			if (!MuPalette.isObject(value) || !Object.hasOwn(value, key)) {
				throw new RuntimeError(`missing rule '${path}' in mu.rules.json.`);
			}
			value = value[key];
		}
		return value;
	}

	/* ********** PHP EQUIVALENTS ********** */

	/**
	 * PHP isset($object[$key]): the key exists and its value is not null.
	 * @param	{*}	object	Object (or anything).
	 * @param	{string}	key	Key.
	 * @return	{boolean}
	 */
	static isset(object, key) {
		return MuPalette.isObject(object) && Object.hasOwn(object, key) && object[key] !== null && object[key] !== undefined;
	}

	/**
	 * PHP array union ($a += $b): the keys of b missing from a are added to a.
	 * @param	{Object}	a	Object, modified.
	 * @param	{Object}	b	Object.
	 * @return	{Object}	a.
	 */
	static union(a, b) {
		for (const [key, value] of Object.entries(b)) {
			if (!Object.hasOwn(a, key)) {
				a[key] = value;
			}
		}
		return a;
	}

	/**
	 * PHP rtrim() with the default characters.
	 * @param	{string}	text	Text.
	 * @return	{string}
	 */
	static rtrim(text) {
		return text.replace(/[ \t\n\r\0\x0B]+$/, '');
	}

	/**
	 * PHP sprintf('%+d') of a float.
	 * @param	{number}	value	Number.
	 * @return	{string}
	 */
	static signed(value) {
		const n = Php.int(value);
		return ((n >= 0) ? '+' : '-') + String(Math.abs(n));
	}
}
