<?php
/**
 * Layout: travel-style
 */

$label          = luux_sub_field('section_label');
$heading        = luux_sub_field('heading');
$categories     = get_sub_field('categories');
$footer_heading = luux_sub_field('footer_heading');
$cta            = get_sub_field('cta');

$post_id   = get_the_ID();
$row_index = function_exists('luux_section_row_index') ? luux_section_row_index() : -1;

if (
    $post_id
    && $row_index >= 0
    && function_exists('luux_page_sections_uses_legacy_storage')
    && luux_page_sections_uses_legacy_storage($post_id)
) {
    if (function_exists('luux_travel_style_categories_from_meta')) {
        $from_meta = luux_travel_style_categories_from_meta((int) $post_id, $row_index);

        if ($from_meta !== []) {
            $categories = $from_meta;
        }
    }

    if (function_exists('luux_travel_style_cta_from_meta')) {
        $cta_from_meta = luux_travel_style_cta_from_meta((int) $post_id, $row_index);

        if ($cta_from_meta !== null) {
            $cta = $cta_from_meta;
        }
    }
}

$slide_count = is_array($categories) ? count($categories) : 0;

if (function_exists('luux_travel_style_fix_text')) {
    foreach (['label', 'heading', 'footer_heading'] as $luux_text_field) {
        if (isset(${$luux_text_field}) && is_string(${$luux_text_field}) && ${$luux_text_field} !== '') {
            ${$luux_text_field} = luux_travel_style_fix_text(${$luux_text_field});
        }
    }
    if (is_array($categories)) {
        foreach ($categories as &$luux_row) {
            if (! is_array($luux_row)) {
                continue;
            }
            foreach (['title'] as $luux_key) {
                if (! empty($luux_row[$luux_key]) && is_string($luux_row[$luux_key])) {
                    $luux_row[$luux_key] = luux_travel_style_fix_text($luux_row[$luux_key]);
                }
            }
        }
        unset($luux_row);
    }
}
?>

<section class="bg-brand-cream-light section-pad">
    <div class="container-site flex flex-col gap-10 lg:gap-16">
        <?php if ($label || $heading) : ?>
            <div class="section-heading text-left lg:items-center lg:text-center">
                <?php if ($label) : ?>
                    <p class="font-ui font-medium text-body uppercase text-brand-gold-muted"><?php echo esc_html($label); ?></p>
                <?php endif; ?>
                <?php if ($heading) : ?>
                    <h2 class="font-display text-h3 leading-[1.1] text-brand-dark lg:text-h2 lg:leading-none"><?php echo esc_html($heading); ?></h2>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($categories) : ?>
            <div class="travel-carousel flex flex-col gap-6 lg:gap-10" data-travel-carousel>
                <div class="travel-carousel__viewport"
                     tabindex="0"
                     aria-roledescription="carousel"
                     aria-label="<?php esc_attr_e('Travel styles', 'luux'); ?>">
                    <div class="travel-carousel__track">
                        <?php foreach ($categories as $category) : ?>
                            <article class="travel-carousel__slide">
                                <?php if (! empty($category['image'])) : ?>
                                    <div class="travel-carousel__media">
                                        <?php echo wp_get_attachment_image($category['image'], 'medium_large', false, [
                                            'class'   => 'h-full w-full object-cover',
                                            'loading' => 'lazy',
                                        ]); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($category['title'])) : ?>
                                    <h3 class="travel-carousel__title"><?php echo esc_html($category['title']); ?></h3>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($slide_count > 1) : ?>
                    <div class="travel-carousel__dots" role="tablist" aria-label="<?php esc_attr_e('Carousel pagination', 'luux'); ?>">
                        <?php for ($i = 0; $i < $slide_count; $i++) : ?>
                            <button type="button"
                                    class="travel-carousel__dot<?php echo $i === 0 ? ' is-active' : ''; ?>"
                                    role="tab"
                                    aria-label="<?php echo esc_attr(sprintf(__('Go to slide %d', 'luux'), $i + 1)); ?>"
                                    aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"
                                    data-travel-carousel-dot="<?php echo esc_attr((string) $i); ?>">
                            </button>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($footer_heading || ! empty($cta['url'])) : ?>
            <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <?php if ($footer_heading) : ?>
                    <p class="font-display text-h3 text-brand-dark lg:max-w-xl"><?php echo esc_html($footer_heading); ?></p>
                <?php endif; ?>
                <?php if (! empty($cta['url'])) :
                    $cta_title = (function_exists('luux_travel_style_fix_text') ? luux_travel_style_fix_text((string) ($cta['title'] ?? '')) : ((string) ($cta['title'] ?? '')));
                    ?>
                    <a class="link-underline-block link-underline-block--ruled w-full text-brand-dark lg:w-fit"
                       href="<?php echo esc_url($cta['url']); ?>"
                       <?php echo ! empty($cta['target']) ? 'target="_blank" rel="noopener"' : ''; ?>>
                        <?php echo esc_html($cta_title); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
