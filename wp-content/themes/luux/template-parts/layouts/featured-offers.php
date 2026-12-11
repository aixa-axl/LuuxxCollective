<?php
/**
 * Layout: featured-offers
 */

$label   = luux_sub_field('section_label');
$heading = luux_sub_field('heading');
$intro   = luux_sub_field('intro');
$offers  = get_sub_field('offers');

$post_id   = get_the_ID();
$row_index = function_exists('luux_section_row_index') ? luux_section_row_index() : -1;

if (
    $post_id
    && $row_index >= 0
    && function_exists('luux_page_sections_uses_legacy_storage')
    && luux_page_sections_uses_legacy_storage($post_id)
    && function_exists('luux_featured_offers_offers_from_meta')
) {
    $from_meta = luux_featured_offers_offers_from_meta((int) $post_id, $row_index);

    if ($from_meta !== []) {
        $offers = $from_meta;
    }
}

if (function_exists('luux_featured_offers_fix_text')) {
    foreach (['label', 'heading', 'intro'] as $luux_text_field) {
        if (isset(${$luux_text_field}) && is_string(${$luux_text_field}) && ${$luux_text_field} !== '') {
            ${$luux_text_field} = luux_featured_offers_fix_text(${$luux_text_field});
        }
    }
    if (is_array($offers)) {
        foreach ($offers as &$luux_row) {
            if (! is_array($luux_row)) {
                continue;
            }
            foreach (['title', 'description', 'price'] as $luux_key) {
                if (! empty($luux_row[$luux_key]) && is_string($luux_row[$luux_key])) {
                    $luux_row[$luux_key] = luux_featured_offers_fix_text($luux_row[$luux_key]);
                }
            }
            if (! empty($luux_row['link']['title']) && is_string($luux_row['link']['title'])) {
                $luux_row['link']['title'] = luux_featured_offers_fix_text($luux_row['link']['title']);
            }
        }
        unset($luux_row);
    }
}
?>

<section class="section-pad">
    <div class="container-site flex flex-col gap-10 lg:gap-16">
        <?php if ($label || $heading || $intro) : ?>
            <div class="section-heading max-w-[40rem]">
                <?php if ($label) : ?>
                    <p class="font-ui font-medium text-body uppercase text-brand-gold"><?php echo esc_html($label); ?></p>
                <?php endif; ?>
                <?php if ($heading) : ?>
                    <h2 class="font-display text-h3 leading-[1.1] text-brand-primary lg:text-h2 lg:leading-none"><?php echo esc_html($heading); ?></h2>
                <?php endif; ?>
                <?php if ($intro) : ?>
                    <p class="font-body text-body text-brand-primary-muted"><?php echo esc_html($intro); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($offers) : ?>
            <div class="flex flex-col gap-12 lg:grid lg:grid-cols-3 lg:gap-8">
                <?php foreach ($offers as $offer) : ?>
                    <?php
                    $price = (string) ($offer['price'] ?? '');
                    $price = (function_exists('luux_featured_offers_fix_text') ? luux_featured_offers_fix_text($price) : ($price));
                    ?>
                    <article class="flex h-full flex-col gap-4 lg:gap-6">
                        <?php if (! empty($offer['image'])) : ?>
                            <div class="relative h-60 overflow-hidden rounded bg-brand-cream-light lg:aspect-[405/505] lg:h-auto">
                                <?php echo wp_get_attachment_image($offer['image'], 'large', false, [
                                    'class'   => 'h-full w-full object-cover',
                                    'loading' => 'lazy',
                                ]); ?>
                            </div>
                        <?php endif; ?>

                        <div class="flex flex-1 flex-col gap-2 lg:gap-3">
                            <?php if (! empty($offer['title'])) : ?>
                                <h3 class="font-display text-quote text-brand-primary lg:text-h3"><?php echo esc_html($offer['title']); ?></h3>
                            <?php endif; ?>
                            <?php if (! empty($offer['description'])) : ?>
                                <p class="font-body text-body text-brand-primary-muted"><?php echo esc_html($offer['description']); ?></p>
                            <?php endif; ?>
                            <div class="mt-auto flex flex-row flex-nowrap items-end justify-between gap-3 pt-2 lg:gap-4 lg:pt-0">
                                <?php if ($price !== '') : ?>
                                    <p class="whitespace-nowrap font-body text-body text-brand-primary"><?php echo esc_html($price); ?></p>
                                <?php endif; ?>
                                <?php if (! empty($offer['link']['url'])) :
                                    $link_title = (string) ($offer['link']['title'] ?? '');
                                    $link_title = (function_exists('luux_featured_offers_fix_text') ? luux_featured_offers_fix_text($link_title) : ($link_title));
                                    if ($link_title === '') {
                                        $link_title = __('Discover This Offer →', 'luux');
                                    }
                                    ?>
                                    <a class="shrink-0 whitespace-nowrap text-brand-gold"
                                       href="<?php echo esc_url($offer['link']['url']); ?>"
                                       <?php echo ! empty($offer['link']['target']) ? 'target="_blank" rel="noopener"' : ''; ?>>
                                        <?php echo esc_html($link_title); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
