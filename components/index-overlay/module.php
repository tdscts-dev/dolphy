<?php
/**
 * Component: Index Overlay - recent essays overlay & rail button.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whether the index overlay applies to this request: list views (blog home, archive, search)
 * whose MAIN query has displayed posts. Static front page gets no overlay.
 * Reads $wp_query->posts directly (no have_posts() mutation).
 */
function dolphy_index_overlay_can_use(): bool
{
    global $wp_query;
    if (!($wp_query instanceof WP_Query)) {
        return false;
    }
    if (is_front_page() && !is_home()) {
        return false; // static front page
    }
    if (!(is_home() || is_archive() || is_search())) {
        return false;
    }
    return !empty($wp_query->posts);
}

/**
 * Index menu entries: the main query's displayed posts, in query order.
 * Empty unless dolphy_index_overlay_can_use().
 */
function dolphy_index_overlay_posts(): array
{
    if (!dolphy_index_overlay_can_use()) {
        return [];
    }
    global $wp_query;
    return array_values(array_filter((array) $wp_query->posts, static fn ($p): bool => $p instanceof WP_Post));
}

/**
 * Href for a menu entry: on the blog home, native pagination URL + #post-ID fragment
 * (matches the id added to the inherited post-template items); elsewhere, the post permalink.
 */
function dolphy_index_overlay_href($post): string
{
    if (is_home()) {
        $paged = max(1, (int) get_query_var('paged'));
        return get_pagenum_link($paged, false) . '#post-' . (int) $post->ID;
    }
    return get_permalink($post);
}

/**
 * Give the inherited main-query post-template items a real id="post-<ID>" so the index
 * fragment links resolve natively. IDs come from the main query; each ID is emitted once per request.
 */
add_filter('render_block_core/post-template', static function (string $block_content, array $parsed_block, $instance = null): string {
    if (!($instance instanceof WP_Block) || !dolphy_index_overlay_can_use()) {
        return $block_content;
    }
    if (empty($instance->context['query']['inherit'])) {
        return $block_content;
    }
    static $used = [];
    $allowed = [];
    foreach (dolphy_index_overlay_posts() as $p) {
        $allowed[(int) $p->ID] = true;
    }

    $tags = new WP_HTML_Tag_Processor($block_content);
    $changed = false;
    while ($tags->next_tag(['tag_name' => 'LI', 'class_name' => 'wp-block-post'])) {
        if ($tags->get_attribute('id') !== null) {
            continue;
        }
        $class = (string) $tags->get_attribute('class');
        if (!preg_match('/(?:^|\s)post-(\d+)(?=\s|$)/', $class, $m)) {
            continue;
        }
        $id = (int) $m[1];
        if (empty($allowed[$id]) || isset($used[$id])) {
            continue;
        }
        $tags->set_attribute('id', 'post-' . $id);
        $used[$id] = true;
        $changed = true;
    }
    return $changed ? $tags->get_updated_html() : $block_content;
}, 10, 3);


dolphy_register_rail_item('index-overlay', 20, static function (): void {
    if (is_singular()) {
        echo '<a id="dolphy-rail-home" class="dolphy-rail-btn dolphy-float-pentalpha" href="' . esc_url(home_url('/')) . '" aria-label="home" title="home"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" fill-rule="nonzero" aria-hidden="true"><polygon points="12,2.2 17.8,20.2 2.5,9.1 21.5,9.1 6.2,20.2"/></svg></a>';
        return;
    }
    if (empty(dolphy_index_overlay_posts())) {
        return;
    }
    ?>
    <button id="dolphy-index-toggle" class="dolphy-rail-btn dolphy-float-pentalpha" type="button" aria-label="index" aria-expanded="false" aria-controls="dolphy-index-overlay" title="index">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" fill-rule="nonzero" aria-hidden="true">
        <polygon points="12,2.2 17.8,20.2 2.5,9.1 21.5,9.1 6.2,20.2"/>
      </svg>
    </button>
    <?php
});

add_action('wp_footer', static function (): void {
    $dolphy_posts = dolphy_index_overlay_posts();
    if (is_singular()) {
        return;
    } // no overlay panel on single posts/pages
    if (empty($dolphy_posts)) {
        return;
    }
    ?>
    <div id="dolphy-index-overlay" class="dolphy-index-overlay" role="dialog" aria-modal="true" aria-label="Index" aria-hidden="true">
      <nav class="dolphy-index-panel" aria-label="Index" tabindex="-1">
        <ul class="dolphy-index-list">
          <?php foreach ($dolphy_posts as $dolphy_post) : ?>
            <?php $post_id = (int) $dolphy_post->ID; ?>
            <li>
              <a href="<?php echo esc_url(dolphy_index_overlay_href($dolphy_post)); ?>" data-post-id="<?php echo esc_attr((string) $post_id); ?>">
                <span class="dolphy-index-title"><?php echo esc_html(get_the_title($dolphy_post)); ?></span>
                <span class="dolphy-index-date"><?php echo esc_html(get_the_date('Y', $dolphy_post)); ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
    <?php
}, 15);
