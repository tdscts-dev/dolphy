<?php
/**
 * Dolphy Control Panel — Live Design Studio (Sidebar | Style | Preview & Save).
 *
 * Stores live overrides cleanly in WordPress's wp_options table (dolphy_settings),
 * keeping config.php as read-only defaults.
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/schema.php';

/* Maximum accepted raw JSON size for save/import (256 KiB). */
const DOLPHY_CONTROL_MAX_BYTES = 262144;

/**
 * Sanitize a single scalar field definition.
 */
function dolphy_control_sanitize_scalar(array $meta, mixed $val): mixed
{
    $type = $meta['type'] ?? 'text';
    if ($type === 'range') {
        $num = is_numeric($val) ? (float) $val : (float) $meta['default'];
        $min = (float) ($meta['min'] ?? $num);
        $max = (float) ($meta['max'] ?? $num);
        $num = max($min, min($max, $num));
        $step = (float) ($meta['step'] ?? 1);
        if ($step >= 1 && floor($step) === $step && floor($min) === $min) {
            return (int) round($num);
        }
        return round($num, 4);
    }
    if ($type === 'select') {
        $options = array_keys($meta['options'] ?? []);
        $str = is_string($val) || is_int($val) ? (string) $val : (string) $meta['default'];
        if (in_array($str, array_map('strval', $options), true)) {
            return is_int($meta['default']) ? (int) $str : $str;
        }
        return $meta['default'];
    }
    if ($type === 'toggle') {
        return !empty($val);
    }
    if ($type === 'media') {
        $id = absint($val);
        return ($id > 0 && get_post_type($id) === 'attachment' && wp_attachment_is_image($id)) ? $id : 0;
    }
    return sanitize_text_field(is_string($val) ? $val : (string) $meta['default']);
}

/**
 * Sanitize incoming configuration array strictly against schema.php.
 */
function dolphy_control_sanitize_config(array $raw, bool $control_panel_enabled = true): array
{
    $schema = dolphy_control_schema();
    $typo_schema = dolphy_control_typography_schema();
    $colors_schema = dolphy_control_colors_schema();
    $defaults = dolphy_control_defaults();

    $clean = [
        'components' => [],
        'effects'    => [],
        'tools'      => ['control-panel' => $control_panel_enabled],
        'settings'   => [
            'core'       => [],
            'typography' => [
                'font_stack'        => 'system-sans',
                'light_size_offset' => 2,
                'elements'          => [],
            ],
            'colors'     => [
                'palettes' => [],
            ],
        ],
    ];

    $raw_core = is_array($raw['settings']['core'] ?? null) ? $raw['settings']['core'] : [];
    foreach ($schema['core']['settings'] as $key => $meta) {
        $clean['settings']['core'][$key] = dolphy_control_sanitize_scalar($meta, $raw_core[$key] ?? $meta['default']);
    }

    foreach (['components', 'effects'] as $group) {
        $raw_group = is_array($raw[$group] ?? null) ? $raw[$group] : [];
        foreach ($schema[$group] as $mod => $mod_meta) {
            $clean[$group][$mod] = !empty($raw_group[$mod]);
            if (!empty($mod_meta['settings'])) {
                $raw_mod_settings = is_array($raw['settings'][$mod] ?? null) ? $raw['settings'][$mod] : [];
                $clean['settings'][$mod] = [];
                foreach ($mod_meta['settings'] as $key => $meta) {
                    $clean['settings'][$mod][$key] = dolphy_control_sanitize_scalar($meta, $raw_mod_settings[$key] ?? $meta['default']);
                }
            }
        }
    }

    // Typography
    $raw_typo = is_array($raw['settings']['typography'] ?? null) ? $raw['settings']['typography'] : [];
    $stack = (string) ($raw_typo['font_stack'] ?? 'system-sans');
    $clean['settings']['typography']['font_stack'] = array_key_exists($stack, $typo_schema['font_stacks']) ? $stack : 'system-sans';
    $clean['settings']['typography']['light_size_offset'] = dolphy_control_sanitize_scalar(
        $typo_schema['light_size_offset'],
        $raw_typo['light_size_offset'] ?? $typo_schema['light_size_offset']['default']
    );
    $raw_els = is_array($raw_typo['elements'] ?? null) ? $raw_typo['elements'] : [];
    foreach ($typo_schema['elements'] as $el => $el_meta) {
        $raw_el = is_array($raw_els[$el] ?? null) ? $raw_els[$el] : [];
        $clean['settings']['typography']['elements'][$el] = [];
        foreach ($el_meta['fields'] as $key => $meta) {
            $clean['settings']['typography']['elements'][$el][$key] = dolphy_control_sanitize_scalar($meta, $raw_el[$key] ?? $meta['default']);
        }
    }

    // Colors
    $raw_colors = is_array($raw['settings']['colors'] ?? null) ? $raw['settings']['colors'] : [];
    $raw_palettes = is_array($raw_colors['palettes'] ?? null) ? $raw_colors['palettes'] : [];
    $default_palettes = $defaults['settings']['colors']['palettes'];

    foreach (array_keys($colors_schema['modes']) as $mode) {
        $raw_p = is_array($raw_palettes[$mode] ?? null) ? $raw_palettes[$mode] : [];
        $clean['settings']['colors']['palettes'][$mode] = [];
        foreach (array_keys($colors_schema['roles']) as $role) {
            $fallback = $default_palettes[$mode][$role];
            $val = (string) ($raw_p[$role] ?? $fallback);
            $clean['settings']['colors']['palettes'][$mode][$role] = preg_match('/^#[0-9a-fA-F]{6}$/', $val) ? strtolower($val) : $fallback;
        }
    }

    return $clean;
}

