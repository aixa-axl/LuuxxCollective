<?php
/**
 * Layout: usps
 */

$label            = luux_sub_field('section_label');
$heading          = luux_sub_field('heading');
$items            = get_sub_field('items');
$light_background = luux_sub_field('light_background');
$section_id       = luux_sub_field('section_id');

$post_id   = get_the_ID();
$row_index = function_exists('luux_section_row_index') ? luux_section_row_index() : -1;

if (
    $post_id
    && $row_index >= 0
    && function_exists('luux_page_sections_uses_legacy_storage')
    && luux_page_sections_uses_legacy_storage($post_id)
    && function_exists('luux_usps_items_from_meta')
) {
    $from_meta = luux_usps_items_from_meta((int) $post_id, $row_index);

    if ($from_meta !== []) {
        $items = $from_meta;
    }
}

$bg_class = $light_background ? 'bg-brand-white' : 'bg-brand-cream-light';

if (function_exists('luux_usps_fix_text')) {
    foreach (['label', 'heading'] as $luux_text_field) {
        if (isset(${$luux_text_field}) && is_string(${$luux_text_field}) && ${$luux_text_field} !== '') {
            ${$luux_text_field} = luux_usps_fix_text(${$luux_text_field});
        }
    }
    if (is_array($items)) {
        foreach ($items as &$luux_row) {
            if (! is_array($luux_row)) {
                continue;
            }
            foreach (['title', 'description'] as $luux_key) {
                if (! empty($luux_row[$luux_key]) && is_string($luux_row[$luux_key])) {
                    $luux_row[$luux_key] = luux_usps_fix_text($luux_row[$luux_key]);
                }
            }
        }
        unset($luux_row);
    }
}
?>

<section<?php echo $section_id ? ' id="' . esc_attr($section_id) . '"' : ''; ?> class="<?php echo esc_attr($bg_class); ?> section-pad">
    <div class="container-site flex flex-col gap-10 xl:flex-row xl:gap-32">
        <?php if ($label || $heading) : ?>
            <div class="section-heading shrink-0 lg:gap-6 xl:max-w-sm">
                <?php if ($label) : ?>
                    <p class="font-ui font-medium text-body uppercase text-brand-gold"><?php echo esc_html($label); ?></p>
                <?php endif; ?>
                <?php if ($heading) : ?>
                    <h2 class="font-display text-h3 leading-[1.1] text-brand-dark lg:text-h2 lg:leading-none"><?php echo esc_html($heading); ?></h2>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($items) : ?>
            <div class="flex flex-1 flex-col gap-8 lg:grid lg:grid-cols-2 lg:gap-8 xl:pt-10">
                <?php foreach ($items as $item) : ?>
                    <article class="flex flex-col gap-4 lg:items-center lg:gap-6 lg:text-center">
                        <?php if (! empty($item['icon'])) : ?>
                            <div class="size-8 lg:size-10">
                                <?php echo wp_get_attachment_image($item['icon'], 'thumbnail', false, [
                                    'class' => 'h-full w-full object-contain',
                                ]); ?>
                            </div>
                        <?php endif; ?>
                        <div class="flex flex-col gap-2">
                            <?php if (! empty($item['title'])) : ?>
                                <h3 class="font-display text-body-lg text-brand-dark lg:text-h3"><?php echo esc_html($item['title']); ?></h3>
                            <?php endif; ?>
                            <?php if (! empty($item['description'])) : ?>
                                <p class="font-body text-body-sm text-brand-gold-muted"><?php echo esc_html($item['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
