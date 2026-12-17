<?php
/**
 * Dolphy theme bootstrap & modular orchestrator.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Load and cache the theme configuration from config.php merged with wp_options.
 */
function dolphy_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $file_config = file_exists(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
    if (!is_array($file_config)) {
        $file_config = [];
    }

    // Merge live overrides from wp_options (keeps tools['control-panel'] governed by config.php).
    $opt = get_option('dolphy_settings');
    if (is_array($opt)) {
        foreach (['components', 'effects', 'settings'] as $section) {
            if (isset($opt[$section]) && is_array($opt[$section])) {
                $file_config[$section] = array_replace_recursive($file_config[$section] ?? [], $opt[$section]);
            }
        }
    }

    $config = apply_filters('dolphy_config', $file_config);
    return $config;
}

/**
 * Check whether a component, effect, or tool is enabled.
 */
function dolphy_is_enabled(string $group, string $name): bool
{
    $cfg = dolphy_config();
    return !empty($cfg[$group][$name]);
}

/**
 * Retrieve a setting value from config.php / wp_options.
 */
function dolphy_setting(string $section, string $key, mixed $default = null): mixed
{
    $cfg = dolphy_config();
    return $cfg['settings'][$section][$key] ?? $default;
}

/**
 * Control Panel preview request: module enabled, exact ?dolphy_preview=1, and manage_options.
 * Public visitors never match, so preview-only behaviour (fonts, localStorage bypass) stays admin-only.
 */
function dolphy_is_control_preview(): bool
{
    if (!dolphy_is_enabled('tools', 'control-panel')) {
        return false;
    }
    if (!isset($_GET['dolphy_preview']) || $_GET['dolphy_preview'] !== '1') {
        return false;
    }
    return current_user_can('manage_options');
}

/**
 * Whether a module's script.js is needed on this request (CSS is always bundled).
 */
function dolphy_module_js_needed(string $group, string $name): bool
{
    if ($group === 'components' && $name === 'index-overlay') {
        return function_exists('dolphy_index_overlay_can_use') && dolphy_index_overlay_can_use();
    }
    if ($group === 'effects' && $name === 'star-repulsion') {
        return is_home() || is_archive() || is_search();
    }
    return true;
}

/**
 * Map font stack slug to CSS font-family string.
 */
function dolphy_font_stack_css(string $slug): string
{
    $stacks = [
        'system-sans'   => '"Trebuchet MS", "Tahoma", system-ui, -apple-system, sans-serif',
        'geometric'     => '"Inter", "Segoe UI", system-ui, -apple-system, sans-serif',
        'google-sans'   => '"Google Sans", system-ui, -apple-system, sans-serif',
        'alegreya-sans' => '"Alegreya Sans", system-ui, -apple-system, sans-serif',
    ];
    return $stacks[$slug] ?? $stacks['system-sans'];
}

/**
 * Format 6 essential readability color roles + auto-derived chrome vars for a CSS selector block.
 */
function dolphy_palette_vars_css(array $p): string
{
    $hex = static function (string $key, string $fallback) use ($p): string {
        $val = (string) ($p[$key] ?? $fallback);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $val) ? $val : $fallback;
    };

    $bg      = $hex('bg', '#121417');
    $text    = $hex('text', '#c8cbd2');
    $heading = $hex('heading', '#e8eaee');
    $title   = $hex('title', '#f5f2d0');
    $muted   = $hex('muted', '#969ba3');
    $link    = $hex('link', '#ffffe0');

    return implode("\n", [
        "  --dolphy-bg-color: {$bg};",
        "  --dolphy-text: {$text};",
        "  --dolphy-heading: {$heading};",
        "  --dolphy-title: {$title};",
        "  --dolphy-muted: {$muted};",
        "  --dolphy-link: {$link};",
        "  --dolphy-link-underline: color-mix(in srgb, {$link} 38%, transparent);",
        "  --dolphy-quote-border: color-mix(in srgb, {$link} 40%, transparent);",
        "  --dolphy-border: color-mix(in srgb, {$heading} 14%, transparent);",
        "  --dolphy-panel-bg: color-mix(in srgb, {$bg} var(--dolphy-panel-opacity, 0%), transparent);",
        "  --dolphy-code-bg: color-mix(in srgb, {$heading} 6%, {$bg});",
    ]);
}