/**
 * Recursively format PHP array into clean indented source code.
 */
function dolphy_control_export_array(array $arr, int $indent = 1): string
{
    $pad = str_repeat('    ', $indent);
    $lines = [];
    foreach ($arr as $k => $v) {
        $key_str = "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $k) . "'";
        if (is_array($v)) {
            $lines[] = "{$pad}{$key_str} => [";
            $lines[] = dolphy_control_export_array($v, $indent + 1);
            $lines[] = "{$pad}],";
        } elseif (is_bool($v)) {
            $lines[] = "{$pad}{$key_str} => " . ($v ? 'true' : 'false') . ",";
        } elseif (is_int($v) || is_float($v)) {
            $lines[] = "{$pad}{$key_str} => {$v},";
        } else {
            $val_str = "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $v) . "'";
            $lines[] = "{$pad}{$key_str} => {$val_str},";
        }
    }
    return implode("\n", $lines);
}

/**
 * Format an array cleanly into PHP config.php source code.
 */
function dolphy_control_generate_config_php(array $cfg): string
{
    $header = implode("\n", [
        '<?php',
        '/**',
        ' * Dolphy theme configuration — read-only defaults.',
        ' *',
        ' * Live edits made in the Dolphy Control Workbench are stored in wp_options (dolphy_settings).',
        ' */',
        '',
        "if (!defined('ABSPATH')) {",
        '    exit;',
        '}',
        '',
        'return [',
        dolphy_control_export_array($cfg, 1),
        '];',
        '',
    ]);
    return $header;
}

/**
 * Persist live overrides in WordPress's standard wp_options table (autoloaded).
 */
function dolphy_control_persist_config(array $cfg): bool
{
    $payload = [
        'components' => $cfg['components'] ?? [],
        'effects'    => $cfg['effects'] ?? [],
        'settings'   => $cfg['settings'] ?? [],
    ];
    // update_option() returns false for unchanged values too, so verify the stored value instead of trusting its return.
    update_option('dolphy_settings', $payload, true);
    if (get_option('dolphy_settings') !== $payload) {
        return false;
    }
    // Only drop the legacy option after the new payload is verified stored.
    delete_option('dolphy_dev_config');
    return true;
}

/**
 * Read config.php directly (no memoization, no filters) and return it sanitized.
 * If the file is absent or unusable, fall back to schema defaults so modules are never silently disabled.
 */
function dolphy_control_read_file_raw(): array
{
    $path = dirname(__DIR__, 2) . '/config.php';
    $cfg  = is_file($path) ? require $path : null;
    if (!is_array($cfg) || $cfg === []) {
        return dolphy_control_defaults();
    }
    return $cfg;
}

function dolphy_control_file_config(): array
{
    return dolphy_control_sanitize_config(dolphy_control_read_file_raw(), true);
}

/**
 * Current effective config (file defaults + stored overrides), sanitized to the complete shape.
 * Used as the base for Save/Export so an incomplete payload cannot switch modules off.
 */
function dolphy_control_stored_config(): array
{
    $file   = dolphy_control_read_file_raw();
    $stored = get_option('dolphy_settings');
    if (is_array($stored)) {
        foreach (['components', 'effects', 'settings'] as $section) {
            if (isset($stored[$section]) && is_array($stored[$section])) {
                $file[$section] = array_replace_recursive(is_array($file[$section] ?? null) ? $file[$section] : [], $stored[$section]);
            }
        }
    }
    return dolphy_control_sanitize_config($file, true);
}

