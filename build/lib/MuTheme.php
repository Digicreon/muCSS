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
 * A theme is an array: role => family name. "primary", "contrast" and "accent" are required; "secondary", "tertiary",
 * the semantic roles ("success", "info", "warning", "error") and "neutral" are derived when missing.
 */
final class MuTheme {
	/** Roles, in output order. */
	public const ROLES = ['primary', 'secondary', 'tertiary', 'contrast', 'spark', 'accent', 'pop', 'success', 'info', 'warning', 'error'];
	/** Keys a theme may give. */
	private const THEME_KEYS = ['primary', 'secondary', 'tertiary', 'contrast', 'accent', 'success', 'info', 'warning', 'error', 'neutral'];
	/** Keys a theme must give (until the harmonies derive "contrast" and "accent"). */
	private const REQUIRED_KEYS = ['primary', 'contrast', 'accent'];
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
		'card-box-shadow'                  => 'box-shadow',
		'dropdown-box-shadow'              => 'box-shadow',
		'dropdown-color'                   => 'color',
	];
	/** Old names still read by the component styles, until they use the new ones. */
	private const TRANSITIONAL_ALIASES = [
		'primary-hover-background'   => 'primary-fill-hover',
		'primary-hover-border'       => 'primary-fill-hover',
		'primary-hover-underline'    => 'primary-hover',
		'secondary-hover-background' => 'secondary-fill-hover',
		'secondary-hover-border'     => 'secondary-fill-hover',
		'secondary-hover-underline'  => 'secondary-hover',
		'contrast-hover-background'  => 'contrast-fill-hover',
		'contrast-hover-border'      => 'contrast-fill-hover',
		'contrast-hover-underline'   => 'contrast-hover',
	];
	/** Colors that come from the roles (written after them). */
	private const OTHER_NAMES = [
		'text-selection-color' => true, 'mark-background-color' => true, 'mark-color' => true, 'ins-color' => true,
		'del-color' => true, 'form-element-valid-border-color' => true, 'form-element-valid-active-border-color' => true,
		'form-element-invalid-border-color' => true, 'form-element-invalid-active-border-color' => true,
		'icon-valid' => true, 'icon-invalid' => true,
	];
	/** Shadow, from Pico CSS: offsets and alphas of its layers ("%s" is the shadow color). */
	private const SHADOW = '0.0145rem 0.029rem 0.174rem rgba(%1$s, 0.01698), 0.0335rem 0.067rem 0.402rem rgba(%1$s, 0.024), '
		. '0.0625rem 0.125rem 0.75rem rgba(%1$s, 0.03), 0.1125rem 0.225rem 1.35rem rgba(%1$s, 0.036), '
		. '0.2085rem 0.417rem 2.502rem rgba(%1$s, 0.04302), 0.5rem 1rem 6rem rgba(%1$s, 0.06), 0 0 0 0.0625rem rgba(%1$s, 0.015)';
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
	 * @param	array	$theme	Theme: role => family name.
	 * @param	array	$rules	Rules, as returned by readRules().
	 * @return	array	['families' => role => description, 'roles' => role => mode => kind => value,
	 *			'colors' => mode => name => value, 'internal' => mode => name => hex (colors only used by the checks)].
	 * @throws	InvalidArgumentException	If the theme is not valid.
	 * @throws	RuntimeException	If the rules are not valid.
	 */
	public static function compute(array $theme, array $rules): array {
		self::validateTheme($theme, $rules);
		$roleRules = $rules['roles'];
		$out = ['families' => [], 'roles' => [], 'colors' => [], 'internal' => []];

		// neutral colors
		$neutralFamily = $theme['neutral'] ?? self::rule($rules, 'neutral.family');
		$neutral = self::neutralSource($neutralFamily, $rules);
		foreach (self::MODES as $mode) {
			$out['colors'][$mode] = self::neutralColors($neutral, $mode, $rules);
		}

		// role sources and fills
		$primary = self::familySource($theme['primary'], $rules);
		$primaryFill = self::fill($primary, $rules);
		$isGrey = (self::chroma($primary, $primaryFill['l']) < self::rule($rules, 'roles.greyChroma'));
		$families = [];
		foreach (self::ROLES as $role) {
			if (isset($theme[$role])) {
				$families[$role] = $theme[$role];
			} elseif (in_array($role, self::SEMANTIC_ROLES, true)) {
				$families[$role] = self::semanticFamily($role, $primary['hue'], $isGrey, $rules);
			}
		}

		foreach (self::ROLES as $role) {
			if ($role === 'tertiary' && !isset($families['tertiary'])) {
				$out['families'][$role] = 'neutral';
				$out['roles'][$role] = self::tertiary($neutral, $out['colors'], $out['internal'], $rules);
				continue;
			}
			if (isset(self::LIGHT_VARIANTS[$role])) {
				$parent = self::LIGHT_VARIANTS[$role];
				$out['families'][$role] = $families[$parent] . ' (light)';
				$out['roles'][$role] = self::lightVariant(self::familySource($families[$parent], $rules), $out['roles'][$parent], $out['colors'], $out['internal'], $role, $rules);
				continue;
			}
			if ($role === 'secondary' && !isset($families['secondary'])) {
				[$source, $fill] = self::secondarySource($primary, $primaryFill, $rules);
				$out['families'][$role] = $theme['primary'] . ' (muted)';
			} else {
				$source = ($role === 'primary') ? $primary : self::familySource($families[$role], $rules);
				$fill = ($role === 'primary') ? $primaryFill : self::fill($source, $rules);
				$out['families'][$role] = $families[$role];
			}
			$out['roles'][$role] = self::role($source, $fill, $out['colors'], $out['internal'], $role, $rules);
		}
		$out['families']['neutral'] = $neutralFamily;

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
	 * @param	array	$colors	Theme colors, as returned by compute().
	 * @param	array	$rules	Rules, as returned by readRules().
	 * @return	string[]	One message per contrast that is not reached (empty if all are).
	 * @throws	RuntimeException	If a check names an unknown color.
	 */
	public static function check(array $colors, array $rules): array {
		$errors = [];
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
							$errors[] = sprintf('%s: --mu-%s on --mu-%s = %s:1 (%s required)', $mode, $name, $on, number_format(floor($ratio * 100) / 100, 2), $check['min']);
						}
					}
				}
			}
		}
		return $errors;
	}

	/**
	 * Write the CSS of a theme.
	 * @param	array	$colors	Theme colors, as returned by compute().
	 * @return	string
	 */
	public static function css(array $colors): string {
		$names = self::variableNames($colors);
		$out = "/*\n * Theme colors, computed from build/mu.rules.json:\n";
		$list = [];
		foreach ($colors['families'] as $role => $family) {
			$list[] = "$role $family";
		}
		$out .= ' * ' . wordwrap(implode(', ', $list), 110, "\n * ") . ".\n */\n\n";

		// level 1: the values
		$out .= "/* Values: override them in a :root rule of your own style sheet. */\n:root {\n";
		$out .= "\t/* neutral ({$colors['families']['neutral']}) */\n";
		foreach ($names as $group => $groupNames) {
			if ($group !== 'neutral' && $group !== 'other') {
				$out .= "\n\t/* $group ({$colors['families'][$group]}) */\n";
			} elseif ($group === 'other') {
				$out .= "\n\t/* from the roles */\n";
			}
			foreach ($groupNames as $name => $value) {
				$out .= "\t--mu-$name-light: {$value['light']};\n\t--mu-$name-dark: {$value['dark']};\n";
			}
		}
		$out .= "}\n\n";

		// level 2: the light and dark modes
		$block = function (string $mode, string $indent) use ($names): string {
			$s = "{$indent}\tcolor-scheme: $mode;\n";
			foreach ($names as $groupNames) {
				foreach (array_keys($groupNames) as $name) {
					$s .= "{$indent}\t--mu-$name: var(--mu-$name-$mode);\n";
				}
			}
			foreach (self::ALIASES as $name => $target) {
				$s .= "{$indent}\t--mu-$name: var(--mu-$target);\n";
			}
			$s .= "{$indent}\t/* transitional: old names, until the components use the new ones */\n";
			foreach (self::TRANSITIONAL_ALIASES as $name => $target) {
				$s .= "{$indent}\t--mu-$name: var(--mu-$target);\n";
			}
			return $s;
		};
		$out .= "/* Light mode (default) */\n[data-theme=light],\n:root:not([data-theme=dark]) {\n" . $block('light', '') . "}\n\n";
		$out .= "/* Dark mode (automatic) */\n@media only screen and (prefers-color-scheme: dark) {\n\t:root:not([data-theme]) {\n" . $block('dark', "\t") . "\t}\n}\n\n";
		$out .= "/* Dark mode (forced) */\n[data-theme=dark] {\n" . $block('dark', '') . "}\n";
		return $out;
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
			if (!is_string($value) || !isset($rules['palette']['families'][$value])) {
				throw new InvalidArgumentException("'$key': " . json_encode($value) . ' is not a family of the palette.');
			}
		}
		foreach (self::REQUIRED_KEYS as $key) {
			if (!isset($theme[$key])) {
				throw new InvalidArgumentException("missing key '$key'.");
			}
		}
	}

	/**
	 * Family of a semantic role not given by the theme: the first candidate far enough from the primary hue,
	 * or the farthest one. A grey primary takes the first candidate.
	 * @param	string	$role	Semantic role.
	 * @param	float	$primaryHue	Hue of the primary.
	 * @param	bool	$isGrey	True if the primary is grey.
	 * @param	array	$rules	Rules.
	 * @return	string	Family name.
	 */
	private static function semanticFamily(string $role, float $primaryHue, bool $isGrey, array $rules): string {
		$candidates = self::rule($rules, "roles.defaults.$role");
		if ($isGrey) {
			return $candidates[0];
		}
		$angle = self::rule($rules, 'roles.semanticAngle');
		$best = null;
		$bestDistance = -1;
		foreach ($candidates as $family) {
			$hue = self::rule($rules, "palette.families.$family.hue");
			$distance = abs($hue - $primaryHue);
			$distance = min($distance, 360 - $distance);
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
	 * Color source of the neutral colors.
	 * @param	string	$family	Family the neutral comes from.
	 * @param	array	$rules	Rules.
	 * @return	array	Source: ['hue' => float, 'chroma' => float, 'fade' => [float, float]].
	 */
	private static function neutralSource(string $family, array $rules): array {
		$family = self::familySource($family, $rules);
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
			$shift = self::rule($rules, 'roles.secondary.greyShift');
			$l += ($primaryFill['inverse'] === '#fff') ? -$shift : $shift;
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
			return MuPalette::chromaAt($source['palette'], $source['hue'], $source['intensity'], $l);
		}
		$chroma = $source['chroma'];
		if (isset($source['fade'])) {
			$chroma *= min(1, (1 - $l) / $source['fade'][0]) * min(1, $l / $source['fade'][1]);
		}
		return MuColor::maxChroma($l, $chroma, $source['hue']);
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
		$key = implode('|', [$source['hue'], $source['intensity'] ?? '', $source['chroma'] ?? '', isset($source['fade']) ? implode(',', $source['fade']) : '', $l, $shift]);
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
			} elseif (isset($spec['shadow'])) {
				$colors[$name] = sprintf(self::SHADOW, self::rgbList(self::hex($neutral, $spec['shadow'])));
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
	 * light fill and tint.
	 * @param	array	$source	Color source of the role it derives from.
	 * @param	array	$parent	Colors of the role it derives from.
	 * @param	array	$colors	Neutral colors, by mode.
	 * @param	array	$internal	Colors used by the checks only, by mode; filled by this method.
	 * @param	string	$role	Role name.
	 * @param	array	$rules	Rules.
	 * @return	array	Mode => kind => CSS value.
	 */
	private static function lightVariant(array $source, array $parent, array $colors, array &$internal, string $role, array $rules): array {
		$fill = self::fillAt($source, self::rule($rules, 'roles.lightVariant.fill'), self::rule($rules, 'roles.contrast.fill'));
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
			$out[$mode] = self::roleColors($source, $fill, $base, $hover, $base, $background, $strong, $internal, $mode, $role, $rules);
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