/**
 * Register a sidebar rail control callback.
 */
function dolphy_register_rail_item(string $id, int $priority, callable $callback): void
{
    global $dolphy_rail_items;
    if (!is_array($dolphy_rail_items)) {
        $dolphy_rail_items = [];
    }
    $dolphy_rail_items[$id] = [
        'priority' => $priority,
        'callback' => $callback,
    ];
}

/**
 * Return registered rail items sorted by priority.
 */
function dolphy_get_rail_items(): array
{
    global $dolphy_rail_items;
    if (empty($dolphy_rail_items) || !is_array($dolphy_rail_items)) {
        return [];
    }
    $items = $dolphy_rail_items;
    uasort($items, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);
    return $items;
}

/**
 * Register frontend JS configuration data for a module.
 */
function dolphy_register_js_config(string $section, array $data): void
{
    global $dolphy_js_config;
    if (!is_array($dolphy_js_config)) {
        $dolphy_js_config = [];
    }
    $dolphy_js_config[$section] = array_merge($dolphy_js_config[$section] ?? [], $data);
}

add_action('after_setup_theme', static function (): void {
    add_theme_support('wp-block-styles');
    add_theme_support('editor-styles');
});

/* Emit :root CSS variables & 4-mode color palettes from config */
/**
 * :root config variables CSS. Printed as the LAST inline block of the dolphy-bundle style handle
 * (see wp_enqueue_scripts), so it wins over Dolphy's tokens.css/base.css defaults.
 */