/**
 * Overlay a partial payload onto a complete base. Only keys already present in the base are
 * applied; array-vs-scalar mismatches keep the base value.
 */
function dolphy_control_overlay(array $base, array $raw): array
{
    foreach ($raw as $key => $value) {
        if (!array_key_exists($key, $base)) {
            continue;
        }
        if (is_array($base[$key])) {
            if (is_array($value)) {
                $base[$key] = dolphy_control_overlay($base[$key], $value);
            }
        } elseif (!is_array($value)) {
            $base[$key] = $value;
        }
    }
    return $base;
}

/**
 * Read the raw `config` POST field strictly: must be a string and within the size cap (checked after unslash).
 * Returns the JSON string, or null (plus status via by-ref) so callers can send a generic error.
 */
function dolphy_control_read_config_post(int &$status): ?string
{
    $raw_post = $_POST['config'] ?? '';
    if (!is_string($raw_post)) {
        $status = 400;
        return null;
    }
    $json = wp_unslash($raw_post);
    if (strlen($json) > DOLPHY_CONTROL_MAX_BYTES) {
        $status = 413;
        return null;
    }
    $status = 200;
    return $json;
}

/**
 * Resolve one background media ID to the URLs/title the workbench needs.
 */
function dolphy_control_resolve_media(int $id): array
{
    if ($id <= 0 || get_post_type($id) !== 'attachment' || !wp_attachment_is_image($id)) {
        return ['id' => 0, 'title' => '', 'thumb' => '', 'full' => ''];
    }
    return [
        'id'    => $id,
        'title' => get_the_title($id),
        'thumb' => (string) (wp_get_attachment_image_url($id, 'medium') ?: wp_get_attachment_image_url($id, 'full') ?: ''),
        'full'  => (string) (wp_get_attachment_image_url($id, 'full') ?: ''),
    ];
}

/**
 * Fresh media map for both background images from an effective config.
 */
function dolphy_control_media_urls(array $cfg): array
{
    $bg = is_array($cfg['settings']['background'] ?? null) ? $cfg['settings']['background'] : [];
    return [
        'dark_image_id'  => dolphy_control_resolve_media((int) ($bg['dark_image_id'] ?? 0)),
        'light_image_id' => dolphy_control_resolve_media((int) ($bg['light_image_id'] ?? 0)),
    ];
}

/**
 * Standard AJAX response carrying authoritative effective config and fresh media map.
 */
function dolphy_control_response(array $clean): array
{
    return [
        'config'    => $clean,
        'storage'   => 'wp_options',
        'mediaUrls' => dolphy_control_media_urls($clean),
    ];
}

/**
 * True when a raw background media value is a non-negative integer that is 0 or a real image attachment.
 */
function dolphy_control_invalid_media_ids(array $raw): bool
{
    $bg = is_array($raw['settings']['background'] ?? null) ? $raw['settings']['background'] : [];
    foreach (['dark_image_id', 'light_image_id'] as $key) {
        if (!array_key_exists($key, $bg)) {
            continue;
        }
        $int = filter_var($bg[$key], FILTER_VALIDATE_INT);
        if ($int === false || $int < 0) {
            return true;
        }
        if ($int > 0 && (get_post_type($int) !== 'attachment' || !wp_attachment_is_image($int))) {
            return true;
        }
    }
    return false;
}

/**
 * Strict completeness check for imports: every known flag, settings section and typed field must be present.
 * Extra keys are tolerated (ignored on persist) for backwards compatibility with older exports.
 */
function dolphy_control_fields_complete(array $fields, array $values): bool
{
    foreach ($fields as $key => $meta) {
        if (!array_key_exists($key, $values)) {
            return false;
        }
        $v    = $values[$key];
        $type = $meta['type'] ?? 'text';
        if ($type === 'range' && !(is_int($v) || is_float($v))) {
            return false;
        }
        if ($type === 'toggle' && !is_bool($v)) {
            return false;
        }
        if ($type === 'media' && !is_int($v)) {
            return false;
        }
        if ($type === 'text' && !is_string($v)) {
            return false;
        }
        if ($type === 'select') {
            if (!(is_string($v) || is_int($v)) || !in_array((string) $v, array_map('strval', array_keys($meta['options'] ?? [])), true)) {
                return false;
            }
        }
    }
    return true;
}

