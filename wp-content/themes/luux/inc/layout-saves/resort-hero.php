<?php
/**
 * Resort Hero layout — direct postmeta save/read for legacy imported pages.
 * Scalars + media are blocked + custom-saved; CTA link stays unblocked.
 */

defined('ABSPATH') || exit;


/**
 * Turn stored unicode escapes in this layout's copy into the real character.
 */
function luux_resort_hero_fix_text(mixed $value): string {
    if (! is_string($value) || $value === '') {
        return is_string($value) ? $value : '';
    }

    if (function_exists('luux_normalize_legal_typography')) {
        return luux_normalize_legal_typography($value);
    }

    return str_replace(['\\u2192', 'u2192'], '→', $value);
}

/**
 * Decode a known text field. Leave images, IDs, and other values unchanged.
 */
function luux_resort_hero_fix_loaded(string $name, mixed $value): mixed {
    $text_fields = ['eyebrow', 'heading', 'text'];
    if (! is_string($value) || $value === '' || ! in_array($name, $text_fields, true)) {
        return $value;
    }

    return luux_resort_hero_fix_text($value);
}

const LUUX_RESORT_HERO_STASH_META = '_luux_resort_hero_stash';
const LUUX_RESORT_HERO_LAYOUT     = 'resort_hero';

/** @return array<string, array{0: string, 1: string, 2: string}> */
function luux_acf_resort_hero_field_map(): array {
    return [
        'field_luux_resort_hero_eyebrow'           => ['eyebrow', 'field_luux_resort_hero_eyebrow', 'text'],
        'field_luux_resort_hero_heading'           => ['heading', 'field_luux_resort_hero_heading', 'text'],
        'field_luux_resort_hero_text'              => ['text', 'field_luux_resort_hero_text', 'wysiwyg'],
        'field_luux_resort_hero_media_type'        => ['media_type', 'field_luux_resort_hero_media_type', 'text'],
        'field_luux_resort_hero_background_image'  => ['background_image', 'field_luux_resort_hero_background_image', 'image'],
        'field_luux_resort_hero_background_video'  => ['background_video', 'field_luux_resort_hero_background_video', 'file'],
        'field_luux_resort_hero_cta'               => ['cta', 'field_luux_resort_hero_cta', 'link'],
        'field_luux_resort_hero_section_id'        => ['section_id', 'field_luux_resort_hero_section_id', 'text'],
    ];
}

function luux_acf_resort_hero_layout_matches(string $layout): bool {
    return in_array($layout, [LUUX_RESORT_HERO_LAYOUT, 'layout_luux_resort_hero'], true);
}

/** @return list<int> */
function luux_acf_resort_hero_db_row_indices(int $post_id): array {
    $meta = luux_acf_get_page_section_meta($post_id);

    if ($meta === []) {
        return [];
    }

    $indices = [];
    $count   = luux_acf_page_sections_row_count($meta);

    for ($i = 0; $i < $count; $i++) {
        if (luux_acf_resort_hero_layout_matches(luux_page_section_layout_slug($meta, $i))) {
            $indices[] = $i;
        }
    }

    return $indices;
}

function luux_acf_resort_hero_row_layout(int $post_id, int $index): string {
    $meta = luux_acf_get_page_section_meta($post_id);

    if ($meta !== []) {
        return luux_page_section_layout_slug($meta, $index);
    }

    return luux_page_section_layout_slug(
        ['page_sections' => get_post_meta($post_id, 'page_sections', true)],
        $index
    );
}

function luux_acf_resolve_resort_hero_db_index(int $post_id, int $row_index, int $row_nth = 0): int {
    $resolved = luux_find_section_row_index($post_id, LUUX_RESORT_HERO_LAYOUT);

    if ($resolved !== null) {
        return $resolved;
    }

    $db_indices = luux_acf_resort_hero_db_row_indices($post_id);

    if (isset($db_indices[$row_nth])) {
        return $db_indices[$row_nth];
    }

    if (luux_acf_resort_hero_layout_matches(luux_acf_resort_hero_row_layout($post_id, $row_index))) {
        return $row_index;
    }

    return $row_index;
}

