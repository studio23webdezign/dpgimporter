<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * DPG catalogue crawler. Reads the public agent catalogue and individual listing
 * pages; imports through the same guarded importer route used by JSON imports.
 */
final class DPG_MyHome_Catalogue {
    const AGENT_URL = 'https://www.dpgprop.co.za/results/agent/18431/';
    const MAX_PAGES = 30;

    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {
        register_rest_route('dpg-myhome/v1', '/catalogue-discover', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'discover'),
            'permission_callback' => function () { return current_user_can('manage_options'); },
        ));
        register_rest_route('dpg-myhome/v1', '/catalogue-batch', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'import_batch'),
            'permission_callback' => function () { return current_user_can('manage_options'); },
        ));
        register_rest_route('dpg-myhome/v1', '/catalogue-sync', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'sync'),
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
            'args' => array(
                'dry_run' => array('type' => 'boolean', 'default' => false),
                'max_listings' => array('type' => 'integer', 'default' => 0),
            ),
        ));
    }

    public function discover() {
        $urls = $this->catalogue_urls();
        if (!$urls) {
            return new WP_Error('dpg_catalogue_empty', 'No property listing URLs were found on the DPG agent catalogue.', array('status' => 502));
        }
        return rest_ensure_response(array('success' => true, 'count' => count($urls), 'urls' => $urls));
    }

    public function import_batch(WP_REST_Request $request) {
        $urls = $request->get_param('urls');
        $dry_run = (bool) $request->get_param('dry_run');
        if (!is_array($urls) || !$urls || count($urls) > 5) {
            return new WP_Error('dpg_invalid_batch', 'Send between one and five listing URLs per batch.', array('status' => 400));
        }
        $listings = array();
        $errors = array();
        foreach ($urls as $url) {
            $url = esc_url_raw($url);
            if (0 !== strpos($url, 'https://www.dpgprop.co.za/results/')) {
                $errors[] = array('url' => $url, 'error' => 'URL is outside the allowed DPG listings host/path.');
                continue;
            }
            $html = $this->get_html($url);
            if (is_wp_error($html)) {
                $errors[] = array('url' => $url, 'error' => $html->get_error_message());
                continue;
            }
            $data = $this->parse_listing($url, $html);
            if (is_wp_error($data)) {
                $errors[] = array('url' => $url, 'error' => $data->get_error_message());
                continue;
            }
            $listings[] = $data;
        }
        if ($dry_run) {
            return rest_ensure_response(array('success' => true, 'parsed' => count($listings), 'errors' => $errors, 'preview' => $listings));
        }
        if (!$listings) {
            return rest_ensure_response(array('success' => false, 'parsed' => 0, 'errors' => $errors, 'import' => null));
        }
        $import_request = new WP_REST_Request('POST', '/dpg-myhome/v1/import');
        $import_request->set_header('content-type', 'application/json');
        $import_request->set_body(wp_json_encode(array('listings' => $listings)));
        $response = rest_do_request($import_request);
        return rest_ensure_response(array(
            'success' => !$response->is_error(),
            'parsed' => count($listings),
            'errors' => $errors,
            'import' => $response->get_data(),
        ));
    }

    public function sync(WP_REST_Request $request) {
        $dry_run = (bool) $request->get_param('dry_run');
        $max_listings = max(0, (int) $request->get_param('max_listings'));
        $urls = $this->catalogue_urls();
        if ($max_listings > 0) {
            $urls = array_slice($urls, 0, $max_listings);
        }
        if (!$urls) {
            return new WP_Error('dpg_catalogue_empty', 'No property listing URLs were found on the DPG agent catalogue.', array('status' => 502));
        }

        $listings = array();
        $errors = array();
        foreach ($urls as $url) {
            $page = $this->get_html($url);
            if (is_wp_error($page)) {
                $errors[] = array('url' => $url, 'error' => $page->get_error_message());
                continue;
            }
            $data = $this->parse_listing($url, $page);
            if (is_wp_error($data)) {
                $errors[] = array('url' => $url, 'error' => $data->get_error_message());
                continue;
            }
            $listings[] = $data;
        }

        if ($dry_run) {
            return rest_ensure_response(array(
                'success' => true,
                'dry_run' => true,
                'catalogue_urls_found' => count($urls),
                'listings_parsed' => count($listings),
                'errors' => $errors,
                'preview' => array_slice($listings, 0, 5),
            ));
        }

        $import_request = new WP_REST_Request('POST', '/dpg-myhome/v1/import');
        $import_request->set_header('content-type', 'application/json');
        $import_request->set_body(wp_json_encode(array('listings' => $listings)));
        $import_response = rest_do_request($import_request);
        $import_data = $import_response->get_data();

        return rest_ensure_response(array(
            'success' => !$import_response->is_error(),
            'catalogue_urls_found' => count($urls),
            'listings_parsed' => count($listings),
            'parse_errors' => $errors,
            'import' => $import_data,
        ));
    }

    private function catalogue_urls() {
        $found = array();
        for ($page_number = 1; $page_number <= self::MAX_PAGES; $page_number++) {
            $url = self::AGENT_URL;
            if ($page_number > 1) {
                $url = add_query_arg('page', $page_number, self::AGENT_URL);
            }
            $html = $this->get_html($url);
            if (is_wp_error($html)) {
                if (1 === $page_number) {
                    return array();
                }
                break;
            }
            $page_urls = $this->extract_listing_links($html);
            $new_count = 0;
            foreach ($page_urls as $listing_url) {
                if (!isset($found[$listing_url])) {
                    $found[$listing_url] = true;
                    $new_count++;
                }
            }
            if (0 === $new_count || !$page_urls) {
                break;
            }
        }
        return array_keys($found);
    }

    private function extract_listing_links($html) {
        $dom = $this->load_dom($html);
        if (!$dom) {
            return array();
        }
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//a[@href]');
        $urls = array();
        foreach ($nodes as $node) {
            $href = trim($node->getAttribute('href'));
            if (preg_match('~^https?://(?:www\\.)?dpgprop\\.co\\.za/results/.+/[0-9]+/?$~i', $href)) {
                $urls[] = strtok($href, '?');
            } elseif (preg_match('~^/results/.+/[0-9]+/?$~', $href)) {
                $urls[] = 'https://www.dpgprop.co.za' . $href;
            }
        }
        return array_values(array_unique($urls));
    }

    private function parse_listing($url, $html) {
        $dom = $this->load_dom($html);
        if (!$dom) {
            return new WP_Error('dpg_html_invalid', 'Could not parse the listing HTML.');
        }
        $xpath = new DOMXPath($dom);

        // Price extraction must use visible listing text, not inline CSS/JS.
        // DPG embeds its gallery in scripts (read separately by extract_images)
        // and some font/style strings contain patterns resembling currency.
        $non_content_nodes = $xpath->query('//script | //style | //noscript');
        foreach ($non_content_nodes as $non_content_node) {
            if ($non_content_node->parentNode) {
                $non_content_node->parentNode->removeChild($non_content_node);
            }
        }
        $text = $this->normalise_text($dom->textContent);
        $reference = '';
        if (preg_match('~/([0-9]+)/?$~', $url, $match)) {
            $reference = $match[1];
        }
        $title = $this->meta_content($xpath, 'og:title');
        if (!$title) {
            $h1 = $xpath->query('//h1')->item(0);
            $title = $h1 ? $this->normalise_text($h1->textContent) : '';
        }
        $title = preg_replace('/\\s*\\|\\s*Dormehl Phalane Property Group\\s*$/i', '', $title);
        if (!$title) {
            return new WP_Error('dpg_title_missing', 'Listing page did not expose a title.');
        }

        $price = $this->extract_price($text);
        $bedrooms = $this->labelled_number($text, 'Bedrooms?');
        $bathrooms = $this->labelled_number($text, 'Bathrooms?');
        $garages = $this->labelled_number($text, 'Garages?|Parking');
        $land_size = $this->labelled_value($text, 'Land size');
        $floor_size = $this->labelled_value($text, 'Floor size');
        $year_built = $this->labelled_number($text, '(?:Year Built|Year of Construction)');
        $web_ref = '';
        if (preg_match('/Web Ref\\.?\\s*([A-Z0-9-]+)/i', $text, $m)) {
            $web_ref = $m[1];
        }

        $description = $this->extract_description($text);
        $features = $this->extract_features($text);
        $location_parts = $this->extract_location_parts($text, $url);
        $city = $location_parts['city'];
        $suburb = $location_parts['suburb'];
        $location = implode(', ', array_filter(array($suburb, $city)));
        $images = $this->extract_images($xpath, $html);

        $offer_type = (false !== stripos($url, '/to-let/')) || preg_match('/\\bTo Let\\b/i', $title) ? 'To Let' : 'For Sale';
        $property_type = $this->property_type($title, $url);

        $fields = array(
            'bedrooms' => $bedrooms,
            'bathrooms' => $bathrooms,
            'garages' => $garages,
            'floor_size' => $floor_size,
            'erf_size' => $land_size,
            'year_built' => $year_built,
            'property_size' => $land_size,
            'property_type' => $property_type,
            'offer_type' => $offer_type,
            'price' => $price,
            'price_numeric' => $this->numeric_price_preview($price),
            'images_detected' => count($images),
            'image_source' => $this->has_gallery_array($html) ? 'javascript_gallery_array' : 'html_image_markup_fallback',
            'image_formats_detected' => $this->image_formats($images),
            'location' => $location,
            'web_reference' => $web_ref,
        );

        return array(
            'reference' => $reference,
            'web_reference' => $web_ref,
            'url' => $url,
            'title' => $title,
            'description' => $description,
            'price' => $price,
            'price_numeric' => $this->numeric_price_preview($price),
            'images_detected' => count($images),
            'image_source' => $this->has_gallery_array($html) ? 'javascript_gallery_array' : 'html_image_markup_fallback',
            'image_formats_detected' => $this->image_formats($images),
            'bedrooms' => $bedrooms,
            'bathrooms' => $bathrooms,
            'garages' => $garages,
            'floor_size' => $floor_size,
            'land_size' => $land_size,
            'property_size' => $land_size,
            'year_built' => $year_built,
            'property_type' => $property_type,
            'offer_type' => $offer_type,
            'city' => $city,
            'suburb' => $suburb,
            'features' => $features,
            'images' => $images,
            'fields' => $fields,
        );
    }

    private function extract_description($text) {
        $start = stripos($text, 'Monthly Bond Repayment');
        if (false !== $start) {
            $after = substr($text, $start);
            if (preg_match('/Monthly Bond Repayment\\s+R[0-9,.]+/i', $after, $m, PREG_OFFSET_CAPTURE)) {
                $description = substr($after, $m[0][1] + strlen($m[0][0]));
                $end = stripos($description, 'Features');
                if (false !== $end) {
                    $description = substr($description, 0, $end);
                }
                $description = trim($description);
                if (strlen($description) > 40) {
                    return $description;
                }
            }
        }
        return '';
    }

    private function extract_features($text) {
        $start = stripos($text, 'Features');
        if (false === $start) return array();
        $section = substr($text, $start + 8);
        $end = stripos($section, 'Location');
        if (false !== $end) $section = substr($section, 0, $end);
        $items = array();
        foreach (array('Zoning', 'Interior', 'Exterior', 'Sizes', 'Listing Info') as $label) {
            $pattern = '/' . preg_quote($label, '/') . '\\s*(.*?)(?=Zoning|Interior|Exterior|Sizes|Listing Info|$)/i';
            if (preg_match($pattern, $section, $match)) {
                $value = trim($match[1]);
                if ('' !== $value) $items[] = $label . ': ' . $value;
            }
        }
        return $items;
    }

    private function extract_location_parts($text, $url) {
        // DPG detail pages commonly show "Suburb, City" near the map.
        if (preg_match('/(?:^|\\s)([A-Z][A-Za-z .-]+),\\s*([A-Z][A-Za-z .-]+)\\s+(?:Street map|Street view)/', $text, $m)) {
            return array('suburb' => trim($m[1]), 'city' => trim($m[2]));
        }

        // DPG listing URLs encode /city/suburb/ before the property type and ID.
        if (preg_match('~/results/[^/]+/[^/]+/([^/]+)/([^/]+)/[^/]+/[0-9]+/?$~', $url, $m)) {
            return array(
                'city' => ucwords(str_replace('-', ' ', $m[1])),
                'suburb' => ucwords(str_replace('-', ' ', $m[2])),
            );
        }
        return array('city' => '', 'suburb' => '');
    }

    private function extract_images(DOMXPath $xpath, $html = '') {
        $best = array();
        $candidates = array();

        // DPG puts the complete listing photo gallery in a JavaScript array.
        // These images are not ordinary DOM <img> tags, so read the array
        // directly before falling back to visible image markup.
        $gallery_names = array('galleryImages', 'galleryModalPhotosSlides', 'galleryImagesSlides', 'galleryThumbnailsSlides');
        foreach ($gallery_names as $gallery_name) {
            $pattern = '/(?:const|let|var)\\s+' . preg_quote($gallery_name, '/') . '\\s*=\\s*\\[(.*?)\\n\\s*\\];/s';
            if (preg_match($pattern, (string) $html, $gallery_match)) {
                if (preg_match_all('~https?://d21tw07c6rnmp0\\.cloudfront\\.net/media/uploads/[A-Za-z0-9._/-]+\\.(?:jpg|jpeg|png|webp|avif|gif)(?:\\?[^\\s,\\x22\\x27]*)?~i', $gallery_match[1], $gallery_urls)) {
                    foreach ($gallery_urls[0] as $gallery_url) {
                        $candidates[] = html_entity_decode($gallery_url, ENT_QUOTES, 'UTF-8');
                    }
                }
                // galleryImages is the canonical set. Avoid re-reading the
                // modal/slide copies because they contain the same photos.
                if ('galleryImages' === $gallery_name && $candidates) {
                    break;
                }
            }
        }

        // Fallback/merge: include the visible property hero image. Agent,
        // office, map, logo and theme-setting images are excluded below.
        $nodes = $xpath->query('//img | //source | //a[@href]');
        foreach ($nodes as $node) {
            foreach (array('src', 'data-src', 'data-lazy-src', 'data-original', 'href', 'srcset', 'data-srcset') as $attr) {
                $value = trim($node->getAttribute($attr));
                if (!$value) continue;
                if (false !== strpos($attr, 'srcset')) {
                    foreach (explode(',', $value) as $candidate) {
                        $candidates[] = trim(preg_replace('/\\s+[0-9.]+[wx]$/', '', trim($candidate)));
                    }
                } else {
                    $candidates[] = $value;
                }
            }
        }

        foreach ($candidates as $candidate) {
            $candidate = html_entity_decode(trim((string) $candidate), ENT_QUOTES, 'UTF-8');
            if (0 === strpos($candidate, '//')) {
                $candidate = 'https:' . $candidate;
            } elseif (0 === strpos($candidate, '/')) {
                $candidate = 'https://www.dpgprop.co.za' . $candidate;
            }
            if (!preg_match('~^https://d21tw07c6rnmp0\\.cloudfront\\.net/media/uploads/~i', $candidate)) continue;
            if (preg_match('~/(?:agents?|maps?|logos?|offices?|theme-settings|brochures|undefined)/~i', $candidate)) continue;
            if (!preg_match('/\\.(?:jpg|jpeg|png|webp|avif|gif)(?:\\?|$)/i', $candidate)) continue;

            $key = $this->image_asset_key($candidate);
            $rank = $this->image_variant_rank($candidate);
            if (!isset($best[$key]) || $rank > $best[$key]['rank']) {
                $best[$key] = array('url' => esc_url_raw($candidate), 'rank' => $rank);
            }
        }

        $urls = array();
        foreach ($best as $item) {
            if (!empty($item['url'])) $urls[] = $item['url'];
        }
        return array_values(array_unique($urls));
    }

    private function has_gallery_array($html) {
        return (bool) preg_match('/(?:const|let|var)\\s+galleryImages\\s*=\\s*\\[/s', (string) $html);
    }

    private function image_asset_key($url) {
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $directory = dirname($path);
        $filename = basename($path);
        $filename = preg_replace('/_t_w_[0-9]+_h_[0-9]+(?=\\.(?:jpg|jpeg|png|webp|avif|gif)$)/i', '', $filename);
        $filename = preg_replace('/\\.(?:jpg|jpeg|png|webp|avif|gif)$/i', '', $filename);
        return strtolower($directory . '/' . $filename);
    }

    private function image_variant_rank($url) {
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $width = 0;
        $height = 0;
        if (preg_match('/_t_w_([0-9]+)_h_([0-9]+)/i', $path, $match)) {
            $width = (int) $match[1];
            $height = (int) $match[2];
        } else {
            // Untransformed source files are preferred over known thumbnails.
            $width = 10000;
            $height = 10000;
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $format_preference = array('jpg' => 5, 'jpeg' => 5, 'png' => 4, 'webp' => 3, 'avif' => 2, 'gif' => 1);
        return ($width * $height * 10) + ($format_preference[$extension] ?? 0);
    }

    private function extract_price($text) {
        // Asking price appears above the finance section on DPG detail pages.
        // Limiting the search to text before Monthly Bond Repayment prevents a
        // repayment amount from being mistaken for the property's asking price.
        $price_context = $text;
        $finance_position = stripos($text, 'Monthly Bond Repayment');
        if (false !== $finance_position) {
            $price_context = substr($text, 0, $finance_position);
        }
        if (preg_match('/(?:R\\s*[0-9]+(?:(?:,|\\s)[0-9]{3})*(?:\\.[0-9]{2})?(?:\\s*pm)?|\\bPOA\\b)(?![A-Za-z0-9])/i', $price_context, $match)) {
            return preg_replace('/\\s+/', ' ', trim($match[0]));
        }
        return '';
    }

    private function numeric_price_preview($price) {
        $price = trim((string) $price);
        if ('' === $price || preg_match('/\\bPOA\\b/i', $price)) return '';
        $numeric = preg_replace('/[^0-9.]/', '', str_replace(',', '', $price));
        return is_numeric($numeric) ? number_format((float) $numeric, 2, '.', '') : '';
    }

    private function image_formats($images) {
        $formats = array();
        foreach ((array) $images as $url) {
            $extension = strtolower(pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            if ($extension) $formats[$extension] = true;
        }
        return array_keys($formats);
    }

    private function property_type($title, $url) {
        $types = array(
            'vacant land' => 'Vacant Land',
            'farm' => 'Farm',
            'smallholding' => 'Smallholding',
            'house' => 'House',
            'freestanding' => 'Freestanding',
            'apartment block' => 'Apartment Block',
            'apartment' => 'Apartment',
            'townhouse' => 'Townhouse',
            'retail' => 'Retail',
            'office' => 'Office',
            'warehouse' => 'Warehouse',
            'workshop' => 'Workshop',
            'industrial yard' => 'Industrial Yard',
            'bed and breakfast' => 'Bed & Breakfast',
            'lodge' => 'Lodge',
            'place of worship' => 'Place of Worship',
        );
        $haystack = strtolower($title . ' ' . $url);
        foreach ($types as $needle => $label) {
            if (false !== strpos($haystack, $needle)) {
                return $label;
            }
        }
        return '';
    }

    private function labelled_number($text, $label) {
        if (preg_match('/([0-9]+(?:\\.[0-9]+)?)\\s+' . $label . '/i', $text, $m)) {
            return $m[1];
        }
        return '';
    }

    private function labelled_value($text, $label) {
        if (preg_match('/' . preg_quote($label, '/') . '\\s*([0-9,.]+\\s*(?:Ha|m²|m2|hectares?))/i', $text, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    private function meta_content(DOMXPath $xpath, $property) {
        $node = $xpath->query('//meta[@property="' . $property . '"] | //meta[@name="' . $property . '"]')->item(0);
        return $node ? $this->normalise_text($node->getAttribute('content')) : '';
    }

    private function normalise_text($text) {
        $text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\\x{00a0}\\s]+/u', ' ', $text);
        return trim($text);
    }

    private function load_dom($html) {
        if (!class_exists('DOMDocument')) {
            return false;
        }
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $loaded ? $dom : false;
    }

    private function get_html($url) {
        $response = wp_safe_remote_get($url, array(
            'timeout' => 30,
            'redirection' => 5,
            'headers' => array(
                'User-Agent' => 'Mozilla/5.0 (compatible; DPGMyHomeImporter/0.2; +https://northernrealityestate.co.za)',
                'Accept' => 'text/html,application/xhtml+xml',
            ),
        ));
        if (is_wp_error($response)) {
            return $response;
        }
        if (200 !== (int) wp_remote_retrieve_response_code($response)) {
            return new WP_Error('dpg_http_error', 'HTTP ' . wp_remote_retrieve_response_code($response) . ' while fetching ' . $url);
        }
        return wp_remote_retrieve_body($response);
    }
}

new DPG_MyHome_Catalogue();