function dolphy_control_is_complete_import(array $raw): bool
{
    $schema = dolphy_control_schema();
    $typo   = dolphy_control_typography_schema();
    $colors = dolphy_control_colors_schema();

    foreach (['components', 'effects'] as $group) {
        if (!is_array($raw[$group] ?? null)) {
            return false;
        }
        foreach (array_keys($schema[$group]) as $mod) {
            if (!array_key_exists($mod, $raw[$group]) || !is_bool($raw[$group][$mod])) {
                return false;
            }
        }
    }

    $s = $raw['settings'] ?? null;
    if (!is_array($s)) {
        return false;
    }
    if (!is_array($s['core'] ?? null) || !dolphy_control_fields_complete($schema['core']['settings'], $s['core'])) {
        return false;
    }
    foreach (array_merge($schema['components'], $schema['effects']) as $mod => $mod_meta) {
        if (empty($mod_meta['settings'])) {
            continue;
        }
        if (!is_array($s[$mod] ?? null) || !dolphy_control_fields_complete($mod_meta['settings'], $s[$mod])) {
            return false;
        }
    }

    $t = $s['typography'] ?? null;
    if (!is_array($t) || !is_string($t['font_stack'] ?? null) || !array_key_exists($t['font_stack'], $typo['font_stacks'])) {
        return false;
    }
    if (!is_int($t['light_size_offset'] ?? null) && !is_float($t['light_size_offset'] ?? null)) {
        return false;
    }
    if (!is_array($t['elements'] ?? null)) {
        return false;
    }
    foreach ($typo['elements'] as $el => $el_meta) {
        if (!is_array($t['elements'][$el] ?? null) || !dolphy_control_fields_complete($el_meta['fields'], $t['elements'][$el])) {
            return false;
        }
    }

    $palettes = is_array($s['colors'] ?? null) ? ($s['colors']['palettes'] ?? null) : null;
    if (!is_array($palettes)) {
        return false;
    }
    foreach (array_keys($colors['modes']) as $mode) {
        foreach (array_keys($colors['roles']) as $role) {
            $v = $palettes[$mode][$role] ?? null;
            if (!is_string($v) || !preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                return false;
            }
        }
    }
    return true;
}

/* Frontend query routes: never cacheable, never indexed. */
function dolphy_control_send_private_headers(): void
{
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true);
    header('X-Robots-Tag: noindex, nofollow', true);
}

