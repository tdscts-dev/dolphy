<?php
/**
 * Component: Typography — registers the "Footnote" block style in the Block Editor.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', static function (): void {
    if (!function_exists('register_block_style')) {
        return;
    }

    $style_args = [
        'name'         => 'dolphy-footnote',
        'label'        => 'Footnote',
        'inline_style' => '.editor-styles-wrapper .is-style-dolphy-footnote, .editor-styles-wrapper .is-style-dolphy-footnote p { font-size: 0.88em; line-height: 1.55; opacity: 0.82; }',
    ];

    register_block_style('core/paragraph', $style_args);
    register_block_style('core/group', $style_args);
});