function dolphy_config_vars_css(): string
{
    $typo = dolphy_setting('typography', 'elements', []);
    if (!is_array($typo)) {
        $typo = [];
    }
    $el = static fn (string $name, string $key, mixed $default): mixed => $typo[$name][$key] ?? $default;

    $link_underline = (string) $el('link', 'underline', 'always');
    $link_dec = $link_underline === 'always' ? 'underline' : 'none';
    $link_hover_dec = $link_underline === 'none' ? 'none' : 'underline';

    $bg_dark_id  = (int) dolphy_setting('background', 'dark_image_id', 0);
    $bg_light_id = (int) dolphy_setting('background', 'light_image_id', 0);
    $bg_dark_url  = $bg_dark_id > 0 ? wp_get_attachment_image_url($bg_dark_id, 'full') : '';
    $bg_light_url = $bg_light_id > 0 ? wp_get_attachment_image_url($bg_light_id, 'full') : '';

    $vars = [
        '--dolphy-font'                => dolphy_font_stack_css((string) dolphy_setting('typography', 'font_stack', 'system-sans')),
        '--dolphy-reading-width'       => (float) dolphy_setting('core', 'reading_width', 670) . 'px',
        '--dolphy-light-size-offset'   => (float) dolphy_setting('typography', 'light_size_offset', 2) . 'px',

        '--dolphy-bg-dark-image'       => $bg_dark_url ? 'url("' . esc_url_raw($bg_dark_url) . '")' : 'none',
        '--dolphy-bg-light-image'      => $bg_light_url ? 'url("' . esc_url_raw($bg_light_url) . '")' : 'none',
        '--dolphy-bg-dark-opacity'     => (string) (float) dolphy_setting('background', 'dark_opacity', 0.55),
        '--dolphy-bg-light-opacity'    => (string) (float) dolphy_setting('background', 'light_opacity', 0.42),
        '--dolphy-bg-pos-x'            => (float) dolphy_setting('background', 'position_x', 50) . '%',
        '--dolphy-corridor-opacity'    => (string) (float) dolphy_setting('background', 'corridor_opacity', 0.85),

        '--dolphy-rail-left'           => (float) dolphy_setting('sidebar', 'rail_left', 14) . 'px',
        '--dolphy-rail-opacity'        => (string) (float) dolphy_setting('sidebar', 'rail_opacity', 0.34),
        '--dolphy-mobile-bar-height'   => (float) dolphy_setting('sidebar', 'mobile_bar_height', 48) . 'px',

        '--dolphy-mode-btn-width'      => (float) dolphy_setting('theme-switcher', 'icon_width', 26) . 'px',
        '--dolphy-star-size'           => (float) dolphy_setting('index-overlay', 'star_size', 18) . 'px',

        '--dolphy-panel-width'         => (float) dolphy_setting('index-overlay', 'panel_width', 440) . 'px',
        '--dolphy-panel-blur'          => (float) dolphy_setting('index-overlay', 'panel_blur', 10) . 'px',
        '--dolphy-panel-max-height'    => (float) dolphy_setting('index-overlay', 'panel_max_height', 76) . 'vh',
        '--dolphy-panel-opacity'       => (float) dolphy_setting('index-overlay', 'panel_opacity', 0) . '%',

        '--dolphy-divider-margin-y'    => (float) dolphy_setting('essay-divider', 'margin_y', 18) . 'rem',
        '--dolphy-divider-star-size'   => (float) dolphy_setting('essay-divider', 'star_size', 18) . 'px',
        '--dolphy-divider-opacity'     => (string) (float) dolphy_setting('essay-divider', 'opacity', 0.22),

        '--dolphy-mode-switch-time'       => (float) dolphy_setting('dawn-dusk-veil', 'switch_duration', 1.0) . 's',
        '--dolphy-mode-switch-bg-scale'   => (string) ((float) dolphy_setting('dawn-dusk-veil', 'bg_pct', 60) / 100),
        '--dolphy-mode-switch-font-scale' => (string) ((float) dolphy_setting('dawn-dusk-veil', 'font_pct', 40) / 100),

        '--dolphy-depth-scale'         => (string) (float) dolphy_setting('scroll-depth', 'inactive_scale', 0.8),
        '--dolphy-depth-opacity'       => (string) (float) dolphy_setting('scroll-depth', 'inactive_opacity', 0.44),
        '--dolphy-depth-transition'    => (int) dolphy_setting('scroll-depth', 'transition_ms', 650) . 'ms',

        '--dolphy-menu-recess-scale'   => (string) (float) dolphy_setting('menu-recession', 'recess_scale', 0.8),
        '--dolphy-menu-recess-opacity' => (string) (float) dolphy_setting('menu-recession', 'recess_opacity', 0.42),

        '--dolphy-bullet-size'         => (float) dolphy_setting('prose-ornaments', 'bullet_size_px', 7) . 'px',
        '--dolphy-quote-spindle'       => (float) dolphy_setting('prose-ornaments', 'quote_spindle_px', 2) . 'px',

        // Typography element variables
        '--dolphy-t-p-size'            => (float) $el('p', 'size', 14) . 'px',
        '--dolphy-t-p-weight'          => (string) (int) $el('p', 'weight', 400),
        '--dolphy-t-p-lh'              => (string) (float) $el('p', 'line_height', 1.65),
        '--dolphy-t-p-ls'              => (float) $el('p', 'letter_spacing', 0) . 'em',
        '--dolphy-t-p-align'           => (string) $el('p', 'align', 'left'),
        '--dolphy-t-p-mb'              => (float) $el('p', 'margin_bottom', 1.25) . 'em',
        '--dolphy-t-p-hyphens'         => (string) $el('p', 'hyphens', 'none'),

        '--dolphy-t-h1-size'           => (float) $el('h1', 'size', 28) . 'px',
        '--dolphy-t-h1-weight'         => (string) (int) $el('h1', 'weight', 600),
        '--dolphy-t-h1-lh'             => (string) (float) $el('h1', 'line_height', 1.3),
        '--dolphy-t-h1-ls'             => (float) $el('h1', 'letter_spacing', -0.02) . 'em',
        '--dolphy-t-h1-transform'      => (string) $el('h1', 'transform', 'none'),
        '--dolphy-t-h1-mb'             => (float) $el('h1', 'margin_bottom', 1.5) . 'rem',

        '--dolphy-t-h2-size'           => (float) $el('h2', 'size', 21) . 'px',
        '--dolphy-t-h2-weight'         => (string) (int) $el('h2', 'weight', 600),
        '--dolphy-t-h2-lh'             => (string) (float) $el('h2', 'line_height', 1.35),
        '--dolphy-t-h2-ls'             => (float) $el('h2', 'letter_spacing', -0.015) . 'em',
        '--dolphy-t-h2-transform'      => (string) $el('h2', 'transform', 'none'),
        '--dolphy-t-h2-mt'             => (float) $el('h2', 'margin_top', 2.2) . 'rem',
        '--dolphy-t-h2-mb'             => (float) $el('h2', 'margin_bottom', 0.8) . 'rem',

        '--dolphy-t-h3-size'           => (float) $el('h3', 'size', 17) . 'px',
        '--dolphy-t-h3-weight'         => (string) (int) $el('h3', 'weight', 600),
        '--dolphy-t-h3-lh'             => (string) (float) $el('h3', 'line_height', 1.4),
        '--dolphy-t-h3-ls'             => (float) $el('h3', 'letter_spacing', 0) . 'em',
        '--dolphy-t-h3-transform'      => (string) $el('h3', 'transform', 'none'),
        '--dolphy-t-h3-mt'             => (float) $el('h3', 'margin_top', 1.75) . 'rem',
        '--dolphy-t-h3-mb'             => (float) $el('h3', 'margin_bottom', 0.6) . 'rem',

        '--dolphy-t-h4-size'           => (float) $el('h4', 'size', 15) . 'px',
        '--dolphy-t-h4-weight'         => (string) (int) $el('h4', 'weight', 600),
        '--dolphy-t-h4-lh'             => (string) (float) $el('h4', 'line_height', 1.5),
        '--dolphy-t-h4-ls'             => (float) $el('h4', 'letter_spacing', 0) . 'em',
        '--dolphy-t-h4-transform'      => (string) $el('h4', 'transform', 'none'),
        '--dolphy-t-h4-mt'             => (float) $el('h4', 'margin_top', 1.4) . 'rem',
        '--dolphy-t-h4-mb'             => (float) $el('h4', 'margin_bottom', 0.5) . 'rem',

        '--dolphy-t-h5-size'           => (float) $el('h5', 'size', 14) . 'px',
        '--dolphy-t-h5-weight'         => (string) (int) $el('h5', 'weight', 600),
        '--dolphy-t-h5-lh'             => (string) (float) $el('h5', 'line_height', 1.5),
        '--dolphy-t-h5-ls'             => (float) $el('h5', 'letter_spacing', 0.02) . 'em',
        '--dolphy-t-h5-transform'      => (string) $el('h5', 'transform', 'uppercase'),
        '--dolphy-t-h5-mt'             => (float) $el('h5', 'margin_top', 1.2) . 'rem',
        '--dolphy-t-h5-mb'             => (float) $el('h5', 'margin_bottom', 0.4) . 'rem',

        '--dolphy-t-h6-size'           => (float) $el('h6', 'size', 13) . 'px',
        '--dolphy-t-h6-weight'         => (string) (int) $el('h6', 'weight', 600),
        '--dolphy-t-h6-lh'             => (string) (float) $el('h6', 'line_height', 1.5),
        '--dolphy-t-h6-ls'             => (float) $el('h6', 'letter_spacing', 0.04) . 'em',
        '--dolphy-t-h6-transform'      => (string) $el('h6', 'transform', 'uppercase'),
        '--dolphy-t-h6-mt'             => (float) $el('h6', 'margin_top', 1.1) . 'rem',
        '--dolphy-t-h6-mb'             => (float) $el('h6', 'margin_bottom', 0.35) . 'rem',

        '--dolphy-t-list-size'         => (float) $el('list', 'size', 14) . 'px',
        '--dolphy-t-list-lh'           => (string) (float) $el('list', 'line_height', 1.65),
        '--dolphy-t-list-align'        => (string) $el('list', 'align', 'justify'),
        '--dolphy-t-list-inset'        => (float) $el('list', 'inset', 2.25) . 'rem',
        '--dolphy-t-list-gap'          => (float) $el('list', 'item_gap', 0.35) . 'em',
        '--dolphy-t-list-mb'           => (float) $el('list', 'margin_bottom', 1.25) . 'em',
        '--dolphy-t-list-hyphens'      => (string) $el('list', 'hyphens', 'auto'),

        '--dolphy-t-quote-size'        => (float) $el('quote', 'size', 14) . 'px',
        '--dolphy-t-quote-lh'          => (string) (float) $el('quote', 'line_height', 1.65),
        '--dolphy-t-quote-style'       => (string) $el('quote', 'style', 'italic'),
        '--dolphy-t-quote-align'       => (string) $el('quote', 'align', 'justify'),
        '--dolphy-t-quote-inset'       => (float) $el('quote', 'inset', 2.25) . 'rem',
        '--dolphy-t-quote-my'          => (float) $el('quote', 'margin_y', 1.6) . 'rem',
        '--dolphy-t-quote-hyphens'     => (string) $el('quote', 'hyphens', 'auto'),

        '--dolphy-t-cite-size'         => (float) $el('cite', 'size', 12.5) . 'px',
        '--dolphy-t-cite-style'        => (string) $el('cite', 'style', 'normal'),
        '--dolphy-t-cite-transform'    => (string) $el('cite', 'transform', 'none'),
        '--dolphy-t-cite-opacity'      => (string) (float) $el('cite', 'opacity', 0.78),

        '--dolphy-t-q-style'           => (string) $el('q', 'style', 'italic'),
        '--dolphy-t-q-weight'          => (string) (int) $el('q', 'weight', 400),

        '--dolphy-t-link-decoration'       => $link_dec,
        '--dolphy-t-link-hover-decoration' => $link_hover_dec,
        '--dolphy-t-link-offset'           => (float) $el('link', 'underline_offset', 3) . 'px',

        '--dolphy-t-code-size'         => (float) $el('code', 'size', 13.5) . 'px',
        '--dolphy-t-code-py'           => (float) $el('code', 'padding_y', 0.15) . 'em',
        '--dolphy-t-code-px'           => (float) $el('code', 'padding_x', 0.35) . 'em',
        '--dolphy-t-code-radius'       => (float) $el('code', 'radius', 3) . 'px',

        '--dolphy-t-caption-size'      => (float) $el('caption', 'size', 12.5) . 'px',
        '--dolphy-t-caption-style'     => (string) $el('caption', 'style', 'italic'),
        '--dolphy-t-caption-align'     => (string) $el('caption', 'align', 'center'),

        '--dolphy-t-meta-size'         => (float) $el('meta', 'size', 13) . 'px',
        '--dolphy-t-meta-ls'           => (float) $el('meta', 'letter_spacing', 0) . 'em',
        '--dolphy-t-meta-transform'    => (string) $el('meta', 'transform', 'none'),

        '--dolphy-t-footnote-size'     => (float) $el('footnote', 'size', 12.5) . 'px',
        '--dolphy-t-footnote-lh'       => (string) (float) $el('footnote', 'line_height', 1.55),
        '--dolphy-t-footnote-align'    => (string) $el('footnote', 'align', 'left'),
        '--dolphy-t-footnote-mt'       => (float) $el('footnote', 'margin_top', 1.5) . 'rem',
        '--dolphy-t-footnote-mb'       => (float) $el('footnote', 'margin_bottom', 0.85) . 'em',
        '--dolphy-t-footnote-opacity'  => (string) (float) $el('footnote', 'opacity', 0.85),
    ];

    $css = ":root {\n";
    foreach ($vars as $prop => $val) {
        $css .= "  {$prop}: {$val};\n";
    }

    $palettes = dolphy_setting('colors', 'palettes', []);
    if (!is_array($palettes)) {
        $palettes = [];
    }

    // Always emit Dark Mode on :root so disabling theme-switcher cleanly defaults to Dark Mode.
    $base_palette = $palettes['dark'] ?? [];
    $css .= dolphy_palette_vars_css(is_array($base_palette) ? $base_palette : []) . "\n}\n";

    if (dolphy_is_enabled('components', 'theme-switcher')) {
        foreach (['darkest', 'dark', 'light', 'lightest'] as $m) {
            if (!empty($palettes[$m]) && is_array($palettes[$m])) {
                $css .= "html[data-theme=\"{$m}\"] {\n" . dolphy_palette_vars_css($palettes[$m]) . "\n}\n";
            }
        }
    }

    $css .= "html { background-color: var(--dolphy-bg-color); }\n";
    return "/* dolphy-config-vars */\n{$css}";
}