/* Appearance -> Live Design Studio admin page */
add_action('admin_menu', static function (): void {
    add_theme_page(
        'Live Design Studio',
        'Live Design Studio',
        'manage_options',
        'dolphy-control',
        static function (): void {
            $workbench_url = add_query_arg('dolphy_control', '1', home_url('/'));
            $theme_ver     = wp_get_theme(get_template())->get('Version') ?: '1.3.2';
            $has_overrides = is_array(get_option('dolphy_settings'));
            ?>
            <style>
              .lds-wrap {
                max-width: 1020px;
              }
              .lds-header-row {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-wrap: wrap;
                margin-bottom: 12px;
              }
              .lds-header-row h1 {
                margin: 0;
                padding: 0;
              }
              .lds-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 2px 9px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 500;
                background: #f0f0f1;
                border: 1px solid #c3c4c7;
                color: #50575e;
              }
              .lds-badge-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #00a32a;
              }
              .lds-panel {
                background: #fff;
                border: 1px solid #c3c4c7;
                box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
                margin-top: 8px;
              }
              .lds-hero {
                padding: 24px 28px;
                border-bottom: 1px solid #dcdcde;
              }
              .lds-lead {
                max-width: 720px;
                margin: 0 0 18px;
                font-size: 14px;
                line-height: 1.6;
                color: #1d2327;
              }
              .lds-cta-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 14px;
              }
              .lds-cta-hint {
                font-size: 13px;
                color: #646970;
              }
              .lds-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 1px;
                background: #dcdcde;
              }
              .lds-col {
                background: #fff;
                padding: 22px 24px;
              }
              .lds-col-num {
                font-size: 11px;
                font-weight: 600;
                letter-spacing: 0.05em;
                text-transform: uppercase;
                color: #2271b1;
                margin-bottom: 4px;
              }
              .lds-col h2 {
                margin: 0 0 8px;
                font-size: 15px;
                font-weight: 600;
                color: #1d2327;
              }
              .lds-col p {
                margin: 0 0 10px;
                font-size: 13px;
                line-height: 1.55;
                color: #50575e;
              }
              .lds-list {
                margin: 0;
                padding-left: 16px;
                font-size: 13px;
                line-height: 1.6;
                color: #3c434a;
              }
              .lds-list li {
                margin-bottom: 4px;
              }
              .lds-footer {
                padding: 18px 28px 22px;
                border-top: 1px solid #dcdcde;
                background: #f6f7f7;
                display: flex;
                flex-direction: column;
                gap: 12px;
              }
              .lds-meta-row {
                display: flex;
                flex-wrap: wrap;
                gap: 20px;
                font-size: 12.5px;
                color: #50575e;
              }
              .lds-meta-row strong {
                color: #1d2327;
              }
              .lds-note {
                margin: 0;
                padding: 10px 14px;
                border-left: 4px solid #72aee6;
                background: #f0f6fc;
                font-size: 13px;
                line-height: 1.55;
                color: #1d2327;
              }
              @media (max-width: 860px) {
                .lds-grid {
                  grid-template-columns: 1fr;
                }
                .lds-hero,
                .lds-footer {
                  padding: 18px 20px;
                }
              }
            </style>
            <div class="wrap lds-wrap">
              <div class="lds-header-row">
                <h1 class="wp-heading-inline">Live Design Studio</h1>
                <span class="lds-badge">Dolphy v<?php echo esc_html($theme_ver); ?></span>
                <span class="lds-badge">
                  <span class="lds-badge-dot" aria-hidden="true"></span>
                  <?php echo $has_overrides ? 'Live Overrides Active' : 'Factory Defaults'; ?>
                </span>
              </div>
              <hr class="wp-header-end">

              <div class="lds-panel">
                <section class="lds-hero">
                  <p class="lds-lead">
                    A side-by-side visual workbench for shaping Dolphy’s reading experience. Adjust the sidebar and its
                    animations, typography, reading colors, Home Page effects, and background images, then preview your
                    actual site at Desktop, Tablet, and Mobile widths without touching code.
                  </p>
                  <div class="lds-cta-row">
                    <a class="button button-primary button-hero" href="<?php echo esc_url($workbench_url); ?>">Open Live Design Studio</a>
                    <span class="lds-cta-hint">Opens the split-pane studio with a live preview</span>
                  </div>
                </section>

                <section class="lds-grid" aria-label="Studio Capabilities">
                  <div class="lds-col">
                    <div class="lds-col-num">01 · Sidebar</div>
                    <h2>Rail &amp; Buttons</h2>
                    <p>The floating rail on desktop and tablet, and the top bar on mobile, with a control set for each button.</p>
                    <ul class="lds-list">
                      <li><strong>Properties:</strong> rail offset, idle button opacity, and mobile bar height, plus Menu Recession, which scales the page back when the index opens</li>
                      <li><strong>Mode Button:</strong> size, default mode, and tooltips, plus Mode Transition, the sweep when switching modes</li>
                      <li><strong>Index Button:</strong> star size, panel width, blur, height, and opacity</li>
                      <li><strong>About Button:</strong> icon behavior on the About page</li>
                    </ul>
                  </div>

                  <div class="lds-col">
                    <div class="lds-col-num">02 · Style</div>
                    <h2>Type, Color &amp; Home</h2>
                    <p>Set the reading typography and colors, the Home Page effects, and the background images.</p>
                    <ul class="lds-list">
                      <li><strong>Typography:</strong> font family, reading width, light-mode size offset, and per-element size, weight, and spacing</li>
                      <li><strong>Colors:</strong> palettes for Night, Dark, Light, and Day, plus the starting mode for visitors with no saved preference</li>
                      <li><strong>Home Page:</strong> Post Divider, Post Repulsion, Scroll Depth, and the reading Corridor</li>
                      <li><strong>Background:</strong> dark and light images chosen from the Media Library, with opacity and horizontal focus</li>
                    </ul>
                  </div>

                  <div class="lds-col">
                    <div class="lds-col-num">03 · Preview &amp; Save</div>
                    <h2>Check &amp; Keep</h2>
                    <p>Use the preview to check changes and see which edits need an explicit save.</p>
                    <ul class="lds-list">
                      <li><strong>Preview:</strong> Home, or About when that page exists, at Desktop, Tablet, or Mobile width</li>
                      <li><strong>Drafts:</strong> typography, color, and slider adjustments stay as drafts until you choose <em>Save &amp; Refresh</em></li>
                      <li><strong>Saves at once:</strong> module toggles, media changes, and resets</li>
                      <li><strong>Reload:</strong> refreshes the preview and keeps your drafts in the Studio</li>
                    </ul>
                  </div>
                </section>

                <footer class="lds-footer">
                  <div class="lds-meta-row">
                    <span><strong>Storage:</strong> saved privately in WordPress</span>
                    <span><strong>Export Settings:</strong> downloads a private JSON file</span>
                    <span><strong>Import Settings:</strong> accepts only a complete export and replaces this site’s settings</span>
                    <span><strong>Media IDs:</strong> specific to this site</span>
                    <span><strong>Reset All:</strong> restores factory defaults and unsets background images; library files are not deleted</span>
                  </div>
                  <p class="lds-note">
                    <strong>Typography note:</strong> While the <em>Typography</em> module is on, its settings control the global text styles they cover, which takes precedence over the matching settings in <em>Appearance → Editor → Styles</em>. Formatting applied to individual blocks in posts still applies. Turn <em>Typography</em> off to return global text styling to WordPress.
                  </p>
                </footer>
              </div>
            </div>
            <?php
        }
    );
});