/** @return array<string, mixed>|null */
function luux_acf_resort_hero_rest_payload(?array $set = null, bool $reset = false): ?array {
    static $payload = null;

    if ($reset) {
        $payload = null;

        return null;
    }

    if ($set !== null) {
        $payload = $set;
    }

    return $payload;
}

function luux_acf_resort_hero_capture_rest_request(WP_REST_Request $request): void {
    $params = $request->get_json_params();

    if (! is_array($params)) {
        return;
    }

    if (! empty($params['acf']) && is_array($params['acf'])) {
        luux_acf_resort_hero_rest_payload($params['acf']);

        return;
    }

    if (! empty($params['meta']['acf']) && is_array($params['meta']['acf'])) {
        luux_acf_resort_hero_rest_payload($params['meta']['acf']);
    }
}

function luux_acf_resort_hero_attachment_id(mixed $value): int {
    if (is_numeric($value)) {
        return (int) $value;
    }

    if (is_array($value) && ! empty($value['ID'])) {
        return (int) $value['ID'];
    }

    if (is_array($value) && ! empty($value['id'])) {
        return (int) $value['id'];
    }

    return 0;
}

function luux_acf_resort_hero_normalize_link(mixed $value): ?array {
    if (is_string($value) && $value !== '') {
        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            $decoded = maybe_unserialize($value);
        }

        $value = $decoded;
    }

    if (! is_array($value) || empty($value['url'])) {
        return null;
    }

    $title = isset($value['title']) ? (string) $value['title'] : '';
    $title = luux_resort_hero_fix_text($title);

    return [
        'url'    => (string) $value['url'],
        'title'  => $title,
        'target' => isset($value['target']) ? (string) $value['target'] : '',
    ];
}

function luux_acf_resort_hero_row_has_field(array $row, string $field_key, string $name): bool {
    return array_key_exists($field_key, $row)
        || array_key_exists($name, $row)
        || array_key_exists($name . '_json', $row);
}

function luux_acf_resort_hero_row_value(array $row, string $field_key, string $name, string $type): mixed {
    if ($type === 'link') {
        if (array_key_exists($name . '_json', $row)) {
            return luux_acf_resort_hero_normalize_link($row[$name . '_json']);
        }

        if (array_key_exists($field_key, $row)) {
            return luux_acf_resort_hero_normalize_link(wp_unslash($row[$field_key]));
        }

        if (array_key_exists($name, $row)) {
            return luux_acf_resort_hero_normalize_link(wp_unslash($row[$name]));
        }

        return null;
    }

    if (array_key_exists($field_key, $row)) {
        return wp_unslash($row[$field_key]);
    }

    if (array_key_exists($name, $row)) {
        return wp_unslash($row[$name]);
    }

    return null;
}

/** @return list<array{index: int, row: array<string, mixed>}> */
function luux_acf_resort_hero_post_rows_from_acf_array(array $fc): array {
    $rows       = [];
    $form_index = 0;

    foreach ($fc as $key => $row) {
        if (! is_array($row) || empty($row['acf_fc_layout'])) {
            continue;
        }

        if (luux_acf_resort_hero_layout_matches((string) $row['acf_fc_layout'])) {
            $index = $form_index;

            if (is_numeric($key)) {
                $index = (int) $key;
            } elseif (preg_match('/^row-(\d+)$/', (string) $key, $matches)) {
                $index = (int) $matches[1];
            }

            $rows[] = ['index' => $index, 'row' => $row];
        }

        $form_index++;
    }

    return $rows;
}

/**
 * @param array<string, mixed> $data
 * @return list<array{index: int, row: array<string, mixed>}>
 */
