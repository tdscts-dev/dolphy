<?php
/**
 * Component: Sidebar — floating vertical rail (desktop/tablet) & top bar (mobile).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('body_class', static function (array $classes): array {
    if (!empty(dolphy_get_rail_items())) {
        $classes[] = 'dolphy-has-sidebar';
    }
    return $classes;
});

add_action('wp_footer', static function (): void {
    $items = dolphy_get_rail_items();
    if (empty($items)) {
        return;
    }
    echo "<div class=\"dolphy-rail\" aria-label=\"Navigation\">\n";
    foreach ($items as $item) {
        if (is_callable($item['callback'])) {
            call_user_func($item['callback']);
        }
    }
    echo "</div>\n";
}, 10);
