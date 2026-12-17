<?php
/**
 * Effect: Star Repulsion — "stars can never be aligned" magnetic scroll jump.
 */

if (!defined('ABSPATH')) {
    exit;
}

dolphy_register_js_config('starRepulsion', [
    'jumpDurationMs'     => (int) dolphy_setting('star-repulsion', 'jump_duration_ms', 560),
    'bandPx'             => (int) dolphy_setting('star-repulsion', 'band_px', 16),
    'aggressivePostMode' => (bool) dolphy_setting('star-repulsion', 'aggressive_post_mode', false),
]);