function luux_acf_resort_hero_find_rows_in_array(array $data): array {
    $rows = [];

    foreach ($data as $key => $value) {
        if (! is_array($value)) {
            continue;
        }

        if (luux_acf_resort_hero_layout_matches((string) ($value['acf_fc_layout'] ?? ''))) {
            $index  = is_numeric($key) ? (int) $key : count($rows);
            $rows[] = ['index' => $index, 'row' => $value];
            continue;
        }

        if (function_exists('luux_acf_array_is_sequential_list') && luux_acf_array_is_sequential_list($value)) {
            foreach ($value as $child_key => $child) {
                if (! is_array($child)) {
                    continue;
                }

                if (luux_acf_resort_hero_layout_matches((string) ($child['acf_fc_layout'] ?? ''))) {
                    $index  = is_numeric($child_key) ? (int) $child_key : count($rows);
                    $rows[] = ['index' => $index, 'row' => $child];
                }
            }
        }
    }

    return $rows;
}

/** @return list<array{index: int, row: array<string, mixed>}> */
function luux_acf_resort_hero_early_post_rows(): array {
    if (empty($_POST['luux_resort_hero']) || ! is_array($_POST['luux_resort_hero'])) {
        return [];
    }

    $field_map   = luux_acf_resort_hero_field_map();
    $name_to_key = [];

    foreach ($field_map as $key => [$name]) {
        $name_to_key[$name] = $key;
    }

    $rows = [];

    foreach ($_POST['luux_resort_hero'] as $index => $fields) {
        if (! is_array($fields)) {
            continue;
        }

        $row = ['acf_fc_layout' => LUUX_RESORT_HERO_LAYOUT];

        foreach ($fields as $name => $value) {
            if (! is_string($name)) {
                continue;
            }

            $value = wp_unslash($value);

            if (str_ends_with($name, '_json')) {
                $base = substr($name, 0, -5);

                if (! array_key_exists($base, $name_to_key)) {
                    continue;
                }

                $link = luux_acf_resort_hero_normalize_link($value);

                if ($link === null) {
                    continue;
                }

                $row[$name_to_key[$base]] = $link;
                $row[$base]               = $link;
                continue;
            }

            if (! array_key_exists($name, $name_to_key)) {
                continue;
            }

            $type = $field_map[$name_to_key[$name]][2] ?? 'text';

            if (in_array($type, ['image', 'file'], true)) {
                $id = luux_acf_resort_hero_attachment_id($value);

                if ($id > 0) {
                    $row[$name_to_key[$name]] = $id;
                    $row[$name]               = $id;
                }

                continue;
            }

            if ($value === '' || $value === null) {
                continue;
            }

            $row[$name_to_key[$name]] = $value;
            $row[$name]               = $value;
        }

        if (count($row) < 2) {
            continue;
        }

        $rows[] = ['index' => (int) $index, 'row' => $row];
    }

    return $rows;
}

/** @return list<array{index: int, row: array<string, mixed>}> */
function luux_acf_resort_hero_post_rows_from_acf(): array {
    if (empty($_POST['acf']) || ! is_array($_POST['acf'])) {
        return [];
    }

    $fc = $_POST['acf']['field_luux_page_sections'] ?? null;

    if (! is_array($fc)) {
        return luux_acf_resort_hero_find_rows_in_array($_POST['acf']);
    }

    return luux_acf_resort_hero_post_rows_from_acf_array($fc);
}

/** @return list<array{index: int, row: array<string, mixed>}> */
function luux_acf_resort_hero_post_rows_from_payload(array $payload): array {
    if (! empty($payload['field_luux_page_sections']) && is_array($payload['field_luux_page_sections'])) {
        return luux_acf_resort_hero_post_rows_from_acf_array($payload['field_luux_page_sections']);
    }

    return luux_acf_resort_hero_find_rows_in_array($payload);
}

/**
 * @param list<array{index: int, row: array<string, mixed>}> $primary
 * @param list<array{index: int, row: array<string, mixed>}> ...$sources
 * @return list<array{index: int, row: array<string, mixed>}>
 */