/* Load enabled module PHP files immediately so hooks & rail items register before wp_enqueue_scripts */
$dolphy_dir = get_template_directory();
foreach (['components', 'effects'] as $dolphy_group) {
    $modules = dolphy_config()[$dolphy_group] ?? [];
    foreach ($modules as $dolphy_name => $dolphy_enabled) {
        if (!$dolphy_enabled) {
            continue;
        }
        $module_php = "{$dolphy_dir}/{$dolphy_group}/{$dolphy_name}/module.php";
        if (file_exists($module_php)) {
            require_once $module_php;
        }
    }
}

/* Conditionally load removable scaffolding tools (e.g. Control Panel) */
if (dolphy_is_enabled('tools', 'control-panel')) {
    $control_php = "{$dolphy_dir}/tools/control-panel/module.php";
    if (file_exists($control_php)) {
        require_once $control_php;
    }
}

/* Add body classes for enabled modules (sidebar adds its own class only when populated) */
add_filter('body_class', static function (array $classes): array {
    foreach (['components', 'effects'] as $group) {
        $modules = dolphy_config()[$group] ?? [];
        foreach ($modules as $name => $enabled) {
            if ($enabled && $name !== 'sidebar') {
                $classes[] = 'dolphy-has-' . sanitize_html_class($name);
            }
        }
    }
    return $classes;
});

