<?php
require_once __DIR__ . '/MuPalette.php';

/**
 * µCSS theme colors: role and surface colors of a theme, for light and dark modes, written as CSS variables.
 *
 * Colors are chosen by contrast (WCAG 2), following the rules of build/mu.rules.json. Each value is written once
 * (level 1, "--mu-primary-light", "--mu-primary-dark" on :root), then the light and dark mode blocks only point to
 * them (level 2, "--mu-primary: var(--mu-primary-light)").
 *
 * The JavaScript version of the generator must reproduce this code exactly: same operations, same order, same scans.
 *
 * A theme is an array: role => color. Only "primary" is required; the other roles are derived when missing ("contrast"
 * and "accent" by the harmony, "secondary" from the primary, "tertiary" from the neutral, the semantic roles from their
 * candidate families). A color is a palette family ("red", shade chosen by the engine), a palette shade ("red-250") or
 * a hex color ("#3a5ccc"); a shade or a hex color is kept as the fill (solid background) of the role. Other keys:
 * "neutral" (family, shade, hex color or "auto": hue of the primary), "harmony" (name or pair of angles), "name".
 */
final class MuTheme {
	/** Roles, in output order. */
	public const ROLES = ['primary', 'secondary', 'tertiary', 'contrast', 'spark', 'accent', 'pop', 'success', 'info', 'warning', 'error'];
	/** Keys a theme may give. */
	private const THEME_KEYS = ['name', 'primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error', 'neutral', 'harmony'];
	/** Keys of a theme whose value is a color. */
	private const COLOR_KEYS = ['primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error'];
	/** Roles derived by the harmony when missing. */
	private const HARMONY_ROLES = ['contrast', 'accent'];
	/** Light variants: role => role it derives from. */
	private const LIGHT_VARIANTS = ['spark' => 'contrast', 'pop' => 'accent'];
	/** Semantic roles. */
	private const SEMANTIC_ROLES = ['success', 'info', 'warning', 'error'];
	/** Variables of a role: kind => suffix of the variable name. */
	private const KINDS = [
		'base'              => '',
		'hover'             => '-hover',
		'focus'             => '-focus',
		'underline'         => '-underline',
		'border'            => '-border',
		'fill'              => '-fill',
		'fill-hover'        => '-fill-hover',
		'inverse'           => '-inverse',
		'inverse-filter'    => '-inverse-filter',
		'background'        => '-background',
		'background-strong' => '-background-strong',
		'separator'         => '-separator',
		'gradient'          => '-gradient',
	];
	/** Modes. */
	private const MODES = ['light', 'dark'];
	/** Lightness scans go by steps of 1/SCAN_STEPS. */
	private const SCAN_STEPS = 1000;
	/** Pointers written in the light and dark mode blocks: variable => variable it points to. */
	private const ALIASES = [
		'blockquote-border-color'          => 'muted-border-color',
		'blockquote-footer-color'          => 'muted-color',
		'code-color'                       => 'muted-color',
		'h6-color'                         => 'muted-color',
		'form-element-placeholder-color'   => 'muted-color',
		'code-kbd-background-color'        => 'color',
		'code-kbd-color'                   => 'background-color',
		'form-element-active-border-color' => 'primary-border',
		'form-element-focus-color'         => 'primary-border',
		'form-element-invalid-focus-color' => 'form-element-invalid-active-border-color',
		'form-element-valid-focus-color'   => 'form-element-valid-active-border-color',
		'switch-checked-background-color'  => 'primary-fill',
		'range-thumb-border-color'         => 'background-color',
		'range-thumb-color'                => 'form-element-border-color',
		'range-thumb-active-color'         => 'primary-fill',
		'progress-color'                   => 'primary-fill',
		'accordion-active-summary-color'   => 'primary-hover',
		'accordion-close-summary-color'    => 'color',
		'accordion-open-summary-color'     => 'muted-color',
		'dropdown-color'                   => 'color',
	];
	/** Colors that come from the roles (written after them). */
	private const OTHER_NAMES = [
		'text-selection-color' => true, 'mark-background-color' => true, 'mark-color' => true, 'ins-color' => true,
		'del-color' => true, 'form-element-valid-border-color' => true, 'form-element-valid-active-border-color' => true,
		'form-element-invalid-border-color' => true, 'form-element-invalid-active-border-color' => true,
		'icon-valid' => true, 'icon-invalid' => true,
	];
	/** Form validation icons ("%s" is the stroke color, URL-encoded). */
	private const ICON_VALID = 'url("data:image/svg+xml,%%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'24\' height=\'24\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%s\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%%3E%%3Cpolyline points=\'20 6 9 17 4 12\'%%3E%%3C/polyline%%3E%%3C/svg%%3E")';
	private const ICON_INVALID = 'url("data:image/svg+xml,%%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'24\' height=\'24\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%s\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%%3E%%3Ccircle cx=\'12\' cy=\'12\' r=\'10\'%%3E%%3C/circle%%3E%%3Cline x1=\'12\' y1=\'8\' x2=\'12\' y2=\'12\'%%3E%%3C/line%%3E%%3Cline x1=\'12\' y1=\'16\' x2=\'12.01\' y2=\'16\'%%3E%%3C/line%%3E%%3C/svg%%3E")';

	/**
	 * Read the color rules (palette, neutral, roles, checks).
	 * @param	string	$file	Path of the rules file.
	 * @return	array	The rules; their "palette" part is validated by MuPalette::readRules().
	 * @throws	RuntimeException	If the file cannot be read or is not valid.
	 */
	public static function readRules(string $file): array {
		$palette = MuPalette::readRules($file);
		$rules = json_decode(file_get_contents($file), true);
		foreach (['neutral', 'roles', 'checks'] as $section) {
			if (!isset($rules[$section]) || !is_array($rules[$section])) {
				throw new RuntimeException("'$file' has no valid '$section' section.");
			}
		}
		$rules['palette'] = $palette;
		return $rules;
	}