/* Hide WP admin bar inside the authorized Control Panel preview only */
add_filter('show_admin_bar', static function (bool $show): bool {
    return function_exists('dolphy_is_control_preview') && dolphy_is_control_preview() ? false : $show;
});

/* Cache & index hygiene for the control query routes (runs before any page cache decision) */
add_action('template_redirect', static function (): void {
    $is_workbench = isset($_GET['dolphy_control']) && $_GET['dolphy_control'] === '1';
    $is_preview   = function_exists('dolphy_is_control_preview') && dolphy_is_control_preview();
    if ($is_workbench || $is_preview) {
        dolphy_control_send_private_headers();
    }
}, 0);

/* Standalone full-viewport Live Design Studio workbench at /?dolphy_control=1 */
add_action('template_redirect', static function (): void {
    if (!isset($_GET['dolphy_control']) || $_GET['dolphy_control'] !== '1') {
        return;
    }
    if (!is_user_logged_in()) {
        // Redirect to login only; no workbench HTML is produced for logged-out visitors.
        auth_redirect();
        exit;
    }
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 'Forbidden', ['response' => 403]);
    }

    $uri = get_template_directory_uri();
    $config = dolphy_config();

    $about_page = function_exists('dolphy_about_link_find_page') ? dolphy_about_link_find_page() : null;
    $about_url = $about_page ? get_permalink($about_page) : false;

    $payload = [
        'ajaxUrl'          => admin_url('admin-ajax.php'),
        'nonce'            => wp_create_nonce('dolphy_control'),
        'schema'           => dolphy_control_schema(),
        'typographySchema' => dolphy_control_typography_schema(),
        'colorsSchema'     => dolphy_control_colors_schema(),
        'defaults'         => dolphy_control_defaults(),
        'config'           => $config,
        'mediaUrls'        => dolphy_control_media_urls($config),
        'mediaLibraryUrl'  => admin_url('upload.php'),
        'storage'          => 'wp_options',
        'homeUrl'          => add_query_arg('dolphy_preview', '1', home_url('/')),
        'aboutUrl'         => $about_url ? add_query_arg('dolphy_preview', '1', $about_url) : '',
        'liveUrl'          => home_url('/'),
        'adminUrl'         => admin_url('themes.php'),
    ];

    $css_ver = filemtime(__DIR__ . '/admin.css');
    $js_ver  = filemtime(__DIR__ . '/admin.js');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Live Design Studio</title>
  <link rel="stylesheet" href="<?php echo esc_url($uri . '/tools/control-panel/admin.css?ver=' . $css_ver); ?>">