/* Inline-bundle core foundation + enabled module assets (eliminates 18 uncached HTTP round-trips) */
add_action('wp_enqueue_scripts', static function (): void {
    $dir = get_template_directory();

    $css_parts = [];
    foreach (['/core/tokens.css', '/core/base.css'] as $core_css) {
        if (file_exists($dir . $core_css)) {
            $css_parts[] = file_get_contents($dir . $core_css);
        }
    }

    // Public visitors get no preview flag at all (minimal config output).
    if (dolphy_is_enabled('components', 'theme-switcher') && dolphy_is_control_preview()) {
        dolphy_register_js_config('themeSwitcher', ['controlPreview' => true]);
    }

    global $dolphy_js_config;
    $js_config = is_array($dolphy_js_config) ? $dolphy_js_config : [];
    $js_json = wp_json_encode($js_config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $js_parts = ['window.DOLPHY_CONFIG = ' . ($js_json !== false ? $js_json : '{}') . ';'];
    if (file_exists($dir . '/core/core.js')) {
        $js_parts[] = file_get_contents($dir . '/core/core.js');
    }

    foreach (['components', 'effects'] as $group) {
        $modules = dolphy_config()[$group] ?? [];
        foreach ($modules as $name => $enabled) {
            if (!$enabled) {
                continue;
            }
            $css_rel = "/{$group}/{$name}/style.css";
            if (file_exists($dir . $css_rel)) {
                $css_parts[] = file_get_contents($dir . $css_rel);
            }
            $js_rel = "/{$group}/{$name}/script.js";
            if (file_exists($dir . $js_rel) && dolphy_module_js_needed($group, $name)) {
                $js_parts[] = file_get_contents($dir . $js_rel);
            }
        }
    }

    wp_register_style('dolphy-bundle', false, [], null);
    wp_enqueue_style('dolphy-bundle');
    wp_add_inline_style('dolphy-bundle', implode("\n", $css_parts));
    // Config vars appended last in the same handle: cascade order is guaranteed (was printed before tokens.css).
    wp_add_inline_style('dolphy-bundle', dolphy_config_vars_css());

    if (dolphy_is_enabled('components', 'typography')) {
        $font_stack = (string) dolphy_setting('typography', 'font_stack', 'system-sans');
        $is_preview = dolphy_is_control_preview();
        if ($font_stack === 'google-sans' || $is_preview) {
            wp_enqueue_style(
                'dolphy-google-sans',
                'https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400..700;1,400..700&display=swap',
                [],
                null
            );
        }
        if ($font_stack === 'alegreya-sans' || $is_preview) {
            wp_enqueue_style(
                'dolphy-alegreya-sans',
                'https://fonts.googleapis.com/css2?family=Alegreya+Sans:ital,wght@0,300;0,400;0,500;0,700;1,400&display=swap',
                [],
                null
            );
        }
    }

    wp_register_script('dolphy-bundle', false, [], null, true);
    wp_enqueue_script('dolphy-bundle');
    wp_add_inline_script('dolphy-bundle', implode("\n;\n", $js_parts));
});

/*
 * Essay divider: templates store an empty core/group marked dolphy-divider.
 * On render, fill ONLY that empty marker group with the existing decorative SVG,
 * so core/html is not needed (managed editor sanitization).
 */
add_filter('render_block_core/group', static function (string $block_content, array $block): string {
    $class = (string) ($block['attrs']['className'] ?? '');
    if (strpos($class, 'dolphy-divider') === false) {
        return $block_content;
    }
    // Only an empty group: a single self-closing-free <div ...></div> with no children.
    if (!preg_match('/^\s*<div\b[^>]*>\s*<\/div>\s*$/', $block_content)) {
        return $block_content;
    }
    $tags = new WP_HTML_Tag_Processor($block_content);
    if (!$tags->next_tag('div') || !$tags->has_class('dolphy-divider')) {
        return $block_content;
    }
    // Non-end dividers are decorative groups (index overlay JS later turns their star into a button).
    // End-star: never hide the group (it holds the home link); only the decorative SVG is aria-hidden.
    $is_end_star = $tags->has_class('dolphy-end-star');
    if (!$is_end_star) {
        $tags->set_attribute('aria-hidden', 'true');
    }
    $html = $tags->get_updated_html();
    $svg_attrs = $is_end_star ? ' aria-hidden="true" focusable="false"' : '';
    $svg  = '<svg class="dolphy-divider-star" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" fill-rule="nonzero"' . $svg_attrs . '>'
        . '<polygon points="12,2.2 17.8,20.2 2.5,9.1 21.5,9.1 6.2,20.2"/>'
        . '</svg>';
    // End-star (end of essay / page): link back to home instead of opening the index overlay.
    if ($is_end_star) {
        $svg = '<a class="dolphy-divider-star-link" href="' . esc_url(home_url('/')) . '" aria-label="back to home" title="home">'
            . $svg
            . '</a>';
    }
    $pos = strrpos($html, '</div>');
    if ($pos === false) {
        return $block_content;
    }
    return substr($html, 0, $pos) . $svg . substr($html, $pos);
}, 10, 2);