	/**
	 * Compute the colors of a theme.
	 * @param	array	$theme	Theme (see the class description).
	 * @param	array	$rules	Rules, as returned by readRules().
	 * @return	array	['families' => role => description, 'roles' => role => mode => kind => value,
	 *			'colors' => mode => name => value, 'internal' => mode => name => hex (colors only used by the checks),
	 *			'given' => roles whose fill was given (shade or hex color), 'warnings' => messages].
	 * @throws	InvalidArgumentException	If the theme is not valid.
	 * @throws	RuntimeException	If the rules are not valid.
	 */
	public static function compute(array $theme, array $rules): array {
		self::validateTheme($theme, $rules);
		$out = ['families' => [], 'roles' => [], 'colors' => [], 'internal' => [], 'given' => [], 'warnings' => []];

		// primary
		$inputs = [];
		foreach (self::COLOR_KEYS as $key) {
			if (isset($theme[$key])) {
				$inputs[$key] = self::input($theme[$key], $rules);
				if ($inputs[$key]['fill'] !== null) {
					$out['given'][] = $key;
				}
			}
		}
		$primary = $inputs['primary']['source'];
		$primaryFill = $inputs['primary']['fill'] ?? self::fill($primary, $rules);
		$isGrey = (self::chroma($primary, $primaryFill['l']) < self::rule($rules, 'roles.greyChroma'));

		// neutral colors
		$neutralValue = $theme['neutral'] ?? self::rule($rules, 'neutral.family');
		if ($neutralValue === 'auto') {
			$neutral = self::neutralSource($primary, $rules);
			$neutralLabel = 'auto (' . $inputs['primary']['label'] . ')';
		} else {
			$neutral = self::neutralSource(self::input($neutralValue, $rules)['source'], $rules);
			$neutralLabel = $neutralValue;
		}
		foreach (self::MODES as $mode) {
			$out['colors'][$mode] = self::neutralColors($neutral, $mode, $rules);
		}

		// semantic roles away from the primary, then harmony roles (the complementary harmony moves away from the
		// semantic hues), then semantic roles away from the primary and the derived harmony roles
		$avoid = $isGrey ? [] : [$primary['hue']];
		$semanticHues = [];
		foreach (self::SEMANTIC_ROLES as $role) {
			$semanticHues[$role] = isset($inputs[$role]) ? $inputs[$role]['source']['hue'] : self::rule($rules, 'palette.families.' . self::semanticFamily($role, $avoid, $rules) . '.hue');
		}
		$derived = [];
		[$harmonyName, $angles] = self::harmony($theme['harmony'] ?? self::rule($rules, 'roles.harmony.default'), $rules);
		foreach (self::HARMONY_ROLES as $i => $role) {
			if (isset($inputs[$role])) {
				continue;
			}
			$angle = self::harmonyAngle($angles[$i], $primary['hue'], $semanticHues);
			if ($angle == 0) {
				// same hue: the fill moves away from the primary fill
				$source = $primary;
				$fill = self::fillNear($source, $primaryFill['l'] + self::rule($rules, "roles.harmony.sameHueFill.$role"), $rules);
			} else {
				$source = self::wheelSource($primary['hue'] + $angle, $rules);
				$fill = null;
			}
			$inputs[$role] = ['source' => $source, 'fill' => $fill, 'label' => sprintf('%s %+d°, hue %d', $harmonyName, $angle, round($source['hue']))];
			if ($angle != 0) {
				$avoid[] = $source['hue'];
				$derived[] = $role;
			}
		}
		foreach (self::SEMANTIC_ROLES as $role) {
			if (!isset($inputs[$role])) {
				$family = self::semanticFamily($role, $avoid, $rules);
				$inputs[$role] = ['source' => self::familySource($family, $rules), 'fill' => null, 'label' => $family];
			}
		}
		// a derived harmony role still near a semantic role is only a warning
		foreach ($derived as $role) {
			foreach (self::SEMANTIC_ROLES as $semantic) {
				$distance = self::hueDistance($inputs[$role]['source']['hue'], $inputs[$semantic]['source']['hue']);
				if ($distance < self::rule($rules, 'roles.harmony.warningAngle')) {
					$out['warnings'][] = sprintf('%s (%s) is only %d° from %s (%s): give "%s" or "%s" in the theme to change it.',
					                             $role, $inputs[$role]['label'], round($distance), $semantic, $inputs[$semantic]['label'], $role, $semantic);
				}
			}
		}

		// roles
		foreach (self::ROLES as $role) {
			if ($role === 'tertiary' && !isset($inputs['tertiary'])) {
				$out['families'][$role] = 'neutral';
				$out['roles'][$role] = self::tertiary($neutral, $out['colors'], $out['internal'], $rules);
				continue;
			}
			if (isset(self::LIGHT_VARIANTS[$role])) {
				$parent = self::LIGHT_VARIANTS[$role];
				$out['families'][$role] = $inputs[$parent]['label'] . ' (light)';
				$out['roles'][$role] = self::lightVariant($inputs[$parent]['source'], $out['roles'][$parent], $out['colors'], $out['internal'], $role, $rules);
				continue;
			}
			if ($role === 'secondary' && !isset($inputs['secondary'])) {
				[$source, $fill] = self::secondarySource($primary, $primaryFill, $rules);
				$out['families'][$role] = $inputs['primary']['label'] . ' (muted)';
			} else {
				$source = $inputs[$role]['source'];
				$fill = ($role === 'primary') ? $primaryFill : ($inputs[$role]['fill'] ?? self::fill($source, $rules));
				$out['families'][$role] = $inputs[$role]['label'];
			}
			$out['roles'][$role] = self::role($source, $fill, $out['colors'], $out['internal'], $role, $rules);
		}
		$out['families']['neutral'] = $neutralLabel;

		// filter that gives the inverse color to the icons of a solid background (the icons are grey images)
		foreach ($out['roles'] as $role => $byMode) {
			foreach (self::MODES as $mode) {
				$out['roles'][$role][$mode]['inverse-filter'] = (MuColor::luminance($byMode[$mode]['inverse']) > 0.18) ? 'brightness(0) invert(1)' : 'brightness(0)';
			}
		}

		// colors that come from the roles
		foreach (self::MODES as $mode) {
			$roles = $out['roles'];
			$out['colors'][$mode] += [
				'text-selection-color'                     => self::rgba($roles['primary'][$mode]['base'], self::rule($rules, "roles.selection.$mode")),
				'mark-background-color'                    => $roles['warning'][$mode]['background'],
				'mark-color'                               => $out['colors'][$mode]['color'],
				'ins-color'                                => $roles['success'][$mode]['base'],
				'del-color'                                => $roles['error'][$mode]['base'],
				'form-element-valid-border-color'          => $roles['success'][$mode]['border'],
				'form-element-valid-active-border-color'   => $roles['success'][$mode]['base'],
				'form-element-invalid-border-color'        => $roles['error'][$mode]['border'],
				'form-element-invalid-active-border-color' => $roles['error'][$mode]['base'],
				'icon-valid'                               => sprintf(self::ICON_VALID, '%23' . substr($roles['success'][$mode]['base'], 1)),
				'icon-invalid'                             => sprintf(self::ICON_INVALID, '%23' . substr($roles['error'][$mode]['base'], 1)),
			];
		}
		return $out;
	}

	/**
	 * Check the contrasts listed in the rules.
	 * A missed contrast of the inverse text on a fill given by the theme (shade or hex color) is only a warning; the
	 * warnings of compute() are added.
	 * @param	array	$colors	Theme colors, as returned by compute().
	 * @param	array	$rules	Rules, as returned by readRules().
	 * @param	?array	$warnings	Filled with one message per warning.
	 * @return	string[]	One message per contrast that is not reached (empty if all are).
	 * @throws	RuntimeException	If a check names an unknown color.
	 */
	public static function check(array $colors, array $rules, ?array &$warnings = null): array {
		$errors = [];
		$warnings = $colors['warnings'] ?? [];
		foreach (self::MODES as $mode) {
			$values = self::flatten($colors, $mode);
			foreach (self::rule($rules, 'checks.list') as $check) {
				$roles = str_contains(json_encode($check), '{role}') ? self::ROLES : [null];
				foreach ($roles as $role) {
					$name = str_replace('{role}', (string)$role, $check['color']);
					$color = self::checkedColor($values, $name);
					foreach ($check['on'] as $on) {
						$on = str_replace('{role}', (string)$role, $on);
						$ratio = MuColor::contrast($color, self::checkedColor($values, $on));
						if ($ratio < $check['min']) {
							$message = sprintf('%s: --mu-%s on --mu-%s = %s:1 (%s required)', $mode, $name, $on, number_format(floor($ratio * 100) / 100, 2), $check['min']);
							if ($check['color'] === '{role}-inverse' && in_array($role, $colors['given'] ?? [], true)) {
								$warnings[] = "text contrast on a given fill, $message";
							} else {
								$errors[] = $message;
							}
						}
					}
				}
			}
		}
		return $errors;
	}

