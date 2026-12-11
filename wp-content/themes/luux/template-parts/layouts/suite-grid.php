<?php
/**
 * Layout: suite-grid
 */

$section_label = luux_sub_field('section_label');
$heading       = luux_sub_field('heading');
$filter_label  = luux_sub_field('filter_label');
$categories    = get_sub_field('categories');
$suites        = get_sub_field('suites');
$section_id    = luux_sub_field('section_id');

$post_id   = get_the_ID();
$row_index = function_exists('luux_section_row_index') ? luux_section_row_index() : -1;

if (
    $post_id
    && $row_index >= 0
    && function_exists('luux_page_sections_uses_legacy_storage')
    && luux_page_sections_uses_legacy_storage($post_id)
) {
    if (function_exists('luux_suite_grid_categories_from_meta')) {
        $categories_from_meta = luux_suite_grid_categories_from_meta((int) $post_id, $row_index);

        if ($categories_from_meta !== []) {
            $categories = $categories_from_meta;
        }
    }

    if (function_exists('luux_suite_grid_suites_from_meta')) {
        $suites_from_meta = luux_suite_grid_suites_from_meta((int) $post_id, $row_index);

        if ($suites_from_meta !== []) {
            $suites = $suites_from_meta;
        }
    }
}

if (! $suites) {
    return;
}

foreach ($suites as &$suite) {
    if (! is_array($suite)) {
        continue;
    }

    foreach (['hotel_label', 'title', 'description'] as $field) {
        if (! empty($suite[$field]) && is_string($suite[$field]) && function_exists('luux_suite_grid_fix_text')) {
            $suite[$field] = luux_suite_grid_fix_text($suite[$field]);
        }
    }

    if (! empty($suite['link']['title']) && function_exists('luux_suite_grid_fix_text')) {
        $suite['link']['title'] = luux_suite_grid_fix_text((string) $suite['link']['title']);
    }
}
unset($suite);

if (function_exists('luux_suite_grid_fix_text')) {
    foreach (['section_label', 'heading', 'filter_label'] as $field) {
        if (! empty(${$field}) && is_string(${$field})) {
            ${$field} = luux_suite_grid_fix_text(${$field});
        }
    }

    if (is_array($categories)) {
        foreach ($categories as &$category) {
            if (is_array($category) && ! empty($category['name']) && is_string($category['name'])) {
                $category['name'] = luux_suite_grid_fix_text($category['name']);
            }
        }
        unset($category);
    }
}

if (is_string($filter_label) && strcasecmp(trim($filter_label), 'Filter by location') === 0) {
    $filter_label = __('Filter', 'luux');
}
?>

<section<?php echo $section_id ? ' id="' . esc_attr($section_id) . '"' : ''; ?> class="suite-grid section-pad" data-suite-grid>
    <div class="container-site flex flex-col gap-10 lg:gap-12">
        <div class="suite-grid__header">
            <div class="flex flex-col gap-3">
                <?php if ($section_label) : ?>
                    <p class="font-body text-body uppercase text-brand-gold"><?php echo esc_html($section_label); ?></p>
                <?php endif; ?>
                <?php if ($heading) : ?>
                    <h2 class="font-display text-h3 text-brand-dark lg:text-h2"><?php echo esc_html($heading); ?></h2>
                <?php endif; ?>
                <?php if ($categories && count($categories) > 1) : ?>
                <div class="suite-grid__filters">
                    <?php if ($filter_label) : ?>
                        <p class="suite-grid__filter-label font-body text-body-lg text-brand-dark"><?php echo esc_html($filter_label); ?></p>
                    <?php endif; ?>
                    <div class="suite-grid__pills" role="tablist">
                        <?php foreach ($categories as $cat) :
                            if (empty($cat['name'])) continue;
                            $slug = sanitize_title($cat['name']);
                            ?>
                            <button type="button"
                                    class="suite-grid__pill"
                                    role="tab"
                                    aria-selected="false"
                                    data-suite-filter-trigger="<?php echo esc_attr($slug); ?>">
                                <?php echo esc_html($cat['name']); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            </div> 
        </div>

        <div class="suite-grid__carousel"
             tabindex="0"
             aria-roledescription="carousel"
             aria-label="<?php esc_attr_e('Suites', 'luux'); ?>">
            <div class="suite-grid__viewport">
                <div class="suite-grid__track">
                    <?php foreach ($suites as $index => $suite) :
                        $cat_slug = ! empty($suite['category']) ? sanitize_title($suite['category']) : '';
                        // Default view should stagger cards: medium, large, then normal (none),
                        // repeated. Filtered view removes the stagger via `.suite-grid--filtered`.
                        $cycle = $index % 3;
                        $offset = $cycle === 0 ? 'medium' : ($cycle === 1 ? 'large' : 'none');
                        ?>
                        <article class="suite-grid__card suite-grid__card--offset-<?php echo esc_attr($offset); ?>"
                                 data-suite-category="<?php echo esc_attr($cat_slug); ?>"
                                 data-suite-index="<?php echo esc_attr((string) $index); ?>">
                            <?php if (! empty($suite['image'])) : ?>
                                <div class="suite-grid__media">
                                    <?php echo wp_get_attachment_image($suite['image'], 'large', false, [
                                        'class'   => 'h-full w-full object-cover',
                                        'loading' => 'lazy',
                                    ]); ?>
                                </div>
                            <?php endif; ?>
                            <div class="suite-grid__body">
                                <?php if (! empty($suite['hotel_label'])) : ?>
                                    <p class="font-body text-body uppercase text-brand-gold-muted"><?php echo esc_html($suite['hotel_label']); ?></p>
                                <?php endif; ?>
                                <?php if (! empty($suite['title'])) : ?>
                                    <h3 class="font-display text-h3 text-brand-dark"><?php echo esc_html($suite['title']); ?></h3>
                                <?php endif; ?>
                                <?php if (! empty($suite['description'])) : ?>
                                    <p class="font-body text-body text-brand-gold-muted"><?php echo esc_html($suite['description']); ?></p>
                                <?php endif; ?>
                                <?php if (! empty($suite['link']['url'])) : ?>
                                    <a class="suite-grid__link font-ui font-medium text-body text-brand-dark"
                                       href="<?php echo esc_url($suite['link']['url']); ?>"
                                       <?php echo ! empty($suite['link']['target']) ? 'target="_blank" rel="noopener"' : ''; ?>>
                                        <?php echo esc_html($suite['link']['title']); ?>

                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="suite-grid__dots" role="tablist" aria-label="<?php esc_attr_e('Carousel pagination', 'luux'); ?>" hidden></div>
        </div>

        <div class="suite-grid__overflow" data-suite-overflow hidden></div>
    </div>
</section>
