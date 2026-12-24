<?php
/**
 * Plugin Name: DPG MyHome Importer
 * Description: Imports DPG property listings into MyHome listing posts, including structured fields and image galleries.
 * Version: 0.6.3
 * Author: PropertyDesk
 * License: GPL-2.0-or-later
 * Text Domain: dpg-myhome-importer
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/class-dpg-catalogue.php';

final class DPG_MyHome_Importer {
    const VERSION = '0.6.3';
    const POST_TYPE = 'myhome_listing';
    const META_REFERENCE = '_dpg_listing_reference';
    const META_SOURCE_URL = '_dpg_source_url';
    const REST_NAMESPACE = 'dpg-myhome/v1';

    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));
    }

    public function admin_menu() {
        add_menu_page(
            __('DPG Importer', 'dpg-myhome-importer'),
            __('DPG Importer', 'dpg-myhome-importer'),
            'manage_options',
            'dpg-myhome-importer',
            array($this, 'render_admin'),
            'dashicons-admin-home',
            58
        );
    }

    public function admin_assets($hook) {
        if ('toplevel_page_dpg-myhome-importer' !== $hook) {
            return;
        }
        wp_enqueue_script('jquery');
        wp_register_style('dpg-myhome-admin', false, array(), self::VERSION);
        wp_enqueue_style('dpg-myhome-admin');
        wp_add_inline_style('dpg-myhome-admin', '.dpg-wrap{max-width:1050px}.dpg-wrap textarea{width:100%;min-height:320px;font-family:monospace}.dpg-result{white-space:pre-wrap;background:#fff;border:1px solid #ccd0d4;padding:12px;max-height:360px;overflow:auto}.dpg-help{color:#646970}');
    }

    public function render_admin() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap dpg-wrap">
            <h1><?php esc_html_e('DPG MyHome Importer', 'dpg-myhome-importer'); ?></h1>
            <p><?php esc_html_e('Paste a JSON object containing a listings array. Existing listings are matched by DPG reference and updated; no listings are deleted.', 'dpg-myhome-importer'); ?></p>
            <p class="dpg-help"><?php esc_html_e('Images are downloaded into the WordPress Media Library and attached to the MyHome gallery. Matching DPG references are updated; nothing is deleted.', 'dpg-myhome-importer'); ?></p>
            <h2><?php esc_html_e('Import DPG agent catalogue', 'dpg-myhome-importer'); ?></h2>
            <p><?php esc_html_e('Fetch every page for agent 18431, visit each property page and import its details and gallery.', 'dpg-myhome-importer'); ?></p>
            <p><button type="button" class="button" id="dpg-myhome-inspect">Inspect MyHome configuration</button>
            <button type="button" class="button" id="dpg-catalogue-preview">Preview catalogue (no import)</button>
            <button type="button" class="button button-primary" id="dpg-catalogue-import">Import all DPG listings</button></p>
            <div id="dpg-catalogue-result" class="dpg-result" aria-live="polite" hidden></div>
            <hr><h2><?php esc_html_e('Manual JSON import', 'dpg-myhome-importer'); ?></h2>
            <textarea id="dpg-import-json" spellcheck="false" placeholder='{"listings":[{"reference":"515695","title":"123Ha Farm For Sale in Levubu","url":"https://www.dpgprop.co.za/results/agricultural/for-sale/louis-trichardt/levubu/farm/515695/","description":"Full original description...","images":["https://example.com/image.jpg"]}]}'></textarea>
            <p><button type="button" class="button button-primary" id="dpg-import-run"><?php esc_html_e('Import listings', 'dpg-myhome-importer'); ?></button></p>
            <div id="dpg-import-result" class="dpg-result" aria-live="polite" hidden></div>
            <script>
            jQuery(function($){
                $('#dpg-myhome-inspect').on('click', function(){
                var button = $(this), output = $('#dpg-catalogue-result');
                button.prop('disabled', true).text('Inspecting…');
                $.ajax({
                    url: <?php echo wp_json_encode(rest_url(self::REST_NAMESPACE . '/myhome-inspect')); ?>,
                    method: 'GET',
                    beforeSend: function(xhr){ xhr.setRequestHeader('X-WP-Nonce', <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>); }
                }).done(function(response){ output.prop('hidden', false).text(JSON.stringify(response, null, 2)); })
                  .fail(function(xhr){ output.prop('hidden', false).text(xhr.responseText || 'MyHome inspection failed.'); })
                  .always(function(){ button.prop('disabled', false).text('Inspect MyHome configuration'); });
            });
            function runCatalogue(dryRun) {
                var button = dryRun ? $('#dpg-catalogue-preview') : $('#dpg-catalogue-import');
                var output = $('#dpg-catalogue-result');
                button.prop('disabled', true);
                output.prop('hidden', false).text('Discovering DPG catalogue pages…');
                $.ajax({
                    url: <?php echo wp_json_encode(rest_url(self::REST_NAMESPACE . '/catalogue-discover')); ?>,
                    method: 'GET',
                    beforeSend: function(xhr){ xhr.setRequestHeader('X-WP-Nonce', <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>); }
                }).done(function(discovery){
                    var urls = discovery.urls || [];
                    if (dryRun) {
                        $.ajax({
                            url: <?php echo wp_json_encode(rest_url(self::REST_NAMESPACE . '/catalogue-batch')); ?>,
                            method: 'POST', contentType: 'application/json',
                            data: JSON.stringify({urls: urls.slice(0, 5), dry_run: true}),
                            beforeSend: function(xhr){ xhr.setRequestHeader('X-WP-Nonce', <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>); }
                        }).done(function(sample){
                            output.text(JSON.stringify({catalogue_count: urls.length, preview_batch: sample}, null, 2));
                        }).fail(function(xhr){ output.text(xhr.responseText || 'Preview failed.'); })
                          .always(function(){ button.prop('disabled', false).text('Preview catalogue (no import)'); });
                        return;
                    }
                    var summary = {catalogue_count: urls.length, processed: 0, created: 0, updated: 0, failed: 0, batches: []};
                    function nextBatch(offset) {
                        if (offset >= urls.length) {
                            output.text(JSON.stringify(summary, null, 2));
                            button.prop('disabled', false).text('Import all DPG listings');
                            return;
                        }
                        var batch = urls.slice(offset, offset + 5);
                        output.text('Importing listings ' + (offset + 1) + '–' + (offset + batch.length) + ' of ' + urls.length + '…');
                        $.ajax({
                            url: <?php echo wp_json_encode(rest_url(self::REST_NAMESPACE . '/catalogue-batch')); ?>,
                            method: 'POST', contentType: 'application/json',
                            data: JSON.stringify({urls: batch, dry_run: false}),
                            beforeSend: function(xhr){ xhr.setRequestHeader('X-WP-Nonce', <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>); }
                        }).done(function(result){
                            summary.processed += batch.length;
                            (result.errors || []).forEach(function(error){ summary.failed++; });
                            var imported = result.import && result.import.results ? result.import.results : [];
                            imported.forEach(function(item){
                                if (item.status === 'success') {
                                    if (item.action === 'created') summary.created++;
                                    else summary.updated++;
                                } else summary.failed++;
                            });
                            summary.batches.push({from: offset + 1, count: batch.length, result: result});
                            nextBatch(offset + batch.length);
                        }).fail(function(xhr){
                            summary.failed += batch.length;
                            summary.batches.push({from: offset + 1, count: batch.length, error: xhr.responseText || 'Request failed'});
                            output.text(JSON.stringify(summary, null, 2));
                            button.prop('disabled', false).text('Retry catalogue import');
                        });
                    }
                    if (!urls.length) {
                        output.text('No listing URLs were discovered.');
                        button.prop('disabled', false).text('Import all DPG listings');
                    } else nextBatch(0);
                }).fail(function(xhr){
                    output.text(xhr.responseText || 'Could not discover the DPG catalogue.');
                    button.prop('disabled', false).text(dryRun ? 'Preview catalogue (no import)' : 'Import all DPG listings');
                });
            }
            $('#dpg-catalogue-preview').on('click', function(){ runCatalogue(true); });
            $('#dpg-catalogue-import').on('click', function(){
                if (window.confirm('Import or update all listings currently assigned to DPG agent 18431? No listings will be deleted.')) runCatalogue(false);
            });
            $('#dpg-import-run').on('click', function(){
                    var button = $(this), output = $('#dpg-import-result'), raw = $('#dpg-import-json').val();
                    var payload;
                    try { payload = JSON.parse(raw); } catch(e) { output.prop('hidden', false).text('Invalid JSON: ' + e.message); return; }
                    button.prop('disabled', true).text('Importing…');
                    $.ajax({
                        url: <?php echo wp_json_encode(rest_url(self::REST_NAMESPACE . '/import')); ?>,
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify(payload),
                        beforeSend: function(xhr){ xhr.setRequestHeader('X-WP-Nonce', <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>); }
                    }).done(function(response){ output.prop('hidden', false).text(JSON.stringify(response, null, 2)); })
                      .fail(function(xhr){ output.prop('hidden', false).text(xhr.responseText || 'Import failed.'); })
                      .always(function(){ button.prop('disabled', false).text('Import listings'); });
                });
            });
            </script>
        </div>
        <?php
    }

    public function myhome_inspect() {
        global $wpdb;
        $meta_keys = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT pm.meta_key FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE p.post_type = %s AND p.post_status IN ('publish','draft','pending','private','trash')
             ORDER BY pm.meta_key LIMIT 250",
            self::POST_TYPE
        ));
        $option_names = $wpdb->get_col(
            "SELECT option_name FROM {$wpdb->options}
             WHERE option_name LIKE '%myhome%' OR option_name LIKE '%tdf%'
             ORDER BY option_name LIMIT 100"
        );
        $taxonomies = array();
        foreach (get_object_taxonomies(self::POST_TYPE, 'objects') as $taxonomy) {
            $taxonomies[] = array('name' => $taxonomy->name, 'label' => $taxonomy->label);
        }

        // Include a small, read-only sample of existing MyHome field values.
        // This lets us map the real field IDs without guessing or changing posts.
        $status_counts = array();
        foreach (array('publish', 'draft', 'pending', 'private', 'future', 'trash') as $status_name) {
            $status_counts[$status_name] = (int) wp_count_posts(self::POST_TYPE)->{$status_name};
        }

        // Include trash in the read-only sample. Existing test listings may
        // have been moved there, and their price/gallery metadata is still
        // useful to diagnose; this query never restores or updates them.
        $sample_posts = get_posts(array(
            'post_type' => self::POST_TYPE,
            'post_status' => array('publish', 'draft', 'pending', 'private', 'future', 'trash'),
            'numberposts' => 5,
            'orderby' => 'date',
            'order' => 'DESC',
            'suppress_filters' => true,
        ));
        $sample_listings = array();
        foreach ($sample_posts as $sample_post) {
            $raw_meta = get_post_meta($sample_post->ID);
            $myhome_meta = array();
            foreach ($raw_meta as $key => $values) {
                if (0 !== strpos($key, 'myhome_')) {
                    continue;
                }
                $value = isset($values[0]) ? maybe_unserialize($values[0]) : '';
                $myhome_meta[$key] = $this->diagnostic_value($value);
            }

            // Compare the exact DPG source price saved by the importer with the
            // native MyHome price value; do not rely only on the rendered UI.
            $source_payload = get_post_meta($sample_post->ID, '_dpg_source_payload', true);
            if (!is_array($source_payload)) {
                $source_payload = array();
            }
            $raw_source_price = get_post_meta($sample_post->ID, '_pd_dpg_price', true);
            if ('' === (string) $raw_source_price && isset($source_payload['price'])) {
                $raw_source_price = $source_payload['price'];
            }
            $expected_price = $this->numeric_value($raw_source_price);
            $native_price = get_post_meta($sample_post->ID, 'myhome_130_myhome_13', true);
            $expected_price_decimal = '' !== $expected_price ? number_format((float) $expected_price, 2, '.', '') : '';
            $native_price_decimal = is_numeric($native_price) ? number_format((float) $native_price, 2, '.', '') : '';

            // Verify that the native gallery IDs really resolve to image
            // attachments and inspect a small sample of the actual files.
            $gallery_ids = get_post_meta($sample_post->ID, 'myhome_145', true);
            $gallery_ids = is_array($gallery_ids) ? array_values(array_filter(array_map('intval', $gallery_ids))) : array();
            $gallery_source_urls = get_post_meta($sample_post->ID, '_dpg_gallery_source_urls', true);
            $gallery_source_urls = is_array($gallery_source_urls) ? $gallery_source_urls : array();
            $mime_counts = array();
            $valid_attachment_count = 0;
            $missing_attachment_ids = array();
            $attachment_samples = array();
            foreach ($gallery_ids as $attachment_id) {
                if ('attachment' !== get_post_type($attachment_id)) {
                    $missing_attachment_ids[] = $attachment_id;
                    continue;
                }
                $valid_attachment_count++;
                $mime = (string) get_post_mime_type($attachment_id);
                $mime_counts[$mime] = isset($mime_counts[$mime]) ? $mime_counts[$mime] + 1 : 1;
                if (count($attachment_samples) < 5) {
                    $file = get_attached_file($attachment_id);
                    $attachment_meta = wp_get_attachment_metadata($attachment_id);
                    $source_image_url = get_post_meta($attachment_id, '_dpg_source_image_url', true);
                    if (!$source_image_url) {
                        $source_image_url = get_post_meta($attachment_id, '_pd_dpg_original_image_url', true);
                    }
                    $attachment_samples[] = array(
                        'attachment_id' => $attachment_id,
                        'mime_type' => $mime,
                        'file_name' => $file ? basename($file) : '',
                        'width' => is_array($attachment_meta) ? (int) ($attachment_meta['width'] ?? 0) : 0,
                        'height' => is_array($attachment_meta) ? (int) ($attachment_meta['height'] ?? 0) : 0,
                        'source_image_url' => esc_url_raw((string) $source_image_url),
                    );
                }
            }

            $terms = array();
            foreach (get_object_taxonomies(self::POST_TYPE) as $taxonomy_name) {
                $assigned = wp_get_object_terms($sample_post->ID, $taxonomy_name, array('fields' => 'names'));
                if (!is_wp_error($assigned) && $assigned) {
                    $terms[$taxonomy_name] = $assigned;
                }
            }
            $sample_listings[] = array(
                'post_id' => (int) $sample_post->ID,
                'post_status' => get_post_status($sample_post->ID),
                'title' => get_the_title($sample_post->ID),
                'permalink' => get_permalink($sample_post->ID),
                'myhome_meta_values' => $myhome_meta,
                'price_audit' => array(
                    'raw_dpg_price' => $this->diagnostic_value($raw_source_price),
                    'source_payload_price' => $this->diagnostic_value($source_payload['price'] ?? ''),
                    'expected_native_price' => $expected_price_decimal,
                    'saved_myhome_price' => $this->diagnostic_value($native_price),
                    'price_matches_source' => '' !== $expected_price_decimal && $expected_price_decimal === $native_price_decimal,
                ),
                'gallery_audit' => array(
                    'myhome_gallery_attachment_count' => count($gallery_ids),
                    'valid_image_attachment_count' => $valid_attachment_count,
                    'missing_or_invalid_attachment_ids' => $missing_attachment_ids,
                    'mime_type_counts' => $mime_counts,
                    'saved_source_url_count' => count($gallery_source_urls),
                    'sample_attachments' => $attachment_samples,
                ),
                'assigned_taxonomy_terms' => $terms,
            );
        }

        $image_support = array();
        foreach (array('jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'avif' => 'image/avif', 'gif' => 'image/gif') as $format => $mime_type) {
            $image_support[$format] = array(
                'mime_registered' => in_array($mime_type, array_values(wp_get_mime_types()), true),
                'image_editor_supported' => function_exists('wp_image_editor_supports')
                    ? wp_image_editor_supports(array('mime_type' => $mime_type))
                    : false,
            );
        }

        return rest_ensure_response(array(
            'importer_version' => self::VERSION,
            'wordpress_version' => get_bloginfo('version'),
            'image_format_support' => $image_support,
            'myhome_post_type_registered' => post_type_exists(self::POST_TYPE),
            'listing_post_counts_by_status' => $status_counts,
            'registered_taxonomies' => $taxonomies,
            'registered_meta_keys' => get_registered_meta_keys('post', self::POST_TYPE),
            'existing_listing_meta_keys' => $meta_keys,
            'sample_existing_listings' => $sample_listings,
            'related_option_names_only' => $option_names,
            'diagnostic_note' => 'Read-only inspection. No posts, terms, metadata or options are changed.',
        ));
    }

    private function diagnostic_value($value, $depth = 0) {
        if ($depth > 3) {
            return '[nested value omitted]';
        }
        if (is_null($value) || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }
        if (is_string($value)) {
            return substr(wp_strip_all_tags($value), 0, 500);
        }
        if (is_array($value)) {
            $clean = array();
            $count = 0;
            foreach ($value as $key => $item) {
                if ($count++ >= 30) {
                    $clean['_truncated'] = true;
                    break;
                }
                $clean[is_scalar($key) ? (string) $key : 'item'] = $this->diagnostic_value($item, $depth + 1);
            }
            return $clean;
        }
        return '[value omitted]';
    }

    public function register_routes() {
        register_rest_route(self::REST_NAMESPACE, '/myhome-inspect', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'myhome_inspect'),
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ));
        register_rest_route(self::REST_NAMESPACE, '/import', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'rest_import'),
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
            'args' => array(
                'listings' => array('required' => true, 'type' => 'array'),
            ),
        ));
    }

    public function rest_import(WP_REST_Request $request) {
        $payload = $request->get_json_params();
        if (!is_array($payload) || empty($payload['listings']) || !is_array($payload['listings'])) {
            return new WP_Error('dpg_invalid_payload', __('Expected a JSON object with a non-empty listings array.', 'dpg-myhome-importer'), array('status' => 400));
        }

        $results = array();
        foreach ($payload['listings'] as $index => $listing) {
            if (!is_array($listing)) {
                $results[] = array('index' => $index, 'status' => 'error', 'message' => 'Listing must be an object.');
                continue;
            }
            try {
                $results[] = $this->import_listing($listing);
            } catch (Throwable $error) {
                $results[] = array('index' => $index, 'status' => 'error', 'message' => $error->getMessage());
            }
        }

        return rest_ensure_response(array(
            'success' => true,
            'processed' => count($results),
            'results' => $results,
        ));
    }

    private function import_listing(array $data) {
        $reference = $this->clean_text($data['reference'] ?? $data['listing_id'] ?? '');
        $url = esc_url_raw($data['url'] ?? $data['original_url'] ?? '');
        $title = sanitize_text_field($data['title'] ?? '');

        if (!$reference && $url && preg_match('~/([0-9]+)/?$~', $url, $match)) {
            $reference = $match[1];
        }
        if (!$title) {
            throw new RuntimeException('Listing title is required.');
        }
        if (!$reference) {
            throw new RuntimeException('A DPG listing reference or listing URL ending in its numeric ID is required.');
        }

        $existing = get_posts(array(
            'post_type' => self::POST_TYPE,
            'post_status' => array('publish', 'draft', 'pending', 'private', 'trash'),
            'numberposts' => 1,
            'fields' => 'ids',
            'meta_key' => self::META_REFERENCE,
            'meta_value' => $reference,
        ));
        if (!$existing) {
            $legacy = get_posts(array(
                'post_type' => self::POST_TYPE,
                'post_status' => array('publish', 'draft', 'pending', 'private', 'trash'),
                'numberposts' => 1,
                'fields' => 'ids',
                'meta_key' => '_pd_dpg_source_id',
                'meta_value' => $reference,
            ));
            $existing = $legacy;
        }
        $post_id = $existing ? (int) $existing[0] : 0;

        $description = $this->build_description($data);
        $postarr = array(
            'post_type' => self::POST_TYPE,
            'post_title' => $title,
            'post_content' => $description,
            'post_status' => 'publish',
        );
        if ($post_id) {
            $postarr['ID'] = $post_id;
            $saved_id = wp_update_post(wp_slash($postarr), true);
        } else {
            $saved_id = wp_insert_post(wp_slash($postarr), true);
        }
        if (is_wp_error($saved_id)) {
            throw new RuntimeException($saved_id->get_error_message());
        }
        $post_id = (int) $saved_id;

        update_post_meta($post_id, self::META_REFERENCE, $reference);
        update_post_meta($post_id, self::META_SOURCE_URL, $url);
        update_post_meta($post_id, '_dpg_imported_at', current_time('mysql'));

        $this->map_fields($post_id, $data);
        $images = $this->import_images($post_id, $data['images'] ?? array());

        return array(
            'status' => 'success',
            'action' => $existing ? 'updated' : 'created',
            'post_id' => $post_id,
            'reference' => $reference,
            'title' => get_the_title($post_id),
            'price_source' => (string) ($data['price'] ?? ''),
            'price_saved' => get_post_meta($post_id, 'myhome_130_myhome_13', true),
            'price_status' => $this->numeric_value($data['price'] ?? '') !== '' ? 'saved_as_numeric_rand_amount' : 'no_numeric_price_poa_or_empty',
            'images_imported' => is_array($images) ? (int) ($images['imported'] ?? 0) : 0,
            'image_report' => $images,
            'url' => get_permalink($post_id),
        );
    }

    private function build_description(array $data) {
        $description = isset($data['description']) ? trim(wp_kses_post((string) $data['description'])) : '';
        $features = $this->normalise_list($data['features'] ?? array());
        if ($features && false === stripos(wp_strip_all_tags($description), 'features')) {
            $description .= "\n\n<h3>Features</h3><ul>";
            foreach ($features as $feature) {
                $description .= '<li>' . esc_html($feature) . '</li>';
            }
            $description .= '</ul>';
        }
        return (false !== strpos($description, '<')) ? $description : wpautop(esc_html($description));
    }

    private function map_fields($post_id, array $data) {
        // Keep a complete, stable copy of source values for fields whose MyHome
        // IDs are site-specific and have not yet been verified.
        $fields = isset($data['fields']) && is_array($data['fields']) ? $data['fields'] : array();
        foreach (array('bedrooms', 'bathrooms', 'garages', 'floor_size', 'land_size', 'property_type', 'offer_type', 'price', 'city', 'suburb') as $field) {
            if (isset($data[$field])) {
                $fields[$field] = $data[$field];
            }
        }
        update_post_meta($post_id, '_pd_dpg_fields', $fields);
        update_post_meta($post_id, '_pd_dpg_source_id', sanitize_text_field((string) ($data['reference'] ?? '')));
        update_post_meta($post_id, '_pd_dpg_source_url', esc_url_raw($data['url'] ?? ''));
        update_post_meta($post_id, '_pd_dpg_price', sanitize_text_field((string) ($data['price'] ?? '')));
        update_post_meta($post_id, '_pd_dpg_location', sanitize_text_field((string) ($data['city'] ?? '')));
        foreach (array('bedrooms', 'bathrooms', 'floor_size', 'land_size') as $field) {
            if (isset($data[$field]) && '' !== (string) $data[$field]) {
                $key = ('land_size' === $field) ? '_pd_dpg_erf_size' : '_pd_dpg_' . $field;
                update_post_meta($post_id, $key, sanitize_text_field((string) $data[$field]));
            }
        }
        update_post_meta($post_id, '_pd_dpg_property_type', sanitize_text_field((string) ($data['property_type'] ?? '')));
        update_post_meta($post_id, '_pd_dpg_offer_type', sanitize_text_field((string) ($data['offer_type'] ?? '')));
        update_post_meta($post_id, '_pd_dpg_features', $this->normalise_list($data['features'] ?? array()));
        update_post_meta($post_id, '_pd_dpg_imported_at', current_time('mysql'));
        update_post_meta($post_id, '_pd_dpg_original_image_urls', $this->normalise_list($data['images'] ?? array()));

        // Confirmed native MyHome taxonomies on this installation.
        $this->set_listing_term($post_id, 'myhome_14', $data['property_type'] ?? '');
        $offer_slug = (false !== stripos((string) ($data['offer_type'] ?? ''), 'let')) ? 'to-let' : 'for-sale';
        $this->set_listing_term($post_id, 'myhome_5495', $offer_slug);
        $this->set_listing_term($post_id, 'myhome_9508', $data['city'] ?? '');
        $this->set_listing_term($post_id, 'myhome_15545', $data['suburb'] ?? '');

        // The live MyHome sample confirms that Price is stored numerically in
        // myhome_130_myhome_13. Do not store formatted currency text in this key.
        $price = $this->numeric_value($data['price'] ?? '');
        if ('' !== $price) {
            // Match the decimal storage format already used by MyHome listings.
            update_post_meta($post_id, 'myhome_130_myhome_13', number_format((float) $price, 2, '.', ''));
        } else {
            // Do not leave an old numeric price displayed when DPG changes a
            // listing to POA or no longer publishes a price.
            delete_post_meta($post_id, 'myhome_130_myhome_13');
        }

        // The location field is stored as separate address/latitude/longitude
        // meta values. Set only a text address unless coordinates are supplied
        // explicitly by a trusted source; never geocode or guess a map pin.
        $address = sanitize_text_field((string) ($data['address'] ?? ''));
        if (!$address) {
            $parts = array_filter(array(
                sanitize_text_field((string) ($data['suburb'] ?? '')),
                sanitize_text_field((string) ($data['city'] ?? '')),
            ));
            $address = implode(', ', $parts);
        }
        if ($address) {
            update_post_meta($post_id, 'myhome_153_address', $address);
        }
        if (isset($data['latitude'], $data['longitude']) && is_numeric($data['latitude']) && is_numeric($data['longitude'])) {
            update_post_meta($post_id, 'myhome_153_lat', (string) $data['latitude']);
            update_post_meta($post_id, 'myhome_153_lng', (string) $data['longitude']);
        }

        // Screenshot of the site's Add New Listing form plus the existing
        // listing values identifies these numeric field IDs:
        // Bedrooms=15544 (sample value 4), Property Size=340 (sample value 123),
        // Year Built=9733 (sample value 2003).
        $numeric_map = array(
            'bedrooms' => 'myhome_15544',
            'year_built' => 'myhome_9733',
        );
        $property_size = $data['property_size'] ?? $data['land_size'] ?? '';
        $numeric_values = array(
            'bedrooms' => $data['bedrooms'] ?? '',
            'year_built' => $data['year_built'] ?? '',
        );
        foreach ($numeric_map as $field => $meta_key) {
            $value = $this->numeric_value($numeric_values[$field]);
            if ('' !== $value) {
                update_post_meta($post_id, $meta_key, $value);
            }
        }

        // Property Size uses myhome_340 in the sample, but its configured unit
        // (Ha vs m²) has not yet been verified. Preserve the original value and
        // unit in source metadata; do not write a potentially mis-scaled number.
        // Bathrooms and Vehicle Spaces are also held back until IDs are mapped.
        update_post_meta($post_id, '_pd_dpg_year_built', sanitize_text_field((string) ($data['year_built'] ?? '')));
        update_post_meta($post_id, '_pd_dpg_property_size', sanitize_text_field((string) $property_size));
        update_post_meta($post_id, '_dpg_source_payload', $this->normalise_payload($data));
    }

    private function numeric_value($value) {
        $value = trim((string) $value);
        if ('' === $value || preg_match('/\\bPOA\\b/i', $value)) {
            return '';
        }
        $value = str_replace(',', '', $value);
        $value = preg_replace('/[^0-9.]/', '', $value);
        if ('' === $value || !is_numeric($value)) {
            return '';
        }
        return (string) (0 + $value);
    }

    private function set_listing_term($post_id, $taxonomy, $value) {
        if (!taxonomy_exists($taxonomy) || '' === trim((string) $value)) return;
        $slug = sanitize_title((string) $value);
        $term = get_term_by('slug', $slug, $taxonomy);
        if (!$term) $term = get_term_by('name', (string) $value, $taxonomy);
        if (!$term || is_wp_error($term)) {
            $created = wp_insert_term(ucwords(str_replace('-', ' ', $slug)), $taxonomy, array('slug' => $slug));
            if (is_wp_error($created)) return;
            $term_id = (int) $created['term_id'];
        } else {
            $term_id = (int) $term->term_id;
        }
        wp_set_object_terms($post_id, array($term_id), $taxonomy, false);
    }

    private function import_images($post_id, $images) {
        $images = array_values(array_unique($this->normalise_list($images)));
        $attachment_ids = get_post_meta($post_id, '_dpg_gallery_attachment_ids', true);
        if (!is_array($attachment_ids) || !$attachment_ids) {
            $attachment_ids = get_post_meta($post_id, 'myhome_145', true);
        }
        $attachment_ids = is_array($attachment_ids) ? array_map('intval', $attachment_ids) : array();
        $attachment_ids = array_values(array_unique(array_filter($attachment_ids, function($id) {
            return get_post_type($id) === 'attachment';
        })));

        $known_urls = get_post_meta($post_id, '_dpg_gallery_source_urls', true);
        $known_urls = is_array($known_urls) ? $known_urls : array();
        if (!$known_urls && $attachment_ids) {
            foreach ($attachment_ids as $existing_attachment_id) {
                $source_url = get_post_meta($existing_attachment_id, '_dpg_source_image_url', true);
                if (!$source_url) $source_url = get_post_meta($existing_attachment_id, '_pd_dpg_original_image_url', true);
                if (!$source_url) $source_url = get_post_meta($existing_attachment_id, '_dpg_original_image_url', true);
                if ($source_url) $known_urls[] = esc_url_raw($source_url);
            }
        }

        $report = array(
            'requested' => count($images),
            'imported' => 0,
            'reused' => 0,
            'failed' => array(),
            'warnings' => array(),
            'gallery_count' => count($attachment_ids),
            'attachment_ids' => $attachment_ids,
            'avif_editor_supported' => function_exists('wp_image_editor_supports')
                ? wp_image_editor_supports(array('mime_type' => 'image/avif'))
                : false,
        );

        if (!$images) {
            return $report;
        }

        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $allowed_image_mimes = array(
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/gif' => 'gif',
        );

        foreach ($images as $image_url) {
            $image_url = esc_url_raw($image_url);
            if (!$image_url || !wp_http_validate_url($image_url)) {
                $report['failed'][] = array('url' => $image_url, 'reason' => 'invalid_or_unsafe_url');
                continue;
            }
            if (in_array($image_url, $known_urls, true)) {
                $report['reused']++;
                continue;
            }

            $response = wp_safe_remote_get($image_url, array(
                'timeout' => 30,
                'redirection' => 5,
                'limit_response_size' => 30 * 1024 * 1024,
                'headers' => array('Accept' => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8'),
            ));
            if (is_wp_error($response)) {
                $report['failed'][] = array('url' => $image_url, 'reason' => $response->get_error_message());
                continue;
            }

            $status = (int) wp_remote_retrieve_response_code($response);
            if (200 !== $status) {
                $report['failed'][] = array('url' => $image_url, 'reason' => 'http_' . $status);
                continue;
            }

            $body = wp_remote_retrieve_body($response);
            $content_type = strtolower(trim(explode(';', (string) wp_remote_retrieve_header($response, 'content-type'))[0]));
            if (!$body || !isset($allowed_image_mimes[$content_type])) {
                $report['failed'][] = array(
                    'url' => $image_url,
                    'reason' => !$body ? 'empty_response_body' : 'unsupported_content_type_' . ($content_type ?: 'missing'),
                );
                continue;
            }

            $filename = $this->filename_from_url($image_url, $content_type);
            $filetype = wp_check_filetype($filename, null);
            // Older WordPress installs may not register AVIF as an allowed
            // upload MIME. The file is still a validated raster image from the
            // DPG CDN, so retain it as an image/avif attachment; thumbnails are
            // generated only when the server's image editor supports AVIF.
            if (empty($filetype['type'])) {
                $filetype = array('ext' => $allowed_image_mimes[$content_type], 'type' => $content_type);
            }
            if ($filetype['type'] !== $content_type) {
                $report['failed'][] = array('url' => $image_url, 'reason' => 'content_type_extension_mismatch');
                continue;
            }

            $upload = wp_upload_bits($filename, null, $body);
            if (!empty($upload['error'])) {
                $report['failed'][] = array('url' => $image_url, 'reason' => (string) $upload['error']);
                continue;
            }

            $attachment = array(
                'post_mime_type' => $content_type,
                'post_title' => sanitize_text_field(pathinfo($filename, PATHINFO_FILENAME)),
                'post_content' => '',
                'post_status' => 'inherit',
                'post_parent' => $post_id,
            );
            $attachment_id = wp_insert_attachment($attachment, $upload['file'], $post_id, true);
            if (is_wp_error($attachment_id)) {
                @unlink($upload['file']);
                $report['failed'][] = array('url' => $image_url, 'reason' => $attachment_id->get_error_message());
                continue;
            }

            update_post_meta($attachment_id, '_dpg_source_image_url', $image_url);
            $can_process = function_exists('wp_image_editor_supports')
                ? wp_image_editor_supports(array('mime_type' => $content_type))
                : in_array($content_type, array('image/jpeg', 'image/png', 'image/gif'), true);
            if ($can_process) {
                $metadata = wp_generate_attachment_metadata($attachment_id, $upload['file']);
                if (is_array($metadata) && $metadata) {
                    wp_update_attachment_metadata($attachment_id, $metadata);
                }
            } else {
                $report['warnings'][] = array(
                    'url' => $image_url,
                    'reason' => 'original_attached_but_server_cannot_generate_thumbnails_for_' . str_replace('/', '_', $content_type),
                );
            }

            $attachment_ids[] = (int) $attachment_id;
            $known_urls[] = $image_url;
            $report['imported']++;
        }

        $attachment_ids = array_values(array_unique(array_filter($attachment_ids, function($id) {
            return get_post_type($id) === 'attachment';
        })));
        update_post_meta($post_id, '_dpg_gallery_attachment_ids', $attachment_ids);
        update_post_meta($post_id, '_dpg_gallery_source_urls', array_values(array_unique($known_urls)));

        if ($attachment_ids) {
            if (!has_post_thumbnail($post_id)) {
                set_post_thumbnail($post_id, $attachment_ids[0]);
            }
            // Native MyHome gallery: an array of WordPress attachment IDs.
            update_post_meta($post_id, 'myhome_145', $attachment_ids);
        }

        $report['gallery_count'] = count($attachment_ids);
        $report['attachment_ids'] = $attachment_ids;
        return $report;
    }

    private function normalise_payload(array $data) {
        $clean = array();
        foreach ($data as $key => $value) {
            if (is_scalar($value) || null === $value) {
                $clean[sanitize_key($key)] = is_string($value) ? sanitize_text_field($value) : $value;
            } elseif (is_array($value)) {
                $clean[sanitize_key($key)] = $value;
            }
        }
        return $clean;
    }

    private function normalise_list($value) {
        if (is_string($value)) {
            $value = preg_split('/[\r\n,;]+/', $value);
        }
        if (!is_array($value)) {
            return array();
        }
        $items = array();
        foreach ($value as $item) {
            if (is_scalar($item)) {
                $item = trim((string) $item);
                if ('' !== $item) {
                    $items[] = $item;
                }
            }
        }
        return array_values(array_unique($items));
    }

    private function clean_text($value) {
        return sanitize_text_field((string) $value);
    }

    private function filename_from_url($url, $content_type) {
        $extensions = array(
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/gif' => 'gif',
        );
        $mime = strtolower(trim(explode(';', (string) $content_type)[0]));
        $expected_extension = isset($extensions[$mime]) ? $extensions[$mime] : 'jpg';
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $name = sanitize_file_name(basename($path));
        $actual_extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (!$name || !$actual_extension || $actual_extension !== $expected_extension
            && !('image/jpeg' === $mime && in_array($actual_extension, array('jpeg', 'jpg'), true))) {
            $name = 'dpg-image-' . substr(md5($url), 0, 16) . '.' . $expected_extension;
        }
        return $name;
    }
}

DPG_MyHome_Importer::instance();