function luux_acf_resort_hero_enrich_rows(array $primary, array ...$sources): array {
    foreach ($primary as &$item) {
        if (! is_array($item['row'] ?? null)) {
            continue;
        }

        $has_link = ! empty($item['row']['field_luux_resort_hero_cta']) || ! empty($item['row']['cta']);

        if ($has_link) {
            continue;
        }

        foreach ($sources as $source) {
            foreach ($source as $candidate) {
                $cand = $candidate['row'] ?? [];
                $link = is_array($cand) ? ($cand['field_luux_resort_hero_cta'] ?? $cand['cta'] ?? null) : null;
                $link = luux_acf_resort_hero_normalize_link($link);

                if ($link !== null) {
                    $item['row']['field_luux_resort_hero_cta'] = $link;
                    $item['row']['cta']                        = $link;
                    break 2;
                }
            }
        }
    }
    unset($item);

    return $primary;
}

/** @return list<array{index: int, row: array<string, mixed>}> */
function luux_acf_resort_hero_post_rows_with_indices(): array {
    $early = luux_acf_resort_hero_early_post_rows();
    $acf   = luux_acf_resort_hero_post_rows_from_acf();
    $rest  = [];

    $payload = luux_acf_resort_hero_rest_payload();

    if (is_array($payload) && $payload !== []) {
        $rest = luux_acf_resort_hero_post_rows_from_payload($payload);
    }

    if ($early !== []) {
        return luux_acf_resort_hero_enrich_rows($early, $acf, $rest);
    }

    if ($acf !== []) {
        return luux_acf_resort_hero_enrich_rows($acf, $rest);
    }

    return $rest;
}

/**
 * @param array<string, mixed> $row
 */
function luux_acf_persist_resort_hero_row(int $post_id, int $db_index, array $row): void {
    $prefix    = 'page_sections_' . (int) $db_index . '_';
    $field_map = luux_acf_resort_hero_field_map();

    foreach ($field_map as $field_key => [$name, $ref, $type]) {
        if (! luux_acf_resort_hero_row_has_field($row, $field_key, $name)) {
            continue;
        }

        $value    = luux_acf_resort_hero_row_value($row, $field_key, $name, $type);
        $meta_key = $prefix . $name;

        if ($type === 'link') {
            if (! is_array($value) || empty($value['url'])) {
                continue;
            }

            luux_acf_replace_section_meta($post_id, $meta_key, $value, $ref);
            continue;
        }

        if (in_array($type, ['image', 'file'], true)) {
            $id = luux_acf_resort_hero_attachment_id($value);

            if ($id > 0) {
                luux_acf_replace_section_meta($post_id, $meta_key, $id, $ref);
            } else {
                while (delete_post_meta($post_id, $meta_key)) {
                }
                while (delete_post_meta($post_id, '_' . $meta_key)) {
                }
            }

            continue;
        }

        if ($value === '' || $value === null) {
            continue;
        }

        luux_acf_replace_section_meta($post_id, $meta_key, $value, $ref);
    }

    $media_type = get_post_meta($post_id, $prefix . 'media_type', true) ?: 'image';

    if ($media_type === 'video') {
        delete_post_meta($post_id, $prefix . 'background_image');
        delete_post_meta($post_id, '_' . $prefix . 'background_image');
    } else {
        delete_post_meta($post_id, $prefix . 'background_video');
        delete_post_meta($post_id, '_' . $prefix . 'background_video');
    }
}

/**
 * @param array<string, string> $fields
 */
function luux_acf_stash_resort_hero_row(int $post_id, int $row_index, array $fields): void {
    $stash = get_post_meta($post_id, LUUX_RESORT_HERO_STASH_META, true);

    if (! is_array($stash)) {
        $stash = [];
    }

    $stash[(string) $row_index] = $fields;
    update_post_meta($post_id, LUUX_RESORT_HERO_STASH_META, $stash);
}