	/**
	 * Write the CSS of a theme, from the template build/mu.color.template.css.
	 * @param	array	$colors	Theme colors, as returned by compute().
	 * @return	string
	 */
	public static function css(array $colors): string {
		$names = self::variableNames($colors);
		$list = [];
		foreach ($colors['families'] as $role => $family) {
			$list[] = "$role $family";
		}
		// level 1: the values
		$values = ["/* neutral ({$colors['families']['neutral']}) */"];
		foreach ($names as $group => $groupNames) {
			if ($group !== 'neutral') {
				array_push($values, '', ($group === 'other') ? '/* from the roles */' : "/* $group ({$colors['families'][$group]}) */");
			}
			foreach ($groupNames as $name => $value) {
				array_push($values, "--mu-$name-light: {$value['light']};", "--mu-$name-dark: {$value['dark']};");
			}
		}
		// level 2: the light and dark modes
		$block = function (string $mode) use ($names): string {
			$lines = ["color-scheme: $mode;"];
			foreach ($names as $groupNames) {
				foreach (array_keys($groupNames) as $name) {
					$lines[] = "--mu-$name: var(--mu-$name-$mode);";
				}
			}
			foreach (self::ALIASES as $name => $target) {
				$lines[] = "--mu-$name: var(--mu-$target);";
			}
			return implode("\n", $lines);
		};
		return self::template(self::readTemplate('mu.color.template.css'), [
			'families' => wordwrap(implode(', ', $list), 110, "\n"),
			'values'   => implode("\n", $values),
			'light'    => $block('light'),
			'dark'     => $block('dark'),
		]);
	}

	/**
	 * Write the recap page of a theme (all the components), from the template build/mu.theme.template.html. It starts
	 * with the colors of the roles and of the neutral, with their hex values, and the warnings of the theme.
	 * @param	array	$colors		Theme colors, as returned by compute().
	 * @param	array	$warnings	Warnings, as returned by check().
	 * @param	string	$name		Theme name.
	 * @param	string	$stylesheet	HTML that loads the full stylesheet of the theme ("<link>" or "<style>").
	 * @param	string	$back		HTML of the link back to the examples, or an empty string.
	 * @return	string
	 */
	public static function page(array $colors, array $warnings, string $name, string $stylesheet, string $back = ''): string {
		$hex = function (string $light, string $dark): string {
			return '<small>' . (($light === $dark) ? $light : "$light / $dark") . '</small>';
		};
		$cell = function (string $style, string $text, string $light, string $dark) use ($hex): string {
			return "<td><span class=\"swatch\" style=\"$style\">$text</span>" . $hex($light, $dark) . '</td>';
		};
		$row = function (string $role, string $from, array $cells): string {
			return "<tr>\n\t<th scope=\"row\">$role</th>\n\t<td>" . htmlspecialchars($from) . "</td>\n\t" . implode("\n\t", $cells) . "\n</tr>";
		};
		$rows = [];
		foreach (self::ROLES as $role) {
			[$l, $d] = [$colors['roles'][$role]['light'], $colors['roles'][$role]['dark']];
			$rows[] = $row($role, $colors['families'][$role], [
				$cell("color: var(--mu-$role)", 'Aa', $l['base'], $d['base']),
				$cell("background: var(--mu-$role-fill); color: var(--mu-$role-inverse)", 'Aa', $l['fill'], $d['fill']),
				$cell("background: var(--mu-$role-background); color: var(--mu-$role)", 'Aa', $l['background'], $d['background']),
			]);
		}
		[$l, $d] = [$colors['colors']['light'], $colors['colors']['dark']];
		$rows[] = $row('neutral', $colors['families']['neutral'], [
			$cell('color: var(--mu-color)', 'Aa', $l['color'], $d['color']),
			$cell('background: var(--mu-surface-color); color: var(--mu-color)', 'Aa', $l['surface-color'], $d['surface-color']),
			$cell('background: var(--mu-background-color); color: var(--mu-color)', 'Aa', $l['background-color'], $d['background-color']),
		]);
		$section = [
			'<!-- Colors -->',
			'<section>',
			"\t<h2>Colors</h2>",
			"\t<p>Text, fill (solid background) and tint (light background) of each role. Hex values: light mode / dark mode.</p>",
			"\t<div class=\"overflow-auto\">",
			"\t\t<table>",
			"\t\t\t<thead>",
			"\t\t\t\t<tr><th scope=\"col\">Role</th><th scope=\"col\">From</th><th scope=\"col\">Text</th><th scope=\"col\">Fill</th><th scope=\"col\">Tint</th></tr>",
			"\t\t\t</thead>",
			"\t\t\t<tbody>",
			"\t\t\t\t" . str_replace("\n", "\n\t\t\t\t", implode("\n", $rows)),
			"\t\t\t</tbody>",
			"\t\t</table>",
			"\t</div>",
		];
		if ($warnings) {
			array_push($section, "\t<div class=\"alert alert-warning\">", "\t\t<strong class=\"alert-title\">Warnings</strong>", "\t\t<ul>");
			foreach ($warnings as $warning) {
				$section[] = "\t\t\t<li>" . htmlspecialchars($warning) . '</li>';
			}
			array_push($section, "\t\t</ul>", "\t</div>");
		}
		$section[] = '</section>';
		return self::template(self::readTemplate('mu.theme.template.html'), [
			'name'       => $name,
			'title'      => ucfirst($name),
			'stylesheet' => $stylesheet,
			'back'       => $back,
			'colors'     => implode("\n", $section),
		]);
	}

	/**
	 * Fill a template: each "{{key}}" marker is replaced by its value. When a value has several lines, the text before
	 * the marker on its line is repeated before each of them (the indentation, or " * " in a comment), except on the
	 * empty lines. A marker alone on its line with an empty value removes the line. The JavaScript version of the
	 * generator fills the same templates the same way.
	 * @param	string	$template	Template.
	 * @param	array	$values		Values: key => text.
	 * @return	string
	 * @throws	RuntimeException	If a marker has no value.
	 */
	public static function template(string $template, array $values): string {
		// a marker alone on its line, without value: the line disappears
		$template = preg_replace_callback('/^[ \t]*\{\{([a-z]+)\}\}[ \t]*\n/m', fn(array $m) => (($values[$m[1]] ?? null) === '') ? '' : $m[0], $template);
		return preg_replace_callback('/^(.*?)\{\{([a-z]+)\}\}/m', function (array $m) use ($values): string {
			if (!isset($values[$m[2]])) {
				throw new RuntimeException("no value for the template marker {{{$m[2]}}}.");
			}
			$lines = explode("\n", (string)$values[$m[2]]);
			$first = array_shift($lines);
			$out = ($first === '' && $lines) ? rtrim($m[1]) : $m[1] . $first;
			foreach ($lines as $line) {
				$out .= "\n" . (($line === '') ? rtrim($m[1]) : $m[1] . $line);
			}
			return $out;
		}, $template);
	}

