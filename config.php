<?php
/**
 * Dolphy theme configuration — read-only defaults.
 *
 * Live edits made in the Dolphy Control Workbench are stored in wp_options (dolphy_settings).
 */

if (!defined('ABSPATH')) {
    exit;
}

return [
    'components' => [
        'sidebar' => true,
        'theme-switcher' => true,
        'index-overlay' => true,
        'about-link' => true,
        'essay-divider' => true,
        'typography' => true,
        'background' => true,
    ],
    'effects' => [
        'dawn-dusk-veil' => true,
        'scroll-depth' => false,
        'star-repulsion' => true,
        'menu-recession' => true,
        'prose-ornaments' => true,
    ],
    'tools' => [
        'control-panel' => true,
    ],
    'settings' => [
        'core' => [
            'reading_width' => 610,
        ],
        'sidebar' => [
            'rail_left' => 14,
            'rail_opacity' => 0.24,
            'mobile_bar_height' => 48,
        ],
        'theme-switcher' => [
            'default_theme' => 'darkest',
            'label_darkest' => 'Dark Mode',
            'label_dark' => 'Light Mode',
            'label_light' => 'Day Mode',
            'label_lightest' => 'Night Mode',
            'icon_width' => 20,
        ],
        'index-overlay' => [
            'panel_width' => 440,
            'panel_blur' => 10,
            'panel_max_height' => 76,
            'panel_opacity' => 10,
            'star_size' => 20,
        ],
        'essay-divider' => [
            'margin_y' => 18,
            'star_size' => 18,
            'opacity' => 0.22,
        ],
        'background' => [
            'dark_image_id' => 0,
            'light_image_id' => 0,
            'dark_opacity' => 0.28,
            'light_opacity' => 0.12,
            'position_x' => 50,
            'corridor_enabled' => false,
            'corridor_opacity' => 0.5,
        ],
        'dawn-dusk-veil' => [
            'dawn_duration' => 0.7,
            'dusk_duration' => 0.5,
            'lightest_duration' => 1,
            'switch_duration' => 0.6,
            'bg_pct' => 100,
            'font_pct' => 80,
        ],
        'scroll-depth' => [
            'inactive_scale' => 0.8,
            'inactive_opacity' => 0.44,
            'transition_ms' => 650,
        ],
        'star-repulsion' => [
            'jump_duration_ms' => 800,
            'band_px' => 10,
            'aggressive_post_mode' => true,
        ],
        'menu-recession' => [
            'recess_scale' => 0.7,
            'recess_opacity' => 0.42,
        ],
        'prose-ornaments' => [
            'bullet_size_px' => 7,
            'quote_spindle_px' => 2,
        ],
        'typography' => [
            'font_stack' => 'system-sans',
            'light_size_offset' => 2,
            'elements' => [
                'p' => [
                    'size' => 14,
                    'weight' => 400,
                    'line_height' => 1.65,
                    'letter_spacing' => 0,
                    'align' => 'left',
                    'margin_bottom' => 1.25,
                    'hyphens' => 'none',
                ],
                'h1' => [
                    'size' => 28,
                    'weight' => 700,
                    'line_height' => 1.3,
                    'letter_spacing' => -0.02,
                    'transform' => 'none',
                    'margin_bottom' => 1.5,
                ],
                'h2' => [
                    'size' => 20,
                    'weight' => 400,
                    'line_height' => 1.35,
                    'letter_spacing' => -0.015,
                    'transform' => 'none',
                    'margin_top' => 2.2,
                    'margin_bottom' => 0.8,
                ],
                'h3' => [
                    'size' => 15,
                    'weight' => 600,
                    'line_height' => 1.4,
                    'letter_spacing' => 0,
                    'transform' => 'none',
                    'margin_top' => 1.75,
                    'margin_bottom' => 0.6,
                ],
                'h4' => [
                    'size' => 15,
                    'weight' => 600,
                    'line_height' => 1.5,
                    'letter_spacing' => 0,
                    'transform' => 'none',
                    'margin_top' => 1.4,
                    'margin_bottom' => 0.5,
                ],
                'h5' => [
                    'size' => 14,
                    'weight' => 600,
                    'line_height' => 1.5,
                    'letter_spacing' => 0.02,
                    'transform' => 'none',
                    'margin_top' => 1.2,
                    'margin_bottom' => 0.4,
                ],
                'h6' => [
                    'size' => 13,
                    'weight' => 600,
                    'line_height' => 1.5,
                    'letter_spacing' => 0.04,
                    'transform' => 'none',
                    'margin_top' => 1.1,
                    'margin_bottom' => 0.35,
                ],
                'list' => [
                    'size' => 14,
                    'line_height' => 1.65,
                    'align' => 'justify',
                    'inset' => 2.25,
                    'item_gap' => 0.35,
                    'margin_bottom' => 1.25,
                    'hyphens' => 'auto',
                ],
                'quote' => [
                    'size' => 14,
                    'line_height' => 1.65,
                    'style' => 'italic',
                    'align' => 'justify',
                    'inset' => 2.25,
                    'margin_y' => 1.6,
                    'hyphens' => 'auto',
                ],
                'cite' => [
                    'size' => 12.5,
                    'style' => 'normal',
                    'transform' => 'none',
                    'opacity' => 0.78,
                ],
                'q' => [
                    'style' => 'italic',
                    'weight' => 400,
                ],
                'link' => [
                    'underline' => 'always',
                    'underline_offset' => 3,
                ],
                'code' => [
                    'size' => 13.5,
                    'padding_y' => 0.15,
                    'padding_x' => 0.35,
                    'radius' => 3,
                ],
                'caption' => [
                    'size' => 12.5,
                    'style' => 'italic',
                    'align' => 'center',
                ],
                'meta' => [
                    'size' => 13,
                    'letter_spacing' => 0,
                    'transform' => 'none',
                ],
                'footnote' => [
                    'size' => 12.5,
                    'line_height' => 1.55,
                    'align' => 'left',
                    'margin_top' => 1.5,
                    'margin_bottom' => 0.85,
                    'opacity' => 0.85,
                ],
            ],
        ],
        'colors' => [
            'palettes' => [
                'darkest' => [
                    'bg' => '#000000',
                    'text' => '#b8bcc4',
                    'heading' => '#e2e4e8',
                    'title' => '#f0f0ea',
                    'link' => '#f0f0ea',
                    'muted' => '#e6e7ea',
                ],
                'dark' => [
                    'bg' => '#121417',
                    'text' => '#c8cbd2',
                    'heading' => '#e8eaee',
                    'title' => '#f0f0ea',
                    'link' => '#f0f0ea',
                    'muted' => '#e2e4e8',
                ],
                'light' => [
                    'bg' => '#dfddd5',
                    'text' => '#1c1c1c',
                    'heading' => '#0a0a0a',
                    'title' => '#0a0a0a',
                    'link' => '#111111',
                    'muted' => '#52524e',
                ],
                'lightest' => [
                    'bg' => '#ffffff',
                    'text' => '#141414',
                    'heading' => '#000000',
                    'title' => '#000000',
                    'link' => '#000000',
                    'muted' => '#5c5c5c',
                ],
            ],
        ],
        'about-link' => [
            'show_active_icon' => false,
        ],
    ],
];