</head>
<body>
  <div id="dolphy-workbench" class="dc-workbench">
    <aside class="dc-sidebar" id="dc-sidebar">
      <header class="dc-header">
        <div class="dc-title-row">
          <h1 class="dc-title">Live Design Studio</h1>
        </div>
        <div class="dc-actions">
          <button type="button" class="dc-btn dc-btn-primary dc-btn-top" id="dc-save-btn">
            <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13.5 4.5L6.5 11.5L3 8"/></svg>
            <span>Save &amp; Refresh</span>
          </button>
          <button type="button" class="dc-btn dc-btn-top" id="dc-reset-btn" title="Restore all factory defaults (Modules, Typography, and Colors)">
            <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7.5A5 5 0 1 1 4.5 11"/><path d="M3 4v3.5h3.5"/></svg>
            <span>Reset All</span>
          </button>
          <button type="button" class="dc-btn dc-btn-sub" id="dc-export-btn" title="Download current Live Design Studio settings as JSON">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2.5v7.5"/><path d="M5 7l3 3 3-3"/><path d="M2.5 11.5v2h11v-2"/></svg>
            <span>Export Settings</span>
          </button>
          <button type="button" class="dc-btn dc-btn-sub" id="dc-import-btn" title="Import Live Design Studio settings from a JSON file">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 10V2.5"/><path d="M5 5.5L8 2.5l3 3"/><path d="M2.5 11.5v2h11v-2"/></svg>
            <span>Import Settings</span>
          </button>
          <input type="file" id="dc-import-file" accept=".json,application/json" hidden>
        </div>
        <div class="dc-status-row">
          <span class="dc-badge is-ok" id="dc-status-badge">wp_options (live)</span>
        </div>
      </header>
      <div class="dc-scroll" id="dc-controls-root"></div>
    </aside>

    <main class="dc-preview-pane">
      <div class="dc-toolbar">
        <div class="dc-toolbar-group" role="group" aria-label="Viewport">
          <button type="button" class="dc-vp-btn is-active" data-width="100%">Desktop</button>
          <button type="button" class="dc-vp-btn" data-width="820px">Tablet (820)</button>
          <button type="button" class="dc-vp-btn" data-width="390px">Mobile (390)</button>
        </div>
        <div class="dc-toolbar-group" role="group" aria-label="Page">
          <button type="button" class="dc-page-btn is-active" data-page="home">Home</button>
          <?php if ($payload['aboutUrl'] !== '') : ?>
          <button type="button" class="dc-page-btn" data-page="about">About</button>
          <?php endif; ?>
        </div>
        <div class="dc-toolbar-group">
          <button type="button" class="dc-btn dc-btn-sm" id="dc-reload-btn">Reload</button>
          <a class="dc-btn dc-btn-sm" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener">Open Site</a>
          <a class="dc-btn dc-btn-sm" href="<?php echo esc_url(admin_url('themes.php')); ?>">WP Admin</a>
        </div>
      </div>
      <div class="dc-stage">
        <iframe id="dc-preview-frame" class="dc-iframe" src="<?php echo esc_url($payload['homeUrl']); ?>" title="Dolphy Live Preview"></iframe>
      </div>
    </main>
  </div>
  <script>window.DOLPHY_CONTROL = <?php echo wp_json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}'; ?>;</script>
  <script src="<?php echo esc_url($uri . '/tools/control-panel/admin.js?ver=' . $js_ver); ?>"></script>
</body>
</html>
    <?php
    exit;
}, 1);

/* AJAX: Save to wp_options */
add_action('wp_ajax_dolphy_control_save', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }
    check_ajax_referer('dolphy_control', 'nonce');

    $status = 200;
    $raw_json = dolphy_control_read_config_post($status);
    if ($raw_json === null) {
        wp_send_json_error(['message' => $status === 413 ? 'Settings payload is too large.' : 'Invalid payload.'], $status);
    }
    $raw = json_decode($raw_json, true);
    if (!is_array($raw) || $raw === []) {
        wp_send_json_error(['message' => 'Invalid JSON payload'], 400);
    }
    // Overlay the partial/complete payload onto the current effective config so Save never turns modules off by omission.
    $merged = dolphy_control_overlay(dolphy_control_stored_config(), $raw);
    if (dolphy_control_invalid_media_ids($merged)) {
        wp_send_json_error(['message' => 'A selected background image is missing or is not an image in the Media Library. Choose a valid image or clear it before saving.'], 400);
    }

    $clean = dolphy_control_sanitize_config($merged, true);
    if (!dolphy_control_persist_config($clean)) {
        wp_send_json_error(['message' => 'Could not save settings. Please try again.'], 500);
    }

    wp_send_json_success(dolphy_control_response($clean));
});

/* AJAX: Import (strict complete legacy export shape; same sanitize/persist path as save) */
add_action('wp_ajax_dolphy_control_import', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }
    check_ajax_referer('dolphy_control', 'nonce');

    $status = 200;
    $raw_json = dolphy_control_read_config_post($status);
    if ($raw_json === null) {
        wp_send_json_error(['message' => $status === 413 ? 'Settings file is too large (256 KB maximum).' : 'Invalid payload.'], $status);
    }
    $raw = json_decode($raw_json, true);
    if (!is_array($raw) || $raw === []) {
        wp_send_json_error(['message' => 'Settings file is empty or not a settings object.'], 400);
    }
    if (!dolphy_control_is_complete_import($raw)) {
        wp_send_json_error(['message' => 'Settings file is incomplete or has invalid values for this version.'], 400);
    }
    if (dolphy_control_invalid_media_ids($raw)) {
        wp_send_json_error(['message' => 'A background image in this file is missing or is not an image in the Media Library.'], 400);
    }

    $clean = dolphy_control_sanitize_config($raw, true);
    if (!dolphy_control_persist_config($clean)) {
        wp_send_json_error(['message' => 'Could not import settings. Please try again.'], 500);
    }

    wp_send_json_success(dolphy_control_response($clean));
});