	/**
	 * Minify CSS text: remove the comments and the useless spaces. Strings and url() contents are left untouched. The
	 * build uses it for every minified file; the JavaScript version gives the same text ("\s" of PCRE, without the
	 * "u" flag, is the ASCII spaces only).
	 * @param	string	$css	CSS text.
	 * @return	string	Minified text.
	 */
	public static function minify(string $css): string {
		$kept = [];
		$css  = preg_replace_callback('~/\*.*?\*/|"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|\burl\(\s*[^"\'\s][^)]*\)~s', function (array $m) use (&$kept): string {
			if (str_starts_with($m[0], '/*')) {
				return "\x03";
			}
			$kept[] = $m[0];
			return "\x01" . (count($kept) - 1) . "\x02";
		}, $css);
		// a comment next to a space or a separator disappears, otherwise it separates two values
		$css = preg_replace('/^\x03+|([\s{}();:,])\x03+|\x03+(?=[\s{}();:,\x03]|$)/', '$1', $css);
		$css = preg_replace('/\x03+/', '/**/', $css);
		$css = preg_replace('/\s+/', ' ', $css);
		// not ':', which starts a pseudo-class in selectors, where the space before it is a descendant combinator
		$css = preg_replace('/\s*([{};,])\s*/', '$1', $css);
		// ':' only inside declaration blocks (the innermost ones)
		$css = preg_replace_callback('/\{([^{}]*)\}/', fn(array $m): string => '{' . preg_replace('/\s*:\s*/', ':', $m[1]) . '}', $css);
		$css = str_replace(';}', '}', $css);
		return preg_replace_callback('/\x01(\d+)\x02/', fn(array $m): string => $kept[(int)$m[1]], $css);
	}

	/**
	 * Read a template of the build directory.
	 * @param	string	$file	File name.
	 * @return	string
	 * @throws	RuntimeException	If the file cannot be read.
	 */
	public static function readTemplate(string $file): string {
		static $cache = [];
		$path = dirname(__DIR__) . "/$file";
		if (!isset($cache[$path])) {
			if (!is_readable($path) || ($cache[$path] = file_get_contents($path)) === false) {
				throw new RuntimeException("cannot read the template $path.");
			}
		}
		return $cache[$path];
	}

	/* ********** THEME ********** */