function luux_acf_restore_resort_hero_from_stash(int $post_id): void {
    $stash = get_post_meta($post_id, LUUX_RESORT_HERO_STASH_META, true);

    if (! is_array($stash) || $stash === []) {
        return;
    }

    $field_map = luux_acf_resort_hero_field_map();
    $nth       = 0;

    foreach ($stash as $row_key => $fields) {
        if (! is_array($fields) || $fields === []) {
            continue;
        }

        $db_index = luux_acf_resolve_resort_hero_db_index($post_id, (int) $row_key, $nth);
        $row      = ['acf_fc_layout' => LUUX_RESORT_HERO_LAYOUT];

        foreach ($fields as $name => $value) {
            if (! is_string($name) || $value === '' || $value === null) {
                continue;
            }

            foreach ($field_map as $key => [$map_name, $ref, $type]) {
                if ($map_name !== $name && ($map_name . '_json') !== $name) {
                    continue;
                }

                if ($type === 'link') {
                    $link = luux_acf_resort_hero_normalize_link($value);

                    if ($link === null) {
                        continue;
                    }

                    $row[$key]      = $link;
                    $row[$map_name] = $link;
                    continue;
                }

                if ($map_name !== $name) {
                    continue;
                }

                if (in_array($type, ['image', 'file'], true)) {
                    $id = luux_acf_resort_hero_attachment_id($value);

                    if ($id > 0) {
                        $row[$key]  = $id;
                        $row[$name] = $id;
                    }

                    continue;
                }

                $row[$key]  = $value;
                $row[$name] = $value;
            }
        }

        if (count($row) > 1) {
            luux_acf_persist_resort_hero_row($post_id, (int) $db_index, $row);
        }

        $nth++;
    }
}

function luux_acf_persist_resort_hero_from_request(int $post_id): void {
    $post_rows = luux_acf_resort_hero_post_rows_with_indices();

    if ($post_rows === []) {
        return;
    }

    $field_map = luux_acf_resort_hero_field_map();

    foreach ($post_rows as $n => $item) {
        $db_index = luux_acf_resolve_resort_hero_db_index($post_id, (int) ($item['index'] ?? 0), $n);
        $stash    = [];

        foreach ($field_map as $field_key => [$name, $ref, $type]) {
            if (! luux_acf_resort_hero_row_has_field($item['row'], $field_key, $name)) {
                continue;
            }

            $value = luux_acf_resort_hero_row_value($item['row'], $field_key, $name, $type);

            if ($value === null || $value === '') {
                continue;
            }

            if ($type === 'link' && is_array($value)) {
                $stash[$name . '_json'] = wp_json_encode($value);
                continue;
            }

            if (in_array($type, ['image', 'file'], true)) {
                $id = luux_acf_resort_hero_attachment_id($value);

                if ($id > 0) {
                    $stash[$name]            = (string) $id;
                    $item['row'][$field_key] = $id;
                    $item['row'][$name]      = $id;
                }

                continue;
            }

            $stash[$name] = is_scalar($value) ? (string) $value : '';
        }

        if ($stash !== []) {
            luux_acf_stash_resort_hero_row($post_id, (int) $db_index, $stash);
        }

        luux_acf_persist_resort_hero_row($post_id, (int) $db_index, $item['row']);
    }
}

function luux_acf_save_resort_hero_meta(int $post_id): void {
    luux_acf_persist_resort_hero_from_request($post_id);
    luux_acf_restore_resort_hero_from_stash($post_id);
    luux_acf_resort_hero_rest_payload(null, true);
}

function luux_acf_is_resort_hero_meta_name(int $post_id, string $name): bool {
    if (! preg_match('/^page_sections_(\d+)_(.+)$/', $name, $matches)) {
        return false;
    }

    $index  = (int) $matches[1];
    $suffix = $matches[2];

    if (! luux_acf_resort_hero_layout_matches(luux_acf_resort_hero_row_layout($post_id, $index))) {
        return false;
    }

    // CTA link stays unblocked.
    return in_array($suffix, [
        'eyebrow',
        'heading',
        'text',
        'media_type',
        'background_image',
        'background_video',
        'section_id',
    ], true);
}

