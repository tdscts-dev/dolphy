<?php
/**
 * Component: About Link — Dot / (i) toggle button linking between home and /about/.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Returns the published, public, unprotected top-level About page. */
function dolphy_about_link_find_page(): ?WP_Post
{
    $pages = get_posts([
        'post_type'        => 'page',
        'name'             => 'about',
        'post_parent'      => 0,
        'post_status'      => 'publish',
        'has_password'     => false,
        'posts_per_page'   => 1,
        'suppress_filters' => false,
    ]);

    $page = $pages[0] ?? null;
    return $page instanceof WP_Post && $page->post_password === '' && is_post_publicly_viewable($page)
        ? $page
        : null;
}

dolphy_register_rail_item('about-link', 30, static function (): void {
    $about_page = dolphy_about_link_find_page();
    // No resolvable About page: render nothing instead of a broken /about/ link.
    if ($about_page === null) {
        return;
    }

    $is_about = is_page($about_page->ID);
    $about_href = $is_about ? home_url('/') : get_permalink($about_page);
    if (!$about_href) {
        return;
    }
    $about_title = $is_about ? 'home' : 'about';
    $about_class = $is_about ? 'dolphy-rail-btn dolphy-float-about is-about-page' : 'dolphy-rail-btn dolphy-float-about';
    $show_active_icon = (bool) dolphy_setting('about-link', 'show_active_icon', true);
    ?>
    <a href="<?php echo esc_url($about_href); ?>" class="<?php echo esc_attr($about_class); ?>" aria-label="<?php echo esc_attr($about_title); ?>" title="<?php echo esc_attr($about_title); ?>">
      <?php if ($is_about && $show_active_icon) : ?>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="12" y1="10.5" x2="12" y2="18"/>
          <circle cx="12" cy="6.5" r="0.9" fill="currentColor"/>
        </svg>
      <?php else : ?>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
          <circle cx="12" cy="12" r="2.2"/>
        </svg>
      <?php endif; ?>
    </a>
    <?php
});