	/**
	 * Check the keys and values of a theme.
	 * @param	array	$theme	Theme.
	 * @param	array	$rules	Rules.
	 * @throws	InvalidArgumentException	If the theme is not valid.
	 */
	private static function validateTheme(array $theme, array $rules): void {
		foreach ($theme as $key => $value) {
			if (!in_array($key, self::THEME_KEYS, true)) {
				throw new InvalidArgumentException("unknown key '$key' (expected: " . implode(', ', self::THEME_KEYS) . ').');
			}
			if ($key === 'harmony') {
				self::harmony($value, $rules);
			} elseif ($key === 'name') {
				if (!is_string($value) || !preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $value)) {
					throw new InvalidArgumentException("'name': " . json_encode($value, JSON_UNESCAPED_SLASHES) . ' is not a valid name (letters, digits, "-" and "_").');
				}
			} elseif (!is_string($value) || (!self::isColor($value, $rules) && !($key === 'neutral' && $value === 'auto'))) {
				throw new InvalidArgumentException("'$key': " . json_encode($value) . ' is not a palette family, a palette shade ("red-250") nor a hex color ("#3a5ccc")'
				                                   . (($key === 'neutral') ? ', nor "auto".' : '.'));
			}
		}
		if (!isset($theme['primary'])) {
			throw new InvalidArgumentException("missing key 'primary'.");
		}
	}

	/**
	 * Tell whether a value is a color a theme may give: family, shade or hex color.
	 * @param	string	$value	Value.
	 * @param	array	$rules	Rules.
	 * @return	bool
	 */
	private static function isColor(string $value, array $rules): bool {
		if (isset($rules['palette']['families'][$value]) || preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value)) {
			return true;
		}
		return (preg_match('/^([a-z]+)-(\d+)$/', $value, $m) && isset($rules['palette']['families'][$m[1]], $rules['palette']['shades'][$m[2]]));
	}

	/**
	 * Name of a theme: its "name" key, else its primary if it is a family or a shade, else "custom".
	 * @param	array	$theme	Theme.
	 * @return	string
	 */
	public static function name(array $theme): string {
		if (isset($theme['name'])) {
			return $theme['name'];
		}
		$primary = $theme['primary'] ?? '';
		return (is_string($primary) && preg_match('/^[a-z]+(-\d+)?$/', $primary)) ? $primary : 'custom';
	}

	/**
	 * Angles of a harmony.
	 * @param	mixed	$harmony	Name of a harmony of the rules, or pair of angles.
	 * @param	array	$rules	Rules.
	 * @return	array	[name, [contrast angle, accent angle]]; an angle may be a list of candidates.
	 * @throws	InvalidArgumentException	If the harmony is not valid.
	 */
	private static function harmony(mixed $harmony, array $rules): array {
		$angles = self::rule($rules, 'roles.harmony.angles');
		if (is_string($harmony) && isset($angles[$harmony])) {
			return [$harmony, $angles[$harmony]];
		}
		if (is_array($harmony) && array_is_list($harmony) && count($harmony) === 2
		    && (is_int($harmony[0]) || is_float($harmony[0])) && (is_int($harmony[1]) || is_float($harmony[1]))) {
			return ['angles', [(float)$harmony[0], (float)$harmony[1]]];
		}
		throw new InvalidArgumentException("'harmony': " . json_encode($harmony) . ' is not a harmony (' . implode(', ', array_keys($angles)) . ') nor a pair of angles.');
	}

	/**
	 * Angle of a harmony role: the angle, or among candidate angles, the one whose hue is farthest from the semantic hues.
	 * @param	mixed	$angle	Angle, or list of candidate angles.
	 * @param	float	$hue	Hue of the primary.
	 * @param	float[]	$semanticHues	Hues of the semantic roles.
	 * @return	float
	 */
	private static function harmonyAngle(mixed $angle, float $hue, array $semanticHues): float {
		if (!is_array($angle)) {
			return (float)$angle;
		}
		$best = null;
		$bestDistance = -1;
		foreach ($angle as $candidate) {
			$distance = 360;
			foreach ($semanticHues as $semanticHue) {
				$distance = min($distance, self::hueDistance($hue + $candidate, $semanticHue));
			}
			if ($distance > $bestDistance) {
				$best = (float)$candidate;
				$bestDistance = $distance;
			}
		}
		return $best;
	}

	/**
	 * Family of a semantic role not given by the theme: the first candidate far enough ("semanticAngle") from the hues
	 * to avoid, or the one farthest from them.
	 * @param	string	$role	Semantic role.
	 * @param	float[]	$avoid	Hues to avoid (primary unless it is grey, derived harmony roles).
	 * @param	array	$rules	Rules.
	 * @return	string	Family name.
	 */
	private static function semanticFamily(string $role, array $avoid, array $rules): string {
		$angle = self::rule($rules, 'roles.semanticAngle');
		$best = null;
		$bestDistance = -1;
		foreach (self::rule($rules, "roles.defaults.$role") as $family) {
			$hue = self::rule($rules, "palette.families.$family.hue");
			$distance = 360;
			foreach ($avoid as $avoided) {
				$distance = min($distance, self::hueDistance($hue, $avoided));
			}
			if ($distance >= $angle) {
				return $family;
			}
			if ($distance > $bestDistance) {
				$best = $family;
				$bestDistance = $distance;
			}
		}
		return $best;
	}

	/**
	 * Distance between two hues.
	 * @param	float	$a	Hue, in degrees.
	 * @param	float	$b	Hue, in degrees.
	 * @return	float	0..180.
	 */
	private static function hueDistance(float $a, float $b): float {
		$d = fmod(abs($a - $b), 360);
		return min($d, 360 - $d);
	}

	/* ********** SOURCES ********** */

	/**
	 * Color source of a palette family.
	 * @param	string	$family	Family name.
	 * @param	array	$rules	Rules.
	 * @return	array	Source: ['hue' => float, 'intensity' => float, 'palette' => array].
	 */
	private static function familySource(string $family, array $rules): array {
		$def = $rules['palette']['families'][$family];
		return ['hue' => (float)$def['hue'], 'intensity' => (float)$def['intensity'], 'palette' => $rules['palette']];
	}

	/**
	 * Color source of a color given by a theme, and its fill if it is a shade or a hex color.
	 * @param	string	$value	Family, shade ("red-250") or hex color.
	 * @param	array	$rules	Rules.
	 * @return	array	['source' => array, 'fill' => ?array, 'label' => string].
	 */
	private static function input(string $value, array $rules): array {
		if (isset($rules['palette']['families'][$value])) {
			return ['source' => self::familySource($value, $rules), 'fill' => null, 'label' => $value];
		}
		$contrast = self::rule($rules, 'roles.contrast.fill');
		if ($value[0] !== '#') {
			[$family, $shade] = explode('-', $value);
			$source = self::familySource($family, $rules);
			return ['source' => $source, 'fill' => self::fillAt($source, $rules['palette']['shades'][$shade]['lightness'], $contrast), 'label' => $value];
		}
		// hex color: its hue, with the intensity that gives its chroma at its lightness, at most 1 (the most vivid
		// families); a grey below 'hexGreyChroma'
		$hex = MuColor::rgbToHex(MuColor::hexToRgb($value));
		[$l, $c, $h] = MuColor::hexToOklch($hex);
		$max = MuPalette::chromaAt($rules['palette'], $h, 1, $l);
		$intensity = ($c < self::rule($rules, 'roles.hexGreyChroma') || $max <= 0) ? 0 : min(1, $c / $max);
		$source = ['hue' => $h, 'intensity' => $intensity, 'palette' => $rules['palette']];
		return ['source' => $source, 'fill' => ['l' => $l, 'hex' => $hex, 'inverse' => self::inverse($hex, $contrast)], 'label' => $hex];
	}

	/**
	 * Color source of a hue of the color wheel: its intensity is interpolated between the two nearest families of the
	 * wheel (rule "roles.harmony.wheel").
	 * @param	float	$hue	Hue, in degrees (any value).
	 * @param	array	$rules	Rules.
	 * @return	array	Source.
	 */
	private static function wheelSource(float $hue, array $rules): array {
		$hue = fmod(fmod($hue, 360) + 360, 360);
		$wheel = [];
		foreach (self::rule($rules, 'roles.harmony.wheel') as $family) {
			$wheel[] = self::familySource($family, $rules);
		}
		usort($wheel, fn($a, $b) => $a['hue'] <=> $b['hue']);
		$below = end($wheel);
		$above = $wheel[0];
		foreach ($wheel as $family) {
			if ($family['hue'] <= $hue) {
				$below = $family;
			} else {
				$above = $family;
				break;
			}
		}
		$span = fmod($above['hue'] - $below['hue'] + 360, 360);
		$t = ($span > 0) ? fmod($hue - $below['hue'] + 360, 360) / $span : 0;
		return ['hue' => $hue, 'intensity' => $below['intensity'] + $t * ($above['intensity'] - $below['intensity']), 'palette' => $rules['palette']];
	}

	/**
	 * Color source of the neutral colors.
	 * @param	array	$family	Source of the color the neutral comes from.
	 * @param	array	$rules	Rules.
	 * @return	array	Source: ['hue' => float, 'chroma' => float, 'fade' => [float, float]].
	 */
	private static function neutralSource(array $family, array $rules): array {
		$shade = (string)self::rule($rules, 'neutral.chroma.shade');
		$l = self::rule($rules, "palette.shades.$shade.lightness");
		$chroma = min(self::chroma($family, $l) * self::rule($rules, 'neutral.chroma.factor'), self::rule($rules, 'neutral.chroma.max'));
		return [
			'hue'    => $family['hue'],
			'chroma' => $chroma,
			'fade'   => [self::rule($rules, 'neutral.chroma.fadeLight'), self::rule($rules, 'neutral.chroma.fadeDark')],
		];
	}

	/**
	 * Color source and fill of the secondary role (muted primary): the primary range, with a chroma reduced so that
	 * the fill has the wanted chroma.
	 * @param	array	$primary	Source of the primary.
	 * @param	array	$primaryFill	Fill of the primary.
	 * @param	array	$rules	Rules.
	 * @return	array	[source, fill].
	 */
	private static function secondarySource(array $primary, array $primaryFill, array $rules): array {
		$primaryChroma = self::chroma($primary, $primaryFill['l']);
		$l = $primaryFill['l'];
		$source = $primary;
		if ($primaryChroma < self::rule($rules, 'roles.secondary.greyChroma')) {
			// lightness moved away from the text (toward it if that leaves the fill range), kept within the fill range
			$min = self::rule($rules, 'roles.fill.minLightness');
			$max = self::rule($rules, 'roles.fill.maxLightness');
			$shift = self::rule($rules, 'roles.secondary.greyShift') * (($primaryFill['inverse'] === '#fff') ? -1 : 1);
			if ($l + $shift < $min || $l + $shift > $max) {
				$shift = -$shift;
			}
			$l = max($min, min($max, $l + $shift));
		} else {
			// the whole range of the primary is muted by the same factor
			$chroma = max(self::rule($rules, 'roles.secondary.min'), min(self::rule($rules, 'roles.secondary.max'), $primaryChroma * self::rule($rules, 'roles.secondary.ratio')));
			$source['intensity'] *= $chroma / $primaryChroma;
		}
		return [$source, self::fillAt($source, $l, self::rule($rules, 'roles.contrast.fill'))];
	}

	/**
	 * Chroma of a source at a lightness.
	 * @param	array	$source	Color source.
	 * @param	float	$l	Lightness, 0..1.
	 * @return	float
	 */
	private static function chroma(array $source, float $l): float {
		if (isset($source['intensity'])) {
			$chroma = MuPalette::chromaAt($source['palette'], $source['hue'], $source['intensity'], $l);
		} else {
			$chroma = $source['chroma'];
			if (isset($source['fade'])) {
				$chroma *= min(1, (1 - $l) / $source['fade'][0]) * min(1, $l / $source['fade'][1]);
			}
			$chroma = MuColor::maxChroma($l, $chroma, $source['hue']);
		}
		return $chroma * ($source['chromaScale'] ?? 1);
	}

	/**
	 * Hex color of a source at a lightness.
	 * @param	array	$source	Color source.
	 * @param	float	$l	Lightness (clamped to 0..1).
	 * @param	float	$shift	Hue shift, in degrees.
	 * @return	string
	 */
	private static function hex(array $source, float $l, float $shift = 0): string {
		static $cache = [];
		$l = max(0.0, min(1.0, $l));
		$key = implode('|', [$source['hue'], $source['intensity'] ?? '', $source['chroma'] ?? '', isset($source['fade']) ? implode(',', $source['fade']) : '', $source['chromaScale'] ?? '', $l, $shift]);
		return $cache[$key] ??= MuColor::oklchToHex($l, self::chroma($source, $l), fmod($source['hue'] + $shift + 360, 360));
	}

	/**
	 * First lightness of a scan whose color passes a test.
	 * @param	array	$source	Color source.
	 * @param	float	$from	First lightness.
	 * @param	float	$to	Last lightness (the scan goes up or down to it, by steps of 1/SCAN_STEPS).
	 * @param	float	$shift	Hue shift, in degrees.
	 * @param	callable	$test	Test: function(string $hex): bool.
	 * @return	?array	['l' => float, 'hex' => string], or null if no color passes.
	 */
	private static function scan(array $source, float $from, float $to, float $shift, callable $test): ?array {
		$i = (int)round(max(0.0, min(1.0, $from)) * self::SCAN_STEPS);
		$last = (int)round(max(0.0, min(1.0, $to)) * self::SCAN_STEPS);
		$step = ($last >= $i) ? 1 : -1;
		for (; ; $i += $step) {
			$l = $i / self::SCAN_STEPS;
			$hex = self::hex($source, $l, $shift);
			if ($test($hex)) {
				return ['l' => $l, 'hex' => $hex];
			}
			if ($i === $last) {
				return null;
			}
		}
	}

	/**
	 * Lowest contrast between a color and a list of colors.
	 * @param	string	$hex	Color.
	 * @param	string[]	$others	Colors.
	 * @return	float
	 */
	private static function minContrast(string $hex, array $others): float {
		$min = 21.0;
		foreach ($others as $other) {
			$min = min($min, MuColor::contrast($hex, $other));
		}
		return $min;
	}

	/* ********** NEUTRAL ********** */

	/**
	 * Neutral colors of a mode.
	 * @param	array	$neutral	Neutral source.
	 * @param	string	$mode	"light" or "dark".
	 * @param	array	$rules	Rules.
	 * @return	array	Name => CSS value.
	 */
	private static function neutralColors(array $neutral, string $mode, array $rules): array {
		$colors = [];
		foreach (self::rule($rules, 'neutral.colors') as $name => $def) {
			$spec = $def[$mode] ?? null;
			if (is_float($spec) || is_int($spec)) {
				$colors[$name] = self::hex($neutral, $spec);
			} elseif (is_string($spec)) {
				$colors[$name] = $spec;
			} elseif (isset($spec['contrast'], $spec['against'])) {
				$against = array_map(fn($n) => $colors[$n] ?? throw new RuntimeException("neutral color '$name': '$n' must be listed before it."), $spec['against']);
				$found = self::scan($neutral, ($mode === 'light') ? 1 : 0, ($mode === 'light') ? 0 : 1, 0, fn($hex) => self::minContrast($hex, $against) >= $spec['contrast']);
				if ($found === null) {
					throw new RuntimeException("neutral color '$name' ($mode): contrast {$spec['contrast']} cannot be reached.");
				}
				$colors[$name] = $found['hex'];
			} elseif (isset($spec['lightness'], $spec['alpha'])) {
				$colors[$name] = self::rgba(self::hex($neutral, $spec['lightness']), $spec['alpha']);
			} elseif (isset($spec['shadow'], $spec['layers'])) {
				$colors[$name] = str_replace('{rgb}', self::rgbList(self::hex($neutral, $spec['shadow'])), self::rule($rules, "neutral.shadows.{$spec['layers']}"));
			} else {
				throw new RuntimeException("neutral color '$name': invalid '$mode' value.");
			}
		}
		return $colors;
	}

	/* ********** ROLES ********** */

	/**
	 * Fill (solid background) of a source: the most vivid color reaching the contrast with white text, or with black
	 * text if it is enough more vivid. A grey source gets a fixed lightness.
	 * @param	array	$source	Color source.
	 * @param	array	$rules	Rules.
	 * @return	array	['l' => float, 'hex' => string, 'inverse' => '#fff' or '#000'].
	 */
	private static function fill(array $source, array $rules): array {
		[$yellowFrom, $yellowTo] = self::rule($rules, 'roles.fill.yellowHues');
		$isYellow = ($source['hue'] >= $yellowFrom && $source['hue'] <= $yellowTo);
		$max = self::rule($rules, $isYellow ? 'roles.fill.yellowMaxLightness' : 'roles.fill.maxLightness');
		$min = self::rule($rules, 'roles.fill.minLightness');
		$contrast = self::rule($rules, 'roles.contrast.fill');
		$white = $black = null;
		for ($i = (int)round($min * self::SCAN_STEPS); $i <= (int)round($max * self::SCAN_STEPS); $i++) {
			$l = $i / self::SCAN_STEPS;
			$c = self::chroma($source, $l);
			$hex = MuColor::oklchToHex($l, $c, $source['hue']);
			if (MuColor::contrast($hex, '#fff') >= $contrast && ($white === null || $c > $white['c'])) {
				$white = ['l' => $l, 'c' => $c];
			}
			if (MuColor::contrast($hex, '#000') >= $contrast && ($black === null || $c > $black['c'])) {
				$black = ['l' => $l, 'c' => $c];
			}
		}
		$whiteChroma = $white['c'] ?? 0;
		$blackChroma = $black['c'] ?? 0;
		if (max($whiteChroma, $blackChroma) < self::rule($rules, 'roles.greyChroma')) {
			return self::fillAt($source, self::rule($rules, 'roles.fill.greyLightness'), $contrast);
		}
		if ($black !== null && ($white === null || $blackChroma >= $whiteChroma * self::rule($rules, 'roles.fill.blackRatio'))) {
			return ['l' => $black['l'], 'hex' => self::hex($source, $black['l']), 'inverse' => '#000'];
		}
		return ['l' => $white['l'], 'hex' => self::hex($source, $white['l']), 'inverse' => '#fff'];
	}

	/**
	 * Fill of a source near a lightness (kept within the fill lightness range): if neither white nor black text reaches
	 * the contrast, the nearest darker lightness where white text does.
	 * @param	array	$source	Color source.
	 * @param	float	$l	Wanted lightness.
	 * @param	array	$rules	Rules.
	 * @return	array	['l' => float, 'hex' => string, 'inverse' => '#fff' or '#000'].
	 */
	private static function fillNear(array $source, float $l, array $rules): array {
		$contrast = self::rule($rules, 'roles.contrast.fill');
		$l = max(self::rule($rules, 'roles.fill.minLightness'), min(self::rule($rules, 'roles.fill.maxLightness'), round($l * self::SCAN_STEPS) / self::SCAN_STEPS));
		$fill = self::fillAt($source, $l, $contrast);
		if (MuColor::contrast($fill['hex'], $fill['inverse']) >= $contrast) {
			return $fill;
		}
		$found = self::scan($source, $l, 0, 0, fn($hex) => MuColor::contrast($hex, '#fff') >= $contrast);
		return ['l' => $found['l'], 'hex' => $found['hex'], 'inverse' => '#fff'];
	}

	/**
	 * Fill of a source at a given lightness.
	 * @param	array	$source	Color source.
	 * @param	float	$l	Lightness.
	 * @param	float	$contrast	Contrast wanted with the text.
	 * @return	array	['l' => float, 'hex' => string, 'inverse' => '#fff' or '#000'].
	 */
	private static function fillAt(array $source, float $l, float $contrast): array {
		$hex = self::hex($source, $l);
		return ['l' => $l, 'hex' => $hex, 'inverse' => self::inverse($hex, $contrast)];
	}

	/**
	 * Text color on a fill: white if it reaches the contrast, else the one with the higher contrast.
	 * @param	string	$hex	Fill color.
	 * @param	float	$contrast	Contrast wanted.
	 * @return	string	"#fff" or "#000".
	 */
	private static function inverse(string $hex, float $contrast): string {
		$white = MuColor::contrast($hex, '#fff');
		return ($white >= $contrast || $white >= MuColor::contrast($hex, '#000')) ? '#fff' : '#000';
	}

	/**
	 * Hue shift of light mode text (out of the olive hues).
	 * @param	float	$hue	Hue.
	 * @param	array	$rules	Rules.
	 * @return	float	Shift, in degrees.
	 */
	private static function textShift(float $hue, array $rules): float {
		foreach (self::rule($rules, 'roles.text.hueShifts') as $range) {
			if ($hue >= $range['from'] && $hue < $range['to']) {
				return $range['shift'];
			}
		}
		return 0;
	}

	/**
	 * Colors of a role, for both modes.
	 * @param	array	$source	Color source.
	 * @param	array	$fill	Fill.
	 * @param	array	$colors	Neutral colors, by mode.
	 * @param	array	$internal	Colors used by the checks only (gradient ends), by mode; filled by this method.
	 * @param	string	$role	Role name.
	 * @param	array	$rules	Rules.
	 * @return	array	Mode => kind => CSS value.
	 */
	private static function role(array $source, array $fill, array $colors, array &$internal, string $role, array $rules): array {
		$out = [];
		$textContrast = self::rule($rules, 'roles.contrast.text');
		$shift = self::textShift($source['hue'], $rules);
		foreach (self::MODES as $mode) {
			$background = self::hex($source, self::rule($rules, "roles.background.$mode"));
			$against = [$colors[$mode]['background-color'], $colors[$mode]['card-background-color'], $background];
			$test = fn($hex) => self::minContrast($hex, $against) >= $textContrast;
			if ($mode === 'light') {
				$base = self::scan($source, 1, 0, $shift, $test);
			} elseif ($test($fill['hex'])) {
				$base = $fill;
				$shift = 0;
			} else {
				$shift = 0;
				$base = self::scan($source, $fill['l'], 1, 0, $test);
			}
			if ($base === null) {
				throw new RuntimeException("$role ($mode): no text color reaches the contrast $textContrast.");
			}
			$hover = self::hex($source, $base['l'] + (($mode === 'light') ? -1 : 1) * self::rule($rules, 'roles.text.hover'), $shift);
			$out[$mode] = self::roleColors($source, $fill, $base['hex'], $hover, $base['hex'], $background, self::hex($source, self::rule($rules, "roles.backgroundStrong.$mode")), $internal, $mode, $role, $rules);
		}
		return $out;
	}

	/**
	 * Colors of a light variant (spark, pop): same text color as its role in light mode, lighter in dark mode;
	 * light fill and tint. The fill is lighter than the fill of the role, and pastel (its chroma is scaled down).
	 * @param	array	$source	Color source of the role it derives from.
	 * @param	array	$parent	Colors of the role it derives from.
	 * @param	array	$colors	Neutral colors, by mode.
	 * @param	array	$internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	string	$role	Role name.
	 * @param	array	$rules	Rules.
	 * @return	array	Mode => kind => CSS value.
	 */
	private static function lightVariant(array $source, array $parent, array $colors, array &$internal, string $role, array $rules): array {
		$l = max(self::rule($rules, 'roles.lightVariant.fill'), MuColor::hexToOklch($parent['light']['fill'])[0] + self::rule($rules, 'roles.lightVariant.gap'));
		$l = min($l, self::rule($rules, 'roles.lightVariant.maxFill'));
		$chroma = self::chroma($source, $l);
		$maxChroma = self::rule($rules, 'roles.lightVariant.maxChroma');
		$pastel = $source + ['chromaScale' => ($chroma > $maxChroma) ? $maxChroma / $chroma : 1];
		$fill = self::fillAt($pastel, $l, self::rule($rules, 'roles.contrast.fill'));
		$textContrast = self::rule($rules, 'roles.contrast.text');
		$out = [];
		foreach (self::MODES as $mode) {
			$background = self::hex($source, self::rule($rules, "roles.lightVariant.background.$mode"));
			if ($mode === 'light') {
				$base = $parent['light']['base'];
				$hover = $parent['light']['hover'];
			} else {
				$against = [$colors[$mode]['background-color'], $colors[$mode]['card-background-color'], $background];
				$from = MuColor::hexToOklch($parent['dark']['base'])[0] + self::rule($rules, 'roles.lightVariant.darkShift');
				$found = self::scan($source, $from, 1, 0, fn($hex) => self::minContrast($hex, $against) >= $textContrast);
				if ($found === null) {
					throw new RuntimeException("$role ($mode): no text color reaches the contrast $textContrast.");
				}
				$base = $found['hex'];
				$hover = self::hex($source, $found['l'] + self::rule($rules, 'roles.text.hover'));
			}
			$strong = self::hex($source, self::rule($rules, "roles.lightVariant.background.$mode") + self::rule($rules, "roles.backgroundStrong.$mode") - self::rule($rules, "roles.background.$mode"));
			$out[$mode] = self::roleColors($pastel, $fill, $base, $hover, $base, $background, $strong, $internal, $mode, $role, $rules);
		}
		return $out;
	}

	/**
	 * Colors of the neutral tertiary role.
	 * @param	array	$neutral	Neutral source.
	 * @param	array	$colors	Neutral colors, by mode.
	 * @param	array	$internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	array	$rules	Rules.
	 * @return	array	Mode => kind => CSS value.
	 */
	private static function tertiary(array $neutral, array $colors, array &$internal, array $rules): array {
		$out = [];
		foreach (self::MODES as $mode) {
			$fill = self::hex($neutral, self::rule($rules, "roles.tertiary.fill.$mode"));
			$fillHover = self::hex($neutral, self::rule($rules, "roles.tertiary.fillHover.$mode"));
			$base = $colors[$mode]['color'];
			$internal[$mode]['tertiary-gradient-start'] = $fill;
			$internal[$mode]['tertiary-gradient-end'] = $fillHover;
			$out[$mode] = [
				'base'              => $base,
				'hover'             => $colors[$mode]['h1-color'],
				'focus'             => self::rgba($base, self::rule($rules, 'roles.alpha.focus')),
				'underline'         => self::rgba($base, self::rule($rules, 'roles.alpha.underline')),
				'border'            => $colors[$mode]['form-element-border-color'],
				'fill'              => $fill,
				'fill-hover'        => $fillHover,
				'inverse'           => $base,
				'background'        => $fill,
				'background-strong' => $fillHover,
				'separator'         => self::rgba($base, self::rule($rules, 'roles.alpha.separator')),
				'gradient'          => self::gradient($fill, $fillHover),
			];
		}
		return $out;
	}

	/**
	 * Colors of a role in one mode, from its text, fill and tint.
	 * @param	array	$source	Color source.
	 * @param	array	$fill	Fill.
	 * @param	string	$base	Text color.
	 * @param	string	$hover	Text color on hover.
	 * @param	string	$border	Border color.
	 * @param	string	$background	Tint.
	 * @param	string	$strong	Stronger tint.
	 * @param	array	$internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	string	$mode	"light" or "dark".
	 * @param	string	$role	Role name.
	 * @param	array	$rules	Rules.
	 * @return	array	Kind => CSS value.
	 */
	private static function roleColors(array $source, array $fill, string $base, string $hover, string $border, string $background, string $strong, array &$internal, string $mode, string $role, array $rules): array {
		$step = self::rule($rules, 'roles.fill.hover');
		$fillHover = self::hex($source, $fill['l'] + (($fill['inverse'] === '#fff') ? -$step : $step));
		if ($fill['inverse'] === '#fff') {
			[$start, $end] = self::rule($rules, 'roles.gradient.white');
			$startHex = self::hex($source, $fill['l'] + $start);
			$endHex = self::hex($source, $fill['l'] + $end);
		} else {
			[$start, $end] = self::rule($rules, 'roles.gradient.black');
			$startHex = self::hex($source, $fill['l'] + $start);
			$found = self::scan($source, $fill['l'] + $end, $fill['l'], self::textShift($source['hue'], $rules), fn($hex) => MuColor::contrast($hex, '#000') >= self::rule($rules, 'roles.contrast.fill'));
			$endHex = $found['hex'] ?? $fill['hex'];
		}
		$internal[$mode]["$role-gradient-start"] = $startHex;
		$internal[$mode]["$role-gradient-end"] = $endHex;
		return [
			'base'              => $base,
			'hover'             => $hover,
			'focus'             => self::rgba($base, self::rule($rules, 'roles.alpha.focus')),
			'underline'         => self::rgba($base, self::rule($rules, 'roles.alpha.underline')),
			'border'            => $border,
			'fill'              => $fill['hex'],
			'fill-hover'        => $fillHover,
			'inverse'           => $fill['inverse'],
			'background'        => $background,
			'background-strong' => $strong,
			'separator'         => self::rgba($base, self::rule($rules, 'roles.alpha.separator')),
			'gradient'          => self::gradient($startHex, $endHex),
		];
	}

	/* ********** OUTPUT ********** */

	/**
	 * Variable names and values, grouped for the output: "neutral", then each role, then "other".
	 * @param	array	$colors	Theme colors.
	 * @return	array	Group => name (without "--mu-" nor mode) => ['light' => value, 'dark' => value].
	 */
	private static function variableNames(array $colors): array {
		$groups = ['neutral' => []];
		$other = [];
		foreach ($colors['colors']['light'] as $name => $light) {
			$value = ['light' => $light, 'dark' => $colors['colors']['dark'][$name]];
			if (isset(self::OTHER_NAMES[$name])) {
				$other[$name] = $value;
			} else {
				$groups['neutral'][$name] = $value;
			}
		}
		foreach (self::ROLES as $role) {
			foreach (self::KINDS as $kind => $suffix) {
				$groups[$role][$role . $suffix] = ['light' => $colors['roles'][$role]['light'][$kind], 'dark' => $colors['roles'][$role]['dark'][$kind]];
			}
		}
		$groups['other'] = $other;
		return $groups;
	}

	/**
	 * All the colors of a mode, by variable name (without "--mu-"), for the checks.
	 * @param	array	$colors	Theme colors.
	 * @param	string	$mode	"light" or "dark".
	 * @return	array	Name => CSS value.
	 */
	private static function flatten(array $colors, string $mode): array {
		$values = $colors['colors'][$mode] + ($colors['internal'][$mode] ?? []);
		foreach ($colors['roles'] as $role => $byMode) {
			foreach (self::KINDS as $kind => $suffix) {
				$values[$role . $suffix] = $byMode[$mode][$kind];
			}
		}
		return $values;
	}

	/**
	 * Hex value of a checked color.
	 * @param	array	$values	Colors of a mode.
	 * @param	string	$name	Variable name.
	 * @return	string
	 * @throws	RuntimeException	If the color is unknown or is not a hex color.
	 */
	private static function checkedColor(array $values, string $name): string {
		if (!isset($values[$name]) || !preg_match('/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i', $values[$name])) {
			throw new RuntimeException("contrast check: '$name' is not a known hex color.");
		}
		return $values[$name];
	}

	/**
	 * CSS gradient of a colored banner.
	 * @param	string	$start	First color.
	 * @param	string	$end	Last color.
	 * @return	string
	 */
	private static function gradient(string $start, string $end): string {
		return "linear-gradient(135deg, $start 0%, $end 100%)";
	}

	/**
	 * CSS rgba() color.
	 * @param	string	$hex	Hex color.
	 * @param	float	$alpha	Opacity, 0..1.
	 * @return	string
	 */
	private static function rgba(string $hex, float $alpha): string {
		return 'rgba(' . self::rgbList($hex) . ', ' . rtrim(rtrim(sprintf('%.4f', $alpha), '0'), '.') . ')';
	}

	/**
	 * Channels of a hex color, as "r, g, b" (0..255).
	 * @param	string	$hex	Hex color.
	 * @return	string
	 */
	private static function rgbList(string $hex): string {
		return implode(', ', array_map(fn($v) => (int)round($v * 255), MuColor::hexToRgb($hex)));
	}

	/**
	 * Value of a rule.
	 * @param	array	$rules	Rules.
	 * @param	string	$path	Dotted path ("roles.fill.hover").
	 * @return	mixed
	 * @throws	RuntimeException	If the rule is missing.
	 */
	private static function rule(array $rules, string $path): mixed {
		$value = $rules;
		foreach (explode('.', $path) as $key) {
			if (!is_array($value) || !array_key_exists($key, $value)) {
				throw new RuntimeException("missing rule '$path' in mu.rules.json.");
			}
			$value = $value[$key];
		}
		return $value;
	}
}