function luux_acf_ajax_save_resort_hero_fields(): void {
    if (! current_user_can('edit_pages')) {
        wp_send_json_error(['message' => 'Forbidden'], 403);
    }

    check_ajax_referer('luux_resort_hero_save', 'nonce');

    $post_id   = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    $row_index = isset($_POST['row_index']) ? (int) $_POST['row_index'] : -1;
    $row_nth   = isset($_POST['row_nth']) ? (int) $_POST['row_nth'] : 0;
    $fields    = isset($_POST['fields']) && is_array($_POST['fields']) ? wp_unslash($_POST['fields']) : [];

    foreach (['cta_json', 'eyebrow', 'heading', 'text', 'media_type', 'background_image', 'background_video', 'section_id'] as $key) {
        if (isset($_POST[$key]) && is_string($_POST[$key]) && $_POST[$key] !== '') {
            $fields[$key] = wp_unslash($_POST[$key]);
        }
    }

    if ($post_id < 1 || get_post_type($post_id) !== 'page' || $row_index < 0 || $fields === []) {
        wp_send_json_error(['message' => 'Invalid request'], 400);
    }

    if (! current_user_can('edit_post', $post_id)) {
        wp_send_json_error(['message' => 'Forbidden'], 403);
    }

    $db_index  = luux_acf_resolve_resort_hero_db_index($post_id, $row_index, $row_nth);
    $field_map = luux_acf_resort_hero_field_map();
    $row       = ['acf_fc_layout' => LUUX_RESORT_HERO_LAYOUT];
    $stash     = [];

    foreach ($fields as $name => $value) {
        if (! is_string($name) || $value === '' || $value === null) {
            continue;
        }

        if (str_ends_with($name, '_json')) {
            $base = substr($name, 0, -5);
            $link = luux_acf_resort_hero_normalize_link($value);

            if ($link === null) {
                continue;
            }

            $stash[$name] = wp_json_encode($link);

            foreach ($field_map as $key => [$map_name]) {
                if ($map_name !== $base) {
                    continue;
                }

                $row[$key]  = $link;
                $row[$base] = $link;
            }

            continue;
        }

        $stash[$name] = is_scalar($value) ? (string) $value : '';

        foreach ($field_map as $key => [$map_name, $ref, $type]) {
            if ($map_name !== $name) {
                continue;
            }

            if (in_array($type, ['image', 'file'], true)) {
                $id = luux_acf_resort_hero_attachment_id($value);

                if ($id > 0) {
                    $row[$key]    = $id;
                    $row[$name]   = $id;
                    $stash[$name] = (string) $id;
                }

                continue;
            }

            $row[$key]  = $value;
            $row[$name] = $value;
        }
    }

    if ($stash !== []) {
        luux_acf_stash_resort_hero_row($post_id, $db_index, $stash);
    }

    luux_acf_persist_resort_hero_row($post_id, $db_index, $row);

    wp_send_json_success(['row_index' => $db_index]);
}

/**
 * @return array{url: string, title: string, target: string}|null
 */
function luux_resort_hero_cta_from_meta(int $post_id, int $row_index): ?array {
    return luux_acf_resort_hero_normalize_link(luux_read_section_meta($post_id, $row_index, 'cta'));
}

add_filter('acf/pre_update_metadata', function ($check, $post_id, $name, $value, $hidden) {
    if ($hidden || ! is_numeric($post_id) || get_post_type((int) $post_id) !== 'page') {
        return $check;
    }

    if (! is_string($name) || ! luux_acf_is_resort_hero_meta_name((int) $post_id, $name)) {
        return $check;
    }

    return true;
}, 10, 5);

