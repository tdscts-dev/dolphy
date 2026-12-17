<?php
/**
 * Authoritative schema & factory defaults for Dolphy modules, typography, and colors.
 */

if (!defined('ABSPATH')) {
    exit;
}

function dolphy_control_schema(): array
{
    return [
        'core' => [
            'label'       => 'Reading Width',
            'description' => 'Base reading column width (always active).',
            'settings'    => [
                'reading_width' => [
                    'label'   => 'Reading Width',
                    'type'    => 'range',
                    'min'     => 480,
                    'max'     => 920,
                    'step'    => 10,
                    'unit'    => 'px',
                    'css_var' => '--dolphy-reading-width',
                    'default' => 610,
                ],
            ],
        ],
        'components' => [
            'sidebar' => [
                'label'       => 'Sidebar Rail',
                'description' => 'Floating left vertical rail on desktop/tablet and top bar on mobile.',
                'default'     => true,
                'settings'    => [
                    'rail_left' => [
                        'label'   => 'Left Offset',
                        'type'    => 'range',
                        'min'     => 4,
                        'max'     => 48,
                        'step'    => 1,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-rail-left',
                        'default' => 14,
                    ],
                    'rail_opacity' => [
                        'label'   => 'Idle Button Opacity',
                        'type'    => 'range',
                        'min'     => 0.1,
                        'max'     => 1.0,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-rail-opacity',
                        'default' => 0.24,
                    ],
                    'mobile_bar_height' => [
                        'label'   => 'Mobile Top Bar Height',
                        'type'    => 'range',
                        'min'     => 36,
                        'max'     => 72,
                        'step'    => 2,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-mobile-bar-height',
                        'default' => 48,
                    ],
                ],
            ],
            'theme-switcher' => [
                'label'       => 'Theme Switcher',
                'description' => '4-stage luminance modes (darkest/dark/light/lightest) + glasses rail button.',
                'default'     => true,
                'settings'    => [
                    'icon_width' => [
                        'label'   => 'Button Size',
                        'type'    => 'range',
                        'min'     => 14,
                        'max'     => 36,
                        'step'    => 1,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-mode-btn-width',
                        'default' => 20,
                    ],
                    'default_theme' => [
                        'label'   => 'Default Theme Mode',
                        'type'    => 'select',
                        'options' => [
                            'darkest'  => 'Night',
                            'dark'     => 'Dark',
                            'light'    => 'Light',
                            'lightest' => 'Day',
                        ],
                        'default' => 'darkest',
                    ],
                    'label_darkest' => [
                        'label'   => 'Tooltip (Night)',
                        'type'    => 'text',
                        'default' => 'Dark Mode',
                    ],
                    'label_dark' => [
                        'label'   => 'Tooltip (Dark)',
                        'type'    => 'text',
                        'default' => 'Light Mode',
                    ],
                    'label_light' => [
                        'label'   => 'Tooltip (Light)',
                        'type'    => 'text',
                        'default' => 'Day Mode',
                    ],
                    'label_lightest' => [
                        'label'   => 'Tooltip (Day)',
                        'type'    => 'text',
                        'default' => 'Night Mode',
                    ],
                ],
            ],
            'index-overlay' => [
                'label'       => 'Pentalpha Index Overlay',
                'description' => 'Translucent essay index modal + star button in the rail.',
                'default'     => true,
                'settings'    => [
                    'star_size' => [
                        'label'   => 'Star Size',
                        'type'    => 'range',
                        'min'     => 10,
                        'max'     => 30,
                        'step'    => 1,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-star-size',
                        'default' => 20,
                    ],
                    'panel_width' => [
                        'label'   => 'Panel Width',
                        'type'    => 'range',
                        'min'     => 280,
                        'max'     => 640,
                        'step'    => 10,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-panel-width',
                        'default' => 440,
                    ],
                    'panel_blur' => [
                        'label'   => 'Backdrop Blur',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 24,
                        'step'    => 1,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-panel-blur',
                        'default' => 10,
                    ],
                    'panel_max_height' => [
                        'label'   => 'Max Height',
                        'type'    => 'range',
                        'min'     => 40,
                        'max'     => 92,
                        'step'    => 2,
                        'unit'    => 'vh',
                        'css_var' => '--dolphy-panel-max-height',
                        'default' => 76,
                    ],
                    'panel_opacity' => [
                        'label'   => 'Background Opacity',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 95,
                        'step'    => 5,
                        'unit'    => '%',
                        'css_var' => '--dolphy-panel-opacity',
                        'default' => 10,
                    ],
                ],
            ],
            'about-link' => [
                'label'       => 'About Link',
                'description' => 'Dot / (i) rail button toggling between homepage and /about/.',
                'default'     => true,
                'settings'    => [
                    'show_active_icon' => [
                        'label'   => 'Switch Icon on /about/',
                        'type'    => 'toggle',
                        'default' => false,
                    ],
                ],
            ],
            'essay-divider' => [
                'label'       => 'Post Divider',
                'description' => 'Pentalpha dinkus & vertical pause between essays.',
                'default'     => true,
                'settings'    => [
                    'margin_y' => [
                        'label'   => 'Vertical Spacing',
                        'type'    => 'range',
                        'min'     => 2,
                        'max'     => 30,
                        'step'    => 1,
                        'unit'    => 'rem',
                        'css_var' => '--dolphy-divider-margin-y',
                        'default' => 18,
                    ],
                    'star_size' => [
                        'label'   => 'Star Size',
                        'type'    => 'range',
                        'min'     => 10,
                        'max'     => 36,
                        'step'    => 1,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-divider-star-size',
                        'default' => 18,
                    ],
                    'opacity' => [
                        'label'   => 'Star Opacity',
                        'type'    => 'range',
                        'min'     => 0.05,
                        'max'     => 1.0,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-divider-opacity',
                        'default' => 0.22,
                    ],
                ],
            ],
            'typography' => [
                'label'       => 'Typography',
                'description' => 'Use Style → Typography to set Dolphy’s global text styles. Turn this off to use WordPress’s global typography instead.',
                'default'     => true,
                'settings'    => [],
            ],
            'background' => [
                'label'       => 'Background & Corridor',
                'description' => 'Mode-aware background images from WordPress Media Library + feathered reading corridor.',
                'default'     => true,
                'settings'    => [
                    'dark_image_id' => [
                        'label'   => 'Dark Modes Image',
                        'type'    => 'media',
                        'default' => 0,
                    ],
                    'light_image_id' => [
                        'label'   => 'Light Modes Image',
                        'type'    => 'media',
                        'default' => 0,
                    ],
                    'dark_opacity' => [
                        'label'   => 'Dark Image Opacity',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 1,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-bg-dark-opacity',
                        'default' => 0.28,
                    ],
                    'light_opacity' => [
                        'label'   => 'Light Image Opacity',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 1,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-bg-light-opacity',
                        'default' => 0.12,
                    ],
                    'position_x' => [
                        'label'   => 'Horizontal Focus',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 100,
                        'step'    => 1,
                        'unit'    => '%',
                        'css_var' => '--dolphy-bg-pos-x',
                        'default' => 50,
                    ],
                    'corridor_enabled' => [
                        'label'   => 'Feathered Reading Corridor',
                        'type'    => 'toggle',
                        'default' => false,
                    ],
                    'corridor_opacity' => [
                        'label'   => 'Corridor Opacity',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 0.98,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-corridor-opacity',
                        'default' => 0.5,
                    ],
                ],
            ],
        ],
        'effects' => [
            'dawn-dusk-veil' => [
                'label'       => 'Mode Transition fx',
                'description' => 'Atmospheric sweep & smooth luminance transition when switching themes.',
                'default'     => true,
                'settings'    => [
                    'switch_duration' => [
                        'label'   => 'Transition Duration',
                        'type'    => 'range',
                        'min'     => 0.2,
                        'max'     => 6.0,
                        'step'    => 0.2,
                        'unit'    => 's',
                        'css_var' => '--dolphy-mode-switch-time',
                        'default' => 0.6,
                    ],
                    'bg_pct' => [
                        'label'   => 'Background Duration',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 100,
                        'step'    => 20,
                        'unit'    => '%',
                        'default' => 100,
                    ],
                    'font_pct' => [
                        'label'   => 'Font Duration',
                        'type'    => 'range',
                        'min'     => 0,
                        'max'     => 100,
                        'step'    => 20,
                        'unit'    => '%',
                        'default' => 80,
                    ],
                ],
            ],
            'scroll-depth' => [
                'label'       => 'Scroll Depth Scaling',
                'description' => 'Active post stays at 1.0 scale while neighboring posts recede.',
                'default'     => false,
                'settings'    => [
                    'inactive_scale' => [
                        'label'   => 'Inactive Post Scale',
                        'type'    => 'range',
                        'min'     => 0.5,
                        'max'     => 1.0,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-depth-scale',
                        'default' => 0.8,
                    ],
                    'inactive_opacity' => [
                        'label'   => 'Inactive Post Opacity',
                        'type'    => 'range',
                        'min'     => 0.1,
                        'max'     => 1.0,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-depth-opacity',
                        'default' => 0.44,
                    ],
                    'transition_ms' => [
                        'label'   => 'Transition Duration',
                        'type'    => 'range',
                        'min'     => 150,
                        'max'     => 1200,
                        'step'    => 25,
                        'unit'    => 'ms',
                        'css_var' => '--dolphy-depth-transition',
                        'default' => 650,
                    ],
                ],
            ],
            'star-repulsion' => [
                'label'       => 'Post Repulsion',
                'description' => '"The stars can never be aligned" magnetic essay jump & wheel-lock.',
                'default'     => true,
                'settings'    => [
                    'jump_duration_ms' => [
                        'label'   => 'Jump Duration',
                        'type'    => 'range',
                        'min'     => 200,
                        'max'     => 1000,
                        'step'    => 20,
                        'unit'    => 'ms',
                        'default' => 800,
                    ],
                    'band_px' => [
                        'label'   => 'Repulsion Trigger Band',
                        'type'    => 'range',
                        'min'     => 4,
                        'max'     => 40,
                        'step'    => 2,
                        'unit'    => 'px',
                        'default' => 10,
                    ],
                    'aggressive_post_mode' => [
                        'label'   => 'Aggressive Post Mode',
                        'type'    => 'toggle',
                        'default' => true,
                    ],
                ],
            ],
            'menu-recession' => [
                'label'       => 'Menu Recession',
                'description' => 'Whole page scales back into depth when the index overlay opens.',
                'default'     => true,
                'settings'    => [
                    'recess_scale' => [
                        'label'   => 'Recessed Page Scale',
                        'type'    => 'range',
                        'min'     => 0.5,
                        'max'     => 1.0,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-menu-recess-scale',
                        'default' => 0.7,
                    ],
                    'recess_opacity' => [
                        'label'   => 'Recessed Page Opacity',
                        'type'    => 'range',
                        'min'     => 0.1,
                        'max'     => 1.0,
                        'step'    => 0.02,
                        'unit'    => '',
                        'css_var' => '--dolphy-menu-recess-opacity',
                        'default' => 0.42,
                    ],
                ],
            ],
            'prose-ornaments' => [
                'label'       => 'Prose Ornaments',
                'description' => '3D solid-sphere list bullets and tapered blockquote spindle.',
                'default'     => true,
                'settings'    => [
                    'bullet_size_px' => [
                        'label'   => 'Sphere Bullet Size',
                        'type'    => 'range',
                        'min'     => 3,
                        'max'     => 14,
                        'step'    => 0.5,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-bullet-size',
                        'default' => 7,
                    ],
                    'quote_spindle_px' => [
                        'label'   => 'Quote Spindle Width',
                        'type'    => 'range',
                        'min'     => 1,
                        'max'     => 6,
                        'step'    => 0.5,
                        'unit'    => 'px',
                        'css_var' => '--dolphy-quote-spindle',
                        'default' => 2,
                    ],
                ],
            ],
        ],
    ];
}

