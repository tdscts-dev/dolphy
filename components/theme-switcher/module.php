<?php
/**
 * Component: Theme Switcher — 4-stage luminance modes (darkest/dark/light/lightest) + glasses rail button.
 */

if (!defined('ABSPATH')) {
    exit;
}

$default_theme = (string) dolphy_setting('theme-switcher', 'default_theme', 'dark');
if (!in_array($default_theme, ['darkest', 'dark', 'light', 'lightest'], true)) {
    $default_theme = 'dark';
}

dolphy_register_js_config('themeSwitcher', [
    'defaultTheme' => $default_theme,
    'labels'       => [
        'darkest'  => (string) dolphy_setting('theme-switcher', 'label_darkest', 'not everything is dark'),
        'dark'     => (string) dolphy_setting('theme-switcher', 'label_dark', 'could be brighter'),
        'light'    => (string) dolphy_setting('theme-switcher', 'label_light', 'hit the lights'),
        'lightest' => (string) dolphy_setting('theme-switcher', 'label_lightest', 'do you have a light'),
    ],
]);

/* Apply saved 4-stage theme preference before first paint (zero flash) */
add_action('wp_head', static function () use ($default_theme): void {
    $safe_default = esc_js($default_theme);
    /* Control preview: never read the public visitor's saved theme; always start in the configured mode. */
    $is_preview = function_exists('dolphy_is_control_preview') && dolphy_is_control_preview();
    if ($is_preview) {
        echo "<script>(function(){try{document.documentElement.setAttribute('data-theme','{$safe_default}');}catch(e){}})();</script>\n";
        return;
    }
    echo "<script>(function(){try{var t=localStorage.getItem('dolphy-theme');if(t==='darkest'||t==='dark'||t==='light'||t==='lightest'){document.documentElement.setAttribute('data-theme',t);}else{document.documentElement.setAttribute('data-theme','{$safe_default}');}}catch(e){}})();</script>\n";
}, 1);

dolphy_register_rail_item('theme-switcher', 10, static function (): void {
    $label = (string) dolphy_setting('theme-switcher', 'label_dark', 'could be brighter');
    ?>
    <button id="dolphy-theme-toggle" class="dolphy-rail-btn dolphy-float-toggle" type="button" aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>">
      <svg class="dolphy-icon dolphy-icon-glasses" viewBox="0 0 36 16" width="26" height="12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1.5 6h3M31.5 6h3"/>
        <path class="dolphy-lens" d="M4.5 5.2h11v2.3c0 3-2.2 5-5.5 5s-5.5-2-5.5-5V5.2z"/>
        <path class="dolphy-lens" d="M20.5 5.2h11v2.3c0 3-2.2 5-5.5 5s-5.5-2-5.5-5V5.2z"/>
        <path d="M15.5 6.2c1-1.2 4-1.2 5 0"/>
      </svg>
      <svg class="dolphy-icon dolphy-icon-sunglasses" viewBox="0 0 36 16" width="26" height="12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1.5 5.2h3M31.5 5.2h3"/>
        <path d="M4.5 4.2h11v4c0 2.8-2.2 4.8-5.5 4.8S4.5 11 4.5 8.2v-4z" fill="currentColor"/>
        <path d="M20.5 4.2h11v4c0 2.8-2.2 4.8-5.5 4.8s-5.5-2-5.5-4.8v-4z" fill="currentColor"/>
        <path d="M15.5 6c1-1 4-1 5 0"/>
      </svg>
    </button>
    <?php
});