add_filter('acf/load_value', function ($value, $post_id, $field) {
    if (! is_admin() || ! is_array($field)) {
        return $value;
    }

    $name = $field['name'] ?? '';

    if (! in_array($name, [
        'eyebrow',
        'heading',
        'text',
        'media_type',
        'background_image',
        'background_video',
        'cta',
        'section_id',
    ], true)) {
        return $value;
    }

    if (! is_numeric($post_id) || get_post_type((int) $post_id) !== 'page' || ! function_exists('acf_get_loop')) {
        return $value;
    }

    $loop = acf_get_loop('active');

    if (! is_array($loop) || ($loop['selector'] ?? '') !== 'page_sections') {
        return $value;
    }

    $row_index = (int) ($loop['i'] ?? -1);

    if ($row_index < 0) {
        return $value;
    }

    $full_meta = luux_acf_get_page_section_meta((int) $post_id);

    if (! luux_acf_resort_hero_layout_matches(luux_page_section_layout_slug($full_meta, $row_index))) {
        return $value;
    }

    if ($name === 'cta') {
        $link = luux_resort_hero_cta_from_meta((int) $post_id, $row_index);

        if ($link !== null) {
            return $link;
        }

        $stash = get_post_meta((int) $post_id, LUUX_RESORT_HERO_STASH_META, true);

        if (is_array($stash) && isset($stash[(string) $row_index]['cta_json'])) {
            $link = luux_acf_resort_hero_normalize_link($stash[(string) $row_index]['cta_json']);

            if ($link !== null) {
                return $link;
            }
        }

        return $value;
    }

    if (
        function_exists('luux_page_sections_uses_legacy_storage')
        && luux_page_sections_uses_legacy_storage((int) $post_id)
    ) {
        $direct = luux_read_section_meta((int) $post_id, $row_index, $name);

        if ($direct !== null && $direct !== '') {
            if (in_array($name, ['background_image', 'background_video'], true)) {
                return (int) $direct;
            }

            return luux_resort_hero_fix_loaded($name, $direct);
        }
    }

    if ($value !== null && $value !== false && $value !== '') {
        return luux_resort_hero_fix_loaded($name, $value);
    }

    $stash = get_post_meta((int) $post_id, LUUX_RESORT_HERO_STASH_META, true);

    if (is_array($stash) && isset($stash[(string) $row_index][$name]) && $stash[(string) $row_index][$name] !== '') {
        $stashed = $stash[(string) $row_index][$name];

        if (in_array($name, ['background_image', 'background_video'], true)) {
            return (int) $stashed;
        }

        return luux_resort_hero_fix_loaded($name, $stashed);
    }

    $direct = luux_read_section_meta((int) $post_id, $row_index, $name);

    if ($direct === null || $direct === '') {
        return $value;
    }

    if (in_array($name, ['background_image', 'background_video'], true)) {
        return (int) $direct;
    }

    return luux_resort_hero_fix_loaded($name, $direct);
}, 26, 3);

add_filter('rest_pre_insert_page', function ($prepared_post, WP_REST_Request $request) {
    luux_acf_resort_hero_capture_rest_request($request);

    return $prepared_post;
}, 5, 2);

add_filter('rest_pre_update_page', function ($prepared_post, WP_REST_Request $request) {
    luux_acf_resort_hero_capture_rest_request($request);

    return $prepared_post;
}, 5, 2);

add_action('acf/save_post', function ($post_id): void {
    if (! is_numeric($post_id) || get_post_type((int) $post_id) !== 'page') {
        return;
    }

    luux_acf_save_resort_hero_meta((int) $post_id);
}, 99999);

add_action('save_post_page', function (int $post_id): void {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    luux_acf_save_resort_hero_meta($post_id);
}, 99999);

add_action('rest_after_insert_page', function (\WP_Post $post, WP_REST_Request $request): void {
    if ($post->post_type !== 'page') {
        return;
    }

    luux_acf_resort_hero_capture_rest_request($request);
    luux_acf_save_resort_hero_meta((int) $post->ID);
}, 99999, 2);

add_action('wp_ajax_luux_save_resort_hero_fields', 'luux_acf_ajax_save_resort_hero_fields');

add_action('admin_enqueue_scripts', function (string $hook): void {
    if (! in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;

    if (! $screen || $screen->post_type !== 'page') {
        return;
    }

    $path = get_template_directory() . '/assets/js/admin-layout-resort-hero.js';

    if (! is_readable($path)) {
        return;
    }

    wp_enqueue_script(
        'luux-admin-layout-resort-hero',
        get_template_directory_uri() . '/assets/js/admin-layout-resort-hero.js',
        ['jquery', 'acf-input', 'wp-api-fetch', 'wp-data'],
        (string) filemtime($path),
        true
    );

    wp_localize_script('luux-admin-layout-resort-hero', 'luuxLayoutResortHero', [
        'nonce'   => wp_create_nonce('luux_resort_hero_save'),
        'ajaxurl' => admin_url('admin-ajax.php'),
    ]);
});