function dolphy_control_typography_schema(): array
{
    $weight_opts = [
        '300' => '300 (Light)',
        '400' => '400 (Regular)',
        '500' => '500 (Medium)',
        '600' => '600 (Semibold)',
        '700' => '700 (Bold)',
    ];
    $align_opts = [
        'left'    => 'Left',
        'justify' => 'Justify',
        'center'  => 'Center',
    ];
    $transform_opts = [
        'none'       => 'None',
        'uppercase'  => 'Uppercase',
        'lowercase'  => 'Lowercase',
        'capitalize' => 'Capitalize',
    ];
    $style_opts = [
        'normal' => 'Normal',
        'italic' => 'Italic',
    ];
    $hyphens_opts = [
        'none' => 'None',
        'auto' => 'Auto',
    ];

    $heading_fields = static fn (string $prefix, float $size, int $weight, float $lh, float $ls, string $tr, ?float $mt, float $mb): array => array_filter([
        'size' => ['label' => 'Font Size', 'type' => 'range', 'min' => 11, 'max' => 48, 'step' => 1, 'unit' => 'px', 'css_var' => "--dolphy-t-{$prefix}-size", 'default' => $size],
        'weight' => ['label' => 'Font Weight', 'type' => 'select', 'options' => $weight_opts, 'css_var' => "--dolphy-t-{$prefix}-weight", 'default' => $weight],
        'line_height' => ['label' => 'Line Height', 'type' => 'range', 'min' => 1.0, 'max' => 2.2, 'step' => 0.05, 'unit' => '', 'css_var' => "--dolphy-t-{$prefix}-lh", 'default' => $lh],
        'letter_spacing' => ['label' => 'Letter Spacing', 'type' => 'range', 'min' => -0.05, 'max' => 0.2, 'step' => 0.005, 'unit' => 'em', 'css_var' => "--dolphy-t-{$prefix}-ls", 'default' => $ls],
        'transform' => ['label' => 'Text Transform', 'type' => 'select', 'options' => $transform_opts, 'css_var' => "--dolphy-t-{$prefix}-transform", 'default' => $tr],
        'margin_top' => $mt !== null ? ['label' => 'Margin Top', 'type' => 'range', 'min' => 0, 'max' => 4, 'step' => 0.1, 'unit' => 'rem', 'css_var' => "--dolphy-t-{$prefix}-mt", 'default' => $mt] : null,
        'margin_bottom' => ['label' => 'Margin Bottom', 'type' => 'range', 'min' => 0, 'max' => 3, 'step' => 0.05, 'unit' => 'rem', 'css_var' => "--dolphy-t-{$prefix}-mb", 'default' => $mb],
    ]);

    return [
        'font_stacks' => [
            'system-sans'   => 'Trebuchet / System Sans',
            'geometric'     => 'Geometric Sans (Inter / Segoe)',
            'google-sans'   => 'Google Sans',
            'alegreya-sans' => 'Alegreya Sans',
        ],
        'light_size_offset' => [
            'label'   => 'Light-Mode Size Offset',
            'type'    => 'range',
            'min'     => 0,
            'max'     => 4,
            'step'    => 0.5,
            'unit'    => 'px',
            'css_var' => '--dolphy-light-size-offset',
            'default' => 2,
        ],
        'groups' => [
            'prose'      => 'Prose & Inline',
            'headings'   => 'Headings',
            'supporting' => 'Supporting',
        ],
        'elements' => [
            'p' => [
                'label'  => 'p',
                'title'  => 'Paragraphs (p)',
                'group'  => 'prose',
                'fields' => [
                    'size'           => ['label' => 'Base Font Size', 'type' => 'range', 'min' => 11, 'max' => 24, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-p-size', 'default' => 14],
                    'weight'         => ['label' => 'Font Weight', 'type' => 'select', 'options' => $weight_opts, 'css_var' => '--dolphy-t-p-weight', 'default' => 400],
                    'line_height'    => ['label' => 'Line Height', 'type' => 'range', 'min' => 1.2, 'max' => 2.2, 'step' => 0.05, 'unit' => '', 'css_var' => '--dolphy-t-p-lh', 'default' => 1.65],
                    'letter_spacing' => ['label' => 'Letter Spacing', 'type' => 'range', 'min' => -0.03, 'max' => 0.1, 'step' => 0.005, 'unit' => 'em', 'css_var' => '--dolphy-t-p-ls', 'default' => 0],
                    'align'          => ['label' => 'Text Align', 'type' => 'select', 'options' => $align_opts, 'css_var' => '--dolphy-t-p-align', 'default' => 'left'],
                    'margin_bottom'  => ['label' => 'Paragraph Gap', 'type' => 'range', 'min' => 0.4, 'max' => 2.5, 'step' => 0.05, 'unit' => 'em', 'css_var' => '--dolphy-t-p-mb', 'default' => 1.25],
                    'hyphens'        => ['label' => 'Hyphenation', 'type' => 'select', 'options' => $hyphens_opts, 'css_var' => '--dolphy-t-p-hyphens', 'default' => 'none'],
                ],
            ],
            'list' => [
                'label'  => 'Lists',
                'title'  => 'Lists (ul / ol)',
                'group'  => 'prose',
                'fields' => [
                    'size'          => ['label' => 'Base Font Size', 'type' => 'range', 'min' => 11, 'max' => 24, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-list-size', 'default' => 14],
                    'line_height'   => ['label' => 'Line Height', 'type' => 'range', 'min' => 1.2, 'max' => 2.2, 'step' => 0.05, 'unit' => '', 'css_var' => '--dolphy-t-list-lh', 'default' => 1.65],
                    'align'         => ['label' => 'Text Align', 'type' => 'select', 'options' => $align_opts, 'css_var' => '--dolphy-t-list-align', 'default' => 'justify'],
                    'inset'         => ['label' => 'Horizontal Inset', 'type' => 'range', 'min' => 0.5, 'max' => 4.0, 'step' => 0.05, 'unit' => 'rem', 'css_var' => '--dolphy-t-list-inset', 'default' => 2.25],
                    'item_gap'      => ['label' => 'Item Gap', 'type' => 'range', 'min' => 0, 'max' => 1.2, 'step' => 0.05, 'unit' => 'em', 'css_var' => '--dolphy-t-list-gap', 'default' => 0.35],
                    'margin_bottom' => ['label' => 'List Bottom Margin', 'type' => 'range', 'min' => 0.4, 'max' => 2.5, 'step' => 0.05, 'unit' => 'em', 'css_var' => '--dolphy-t-list-mb', 'default' => 1.25],
                    'hyphens'       => ['label' => 'Hyphenation', 'type' => 'select', 'options' => $hyphens_opts, 'css_var' => '--dolphy-t-list-hyphens', 'default' => 'auto'],
                ],
            ],
            'quote' => [
                'label'  => 'Quote',
                'title'  => 'Blockquotes (blockquote)',
                'group'  => 'prose',
                'fields' => [
                    'size'        => ['label' => 'Base Font Size', 'type' => 'range', 'min' => 11, 'max' => 24, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-quote-size', 'default' => 14],
                    'line_height' => ['label' => 'Line Height', 'type' => 'range', 'min' => 1.2, 'max' => 2.2, 'step' => 0.05, 'unit' => '', 'css_var' => '--dolphy-t-quote-lh', 'default' => 1.65],
                    'style'       => ['label' => 'Font Style', 'type' => 'select', 'options' => $style_opts, 'css_var' => '--dolphy-t-quote-style', 'default' => 'italic'],
                    'align'       => ['label' => 'Text Align', 'type' => 'select', 'options' => $align_opts, 'css_var' => '--dolphy-t-quote-align', 'default' => 'justify'],
                    'inset'       => ['label' => 'Right Inset', 'type' => 'range', 'min' => 0.5, 'max' => 4.0, 'step' => 0.05, 'unit' => 'rem', 'css_var' => '--dolphy-t-quote-inset', 'default' => 2.25],
                    'margin_y'    => ['label' => 'Vertical Margin', 'type' => 'range', 'min' => 0.5, 'max' => 3.5, 'step' => 0.1, 'unit' => 'rem', 'css_var' => '--dolphy-t-quote-my', 'default' => 1.6],
                    'hyphens'     => ['label' => 'Hyphenation', 'type' => 'select', 'options' => $hyphens_opts, 'css_var' => '--dolphy-t-quote-hyphens', 'default' => 'auto'],
                ],
            ],
            'cite' => [
                'label'  => 'Cite',
                'title'  => 'Quote Attribution (cite)',
                'group'  => 'prose',
                'fields' => [
                    'size'      => ['label' => 'Font Size', 'type' => 'range', 'min' => 10, 'max' => 18, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-cite-size', 'default' => 12.5],
                    'style'     => ['label' => 'Font Style', 'type' => 'select', 'options' => $style_opts, 'css_var' => '--dolphy-t-cite-style', 'default' => 'normal'],
                    'transform' => ['label' => 'Text Transform', 'type' => 'select', 'options' => $transform_opts, 'css_var' => '--dolphy-t-cite-transform', 'default' => 'none'],
                    'opacity'   => ['label' => 'Opacity', 'type' => 'range', 'min' => 0.3, 'max' => 1.0, 'step' => 0.02, 'unit' => '', 'css_var' => '--dolphy-t-cite-opacity', 'default' => 0.78],
                ],
            ],
            'q' => [
                'label'  => 'Inline q',
                'title'  => 'Inline Quotations (q)',
                'group'  => 'prose',
                'fields' => [
                    'style'  => ['label' => 'Font Style', 'type' => 'select', 'options' => $style_opts, 'css_var' => '--dolphy-t-q-style', 'default' => 'italic'],
                    'weight' => ['label' => 'Font Weight', 'type' => 'select', 'options' => $weight_opts, 'css_var' => '--dolphy-t-q-weight', 'default' => 400],
                ],
            ],
            'link' => [
                'label'  => 'Links',
                'title'  => 'Hyperlinks (a)',
                'group'  => 'prose',
                'fields' => [
                    'underline' => [
                        'label'   => 'Underline Mode',
                        'type'    => 'select',
                        'options' => ['always' => 'Always Underlined', 'hover' => 'On Hover Only', 'none' => 'Never'],
                        'default' => 'always',
                    ],
                    'underline_offset' => ['label' => 'Underline Offset', 'type' => 'range', 'min' => 1, 'max' => 8, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-link-offset', 'default' => 3],
                ],
            ],
            'code' => [
                'label'  => 'Code',
                'title'  => 'Code & Preformatted (code / pre)',
                'group'  => 'prose',
                'fields' => [
                    'size'      => ['label' => 'Font Size', 'type' => 'range', 'min' => 11, 'max' => 18, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-code-size', 'default' => 13.5],
                    'padding_y' => ['label' => 'Inline Vertical Pad', 'type' => 'range', 'min' => 0, 'max' => 0.5, 'step' => 0.05, 'unit' => 'em', 'css_var' => '--dolphy-t-code-py', 'default' => 0.15],
                    'padding_x' => ['label' => 'Inline Horizontal Pad', 'type' => 'range', 'min' => 0.1, 'max' => 0.8, 'step' => 0.05, 'unit' => 'em', 'css_var' => '--dolphy-t-code-px', 'default' => 0.35],
                    'radius'    => ['label' => 'Border Radius', 'type' => 'range', 'min' => 0, 'max' => 10, 'step' => 1, 'unit' => 'px', 'css_var' => '--dolphy-t-code-radius', 'default' => 3],
                ],
            ],
            'h1' => ['label' => 'H1', 'title' => 'Heading 1 / Post Title', 'group' => 'headings', 'fields' => $heading_fields('h1', 28, 700, 1.3, -0.02, 'none', null, 1.5)],
            'h2' => ['label' => 'H2', 'title' => 'Heading 2', 'group' => 'headings', 'fields' => $heading_fields('h2', 20, 400, 1.35, -0.015, 'none', 2.2, 0.8)],
            'h3' => ['label' => 'H3', 'title' => 'Heading 3', 'group' => 'headings', 'fields' => $heading_fields('h3', 15, 600, 1.4, 0, 'none', 1.75, 0.6)],
            'h4' => ['label' => 'H4', 'title' => 'Heading 4', 'group' => 'headings', 'fields' => $heading_fields('h4', 15, 600, 1.5, 0, 'none', 1.4, 0.5)],
            'h5' => ['label' => 'H5', 'title' => 'Heading 5', 'group' => 'headings', 'fields' => $heading_fields('h5', 14, 600, 1.5, 0.02, 'none', 1.2, 0.4)],
            'h6' => ['label' => 'H6', 'title' => 'Heading 6', 'group' => 'headings', 'fields' => $heading_fields('h6', 13, 600, 1.5, 0.04, 'none', 1.1, 0.35)],
            'caption' => [
                'label'  => 'Caption',
                'title'  => 'Figure Captions (figcaption)',
                'group'  => 'supporting',
                'fields' => [
                    'size'  => ['label' => 'Font Size', 'type' => 'range', 'min' => 10, 'max' => 16, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-caption-size', 'default' => 12.5],
                    'style' => ['label' => 'Font Style', 'type' => 'select', 'options' => $style_opts, 'css_var' => '--dolphy-t-caption-style', 'default' => 'italic'],
                    'align' => ['label' => 'Text Align', 'type' => 'select', 'options' => $align_opts, 'css_var' => '--dolphy-t-caption-align', 'default' => 'center'],
                ],
            ],
            'meta' => [
                'label'  => 'Meta',
                'title'  => 'Metadata, Pagination & Footer',
                'group'  => 'supporting',
                'fields' => [
                    'size'           => ['label' => 'Font Size', 'type' => 'range', 'min' => 10, 'max' => 16, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-meta-size', 'default' => 13],
                    'letter_spacing' => ['label' => 'Letter Spacing', 'type' => 'range', 'min' => -0.02, 'max' => 0.15, 'step' => 0.005, 'unit' => 'em', 'css_var' => '--dolphy-t-meta-ls', 'default' => 0],
                    'transform'      => ['label' => 'Text Transform', 'type' => 'select', 'options' => $transform_opts, 'css_var' => '--dolphy-t-meta-transform', 'default' => 'none'],
                ],
            ],
            'footnote' => [
                'label'  => 'Footnote',
                'title'  => 'Footnotes (Block Style & WP Footnotes)',
                'group'  => 'supporting',
                'fields' => [
                    'size'          => ['label' => 'Base Font Size', 'type' => 'range', 'min' => 10, 'max' => 18, 'step' => 0.5, 'unit' => 'px', 'css_var' => '--dolphy-t-footnote-size', 'default' => 12.5],
                    'line_height'   => ['label' => 'Line Height', 'type' => 'range', 'min' => 1.2, 'max' => 2.0, 'step' => 0.05, 'unit' => '', 'css_var' => '--dolphy-t-footnote-lh', 'default' => 1.55],
                    'align'         => ['label' => 'Text Align', 'type' => 'select', 'options' => $align_opts, 'css_var' => '--dolphy-t-footnote-align', 'default' => 'left'],
                    'margin_top'    => ['label' => 'Top Spacing', 'type' => 'range', 'min' => 0.5, 'max' => 4.0, 'step' => 0.1, 'unit' => 'rem', 'css_var' => '--dolphy-t-footnote-mt', 'default' => 1.5],
                    'margin_bottom' => ['label' => 'Paragraph Gap', 'type' => 'range', 'min' => 0.3, 'max' => 2.0, 'step' => 0.05, 'unit' => 'em', 'css_var' => '--dolphy-t-footnote-mb', 'default' => 0.85],
                    'opacity'       => ['label' => 'Opacity', 'type' => 'range', 'min' => 0.4, 'max' => 1.0, 'step' => 0.02, 'unit' => '', 'css_var' => '--dolphy-t-footnote-opacity', 'default' => 0.85],
                ],
            ],
        ],
    ];
}

function dolphy_control_colors_schema(): array
{
    return [
        'modes' => [
            'darkest'  => 'Night',
            'dark'     => 'Dark',
            'light'    => 'Light',
            'lightest' => 'Day',
        ],
        'roles' => [
            'bg'      => ['label' => 'Background', 'css_var' => '--dolphy-bg-color'],
            'text'    => ['label' => 'Body Text', 'css_var' => '--dolphy-text'],
            'heading' => ['label' => 'Headings & Icons', 'css_var' => '--dolphy-heading'],
            'title'   => ['label' => 'Essay Title (H1)', 'css_var' => '--dolphy-title'],
            'link'    => ['label' => 'Links', 'css_var' => '--dolphy-link'],
            'muted'   => ['label' => 'Muted / Meta', 'css_var' => '--dolphy-muted'],
        ],
        'defaults' => [
            'darkest'  => ['bg' => '#000000', 'text' => '#b8bcc4', 'heading' => '#e2e4e8', 'title' => '#f0f0ea', 'link' => '#f0f0ea', 'muted' => '#e6e7ea'],
            'dark'     => ['bg' => '#121417', 'text' => '#c8cbd2', 'heading' => '#e8eaee', 'title' => '#f0f0ea', 'link' => '#f0f0ea', 'muted' => '#e2e4e8'],
            'light'    => ['bg' => '#dfddd5', 'text' => '#1c1c1c', 'heading' => '#0a0a0a', 'title' => '#0a0a0a', 'link' => '#111111', 'muted' => '#52524e'],
            'lightest' => ['bg' => '#ffffff', 'text' => '#141414', 'heading' => '#000000', 'title' => '#000000', 'link' => '#000000', 'muted' => '#5c5c5c'],
        ],
    ];
}

function dolphy_control_defaults(): array
{
    $schema = dolphy_control_schema();
    $typo = dolphy_control_typography_schema();
    $colors = dolphy_control_colors_schema();

    $out = [
        'components' => [],
        'effects'    => [],
        'tools'      => ['control-panel' => true],
        'settings'   => [
            'core'       => [],
            'typography' => [
                'font_stack'        => 'system-sans',
                'light_size_offset' => $typo['light_size_offset']['default'],
                'elements'          => [],
            ],
            'colors'     => [
                'palettes' => $colors['defaults'],
            ],
        ],
    ];

    foreach ($schema['core']['settings'] as $key => $meta) {
        $out['settings']['core'][$key] = $meta['default'];
    }
    foreach (['components', 'effects'] as $group) {
        foreach ($schema[$group] as $mod => $mod_meta) {
            $out[$group][$mod] = !empty($mod_meta['default']);
            if (!empty($mod_meta['settings'])) {
                $out['settings'][$mod] = [];
                foreach ($mod_meta['settings'] as $key => $meta) {
                    $out['settings'][$mod][$key] = $meta['default'];
                }
            }
        }
    }
    foreach ($typo['elements'] as $el => $el_meta) {
        $out['settings']['typography']['elements'][$el] = [];
        foreach ($el_meta['fields'] as $key => $meta) {
            $out['settings']['typography']['elements'][$el][$key] = $meta['default'];
        }
    }

    return $out;
}
