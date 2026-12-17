<?php
/**
 * Effect: Dawn/Dusk Veil — atmospheric luminance transition choreography.
 */

if (!defined('ABSPATH')) {
    exit;
}

dolphy_register_js_config('dawnDuskVeil', [
    'duration' => (float) dolphy_setting('dawn-dusk-veil', 'switch_duration', 1.0),
]);
