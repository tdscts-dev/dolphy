<?php
/**
 * Component: Background — WordPress Media Library 4-mode images & feathered reading corridor.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_footer', static function (): void {
    $dark_id  = (int) dolphy_setting('background', 'dark_image_id', 0);
    $light_id = (int) dolphy_setting('background', 'light_image_id', 0);
    $corridor = (bool) dolphy_setting('background', 'corridor_enabled', true);
    $is_preview = function_exists('dolphy_is_control_preview')
        ? (bool) dolphy_is_control_preview()
        : (isset($_GET['dolphy_preview']) && $_GET['dolphy_preview'] === '1' && current_user_can('manage_options'));

    if ($dark_id > 0 || $is_preview) {
        echo "<div class=\"dolphy-bg-layer dolphy-bg-dark\" aria-hidden=\"true\"></div>\n";
    }
    if ($light_id > 0 || $is_preview) {
        echo "<div class=\"dolphy-bg-layer dolphy-bg-light\" aria-hidden=\"true\"></div>\n";
    }
    if ((($dark_id > 0 || $light_id > 0) && $corridor) || $is_preview) {
        $style_attr = (!$corridor && $is_preview) ? ' style="display:none"' : '';
        echo "<div class=\"dolphy-bg-corridor\" aria-hidden=\"true\"{$style_attr}></div>\n";
    }
}, 5);