/* AJAX: Reset to factory defaults (config.php, read directly; no memoized or filtered config) */
add_action('wp_ajax_dolphy_control_reset', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }
    check_ajax_referer('dolphy_control', 'nonce');

    delete_option('dolphy_settings');
    delete_option('dolphy_dev_config');
    if (get_option('dolphy_settings', null) !== null) {
        wp_send_json_error(['message' => 'Could not reset settings. Please try again.'], 500);
    }

    wp_send_json_success(dolphy_control_response(dolphy_control_file_config()));
});

/* AJAX: Export current settings as JSON (legacy-compatible shape; invalid media is reported, never zeroed) */
add_action('wp_ajax_dolphy_control_export', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }
    check_ajax_referer('dolphy_control', 'nonce');

    $status = 200;
    $raw_json = dolphy_control_read_config_post($status);
    if ($raw_json === null) {
        wp_send_json_error(['message' => 'Invalid payload.'], $status);
    }
    $raw = json_decode($raw_json, true);
    if (!is_array($raw)) {
        $raw = [];
    }
    if (dolphy_control_invalid_media_ids($raw)) {
        wp_send_json_error(['message' => 'Export blocked: a background image is missing or is not an image in the Media Library. Choose a valid image or clear it, then export again.'], 400);
    }
    $clean = dolphy_control_sanitize_config(dolphy_control_overlay(dolphy_control_stored_config(), $raw), true);

    // Bound to the same complete shape that import accepts.
    $export = [
        'components' => $clean['components'],
        'effects'    => $clean['effects'],
        'settings'   => $clean['settings'],
    ];

    wp_send_json_success([
        'filename' => 'dolphy-settings.json',
        'content'  => wp_json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}',
    ]);
});

/* AJAX: Paginated image search over the WordPress Media Library (items + hasMore) */
add_action('wp_ajax_dolphy_control_media', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }
    check_ajax_referer('dolphy_control', 'nonce');

    $per_page = 60;

    $search_raw = $_POST['search'] ?? '';
    $page_raw   = $_POST['page'] ?? '1';
    if (!is_string($search_raw) || !is_string($page_raw) || strlen($search_raw) > 200 || !ctype_digit($page_raw) || strlen($page_raw) > 4) {
        wp_send_json_error(['message' => 'Invalid media request.'], 400);
    }
    $search = mb_substr(sanitize_text_field(wp_unslash($search_raw)), 0, 100);
    $page   = max(1, min(1000, (int) $page_raw));

    // Offset-based paging with limit+1 so hasMore is exact. Stable ordering: date then ID.
    $query = new WP_Query([
        'post_type'              => 'attachment',
        'post_mime_type'         => 'image',
        'post_status'            => 'inherit',
        'posts_per_page'         => $per_page + 1,
        'offset'                 => ($page - 1) * $per_page,
        's'                      => $search,
        'orderby'                => ['date' => 'DESC', 'ID' => 'DESC'],
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        'fields'                 => 'ids',
    ]);

    $ids     = array_map('intval', $query->posts);
    $has_more = count($ids) > $per_page;
    $items   = [];
    foreach (array_slice($ids, 0, $per_page) as $id) {
        $full = wp_get_attachment_image_url($id, 'full');
        if (!$full) {
            continue;
        }
        $thumb  = wp_get_attachment_image_url($id, 'medium') ?: $full;
        $title  = get_the_title($id);
        $items[] = [
            'id'    => $id,
            'title' => $title !== '' ? $title : basename((string) $full),
            'thumb' => (string) $thumb,
            'full'  => (string) $full,
        ];
    }

    wp_send_json_success(['items' => $items, 'hasMore' => $has_more, 'page' => $page]);
});

/* Enqueue live postMessage preview bridge ONLY in the authorized preview (shared capability check) */
add_action('wp_enqueue_scripts', static function (): void {
    if (!function_exists('dolphy_is_control_preview') || !dolphy_is_control_preview()) {
        return;
    }
    wp_enqueue_script(
        'dolphy-control-preview-bridge',
        get_template_directory_uri() . '/tools/control-panel/preview-bridge.js',
        ['dolphy-bundle'],
        filemtime(__DIR__ . '/preview-bridge.js'),
        true
    );
});
