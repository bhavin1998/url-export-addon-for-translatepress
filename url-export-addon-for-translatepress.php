<?php

/**
 * Plugin Name: URL Export Addon for TranslatePress
 * Description: A WooCommerce addon for TranslatePress that exports product URLs in multiple languages into a CSV file for SEO and marketplace submissions.
 * Author: ABN Junction
 * Author URI: https://www.abnjunction.com/
 * Version: 1.0.0
 * Text Domain: url-export-addon-for-translatepress
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */


if (! defined('ABSPATH')) exit; // Exit if accessed directly

register_activation_hook(__FILE__, 'translatepress_plugin_activation');
function translatepress_plugin_activation()
{
    // Code to run during plugin activation, like database table creation or initial settings
}

// Register Deactivation Hook
register_deactivation_hook(__FILE__, 'translatepress_plugin_deactivation');

function translatepress_plugin_deactivation()
{
    // Code to run during plugin deactivation, like cleaning up settings or database
}

// Hook for adding admin menus
add_action('admin_menu', 'custom_translate_press_menu');
function custom_translate_press_menu()
{
    // Add a new top-level menu
    add_menu_page(
        __('Custom Translate Press', 'url-export-addon-for-translatepress'),
        __('Translate Press URL Translation', 'url-export-addon-for-translatepress'),
        'manage_options',
        'custom-translate-press',
        'custom_translate_press_page',
        'dashicons-translation',
        6
    );
}
function custom_translate_press_admin_scripts($hook)
{
    if ($hook != 'toplevel_page_custom-translate-press') {
        return;
    }
    wp_enqueue_style('bootstrap-css', plugin_dir_url(__FILE__) . 'css/bootstrap.min.css');
    wp_enqueue_script('bootstrap-popper-js', plugin_dir_url(__FILE__) . 'js/popper.min.js', array('jquery'), null, true);
    wp_enqueue_script('bootstrap-min-js', plugin_dir_url(__FILE__) . 'js/bootstrap.min.js', array('jquery'), null, true);
}
add_action('admin_enqueue_scripts', 'custom_translate_press_admin_scripts');
function custom_translate_press_page()
{
?>
    <div class="wrap form_translation_data">
        <h1><?php
            esc_html_e('Custom Translate Press Admin', 'url-export-addon-for-translatepress'); ?></h1>
        <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="general-setting-tab" data-bs-toggle="pill" data-bs-target="#general-setting" type="button" role="tab" aria-controls="general-setting" aria-selected="true">General Setting</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="export-translate-tab" data-bs-toggle="pill" data-bs-target="#export-translate" type="button" role="tab" aria-controls="export-translate" aria-selected="false">Export</button>
            </li>
        </ul>
        <div class="tab-content" id="pills-tabContent">
            <div class="tab-pane fade show active" id="general-setting" role="tabpanel" aria-labelledby="general-setting-tab" tabindex="0">
                <div class="basic_form_translate">
                    <style>
                        .loader {
                            border: 16px solid #f3f3f3;
                            /* Light grey */
                            border-top: 16px solid #3498db;
                            /* Blue */
                            border-radius: 50%;
                            width: 120px;
                            height: 120px;
                            animation: spin 2s linear infinite;
                        }

                        @keyframes spin {
                            0% {
                                transform: rotate(0deg);
                            }

                            100% {
                                transform: rotate(360deg);
                            }
                        }

                        p.success_message {
                            color: green;
                        }
                    </style>
                    <?php
                    $total_products = wp_count_posts('product');
                    $total_products_count = 0;
                    foreach ($total_products as $status => $count) {
                        $total_products_count += $count;
                    }
                    $posts_per_page = 50;
                    $total_pages = ceil($total_products_count / $posts_per_page);
                    // echo 'Total products: ' . $total_products_count . '<br>';
                    $trp           = TRP_Translate_Press::get_trp_instance();
                    $trp_settings  = $trp->get_component('settings');
                    $settings      = $trp_settings->get_settings();
                    $url_converter = $trp->get_component('url_converter');
                    $published_language = $settings['publish-languages'];
                    ?>
                    <select name="selected_country" id="selected_country_lang" class="form-control">
                        <option value="">Select Language</option>
                        <?php
                        foreach ($published_language as $language) {
                            echo "<option value='" . $language . "'>" . $language . "</option>";
                        }
                        ?>
                    </select>
                    <div class="product_update_options my-2">
                        <input type="radio" name="update_prod_url" value="update_all" id="update_all" checked>
                        <label for="update_all">Update All</label>
                        &nbsp;&nbsp;
                        <input type="radio" name="update_prod_url" value="update_existing" id="update_existing">
                        <label for="update_existing">Update existing</label>
                    </div>
                    <input type="hidden" class="total_page" value="<?php echo $total_pages; ?>">
                    <button id="start_prod_translate" class="btn btn-success">Start Translate Products</button>
                </div>
                <?php
                $user_id = get_current_user_id();
                $user = get_userdata($user_id);
                if (in_array('administrator', (array) $user->roles)) {
                ?>
                    <script type="text/javascript">
                        jQuery(document).on("click", "#start_prod_translate", function(e) {
                            var selected_lang = jQuery("#selected_country_lang").val();
                            var update_option = jQuery("input[type='radio'][name='update_prod_url']:checked").val();
                            var total_page = jQuery(".total_page").val();
                            e.preventDefault();
                            if (selected_lang) {
                                let counter = 1; // Initialize counter
                                jQuery("div.basic_form_translate").hide();
                                jQuery('<div class="loader"></div>').insertAfter("div.form_translation_data");
                                jQuery('<div class="progress"></div>').insertAfter("div.loader"); // Add a progress div
                                jQuery('<p class="progress_text">0%</p>').insertAfter("div.progress"); // Add a progress text
                                const intervalId = setInterval(function() {
                                    if (counter <= total_page) {
                                        jQuery.ajax({
                                            type: 'POST',
                                            dataType: "json", // add data type
                                            url: "<?php echo admin_url('admin-ajax.php'); ?>",
                                            data: {
                                                action: 'start_translating_products',
                                                selected_language: selected_lang,
                                                updated_option: update_option,
                                                current_page: counter,
                                                total_page: total_page,
                                                user_id: <?php echo $user_id; ?>
                                            },
                                            success: function(response) {},
                                            error: function(response) { // Changed from 'data' to 'response'
                                                alert("error");
                                            }
                                        });
                                        // Calculate and update percentage
                                        let percentage = Math.round((counter / total_page) * 100);
                                        jQuery("p.progress_text").text(percentage + "%");
                                        jQuery(".progress").css("width", percentage + "%");
                                        counter++; // Increment the counter
                                    } else {
                                        jQuery("div.loader").remove();
                                        jQuery("div.progress").remove(); // Remove progress div
                                        jQuery("p.progress_text").remove(); // Remove progress text
                                        jQuery("div.basic_form_translate").show();
                                        jQuery(".success_message").remove();
                                        jQuery('<p class="success_message">URL is updated successfully.</p>').insertAfter("#start_prod_translate");
                                        clearInterval(intervalId); // Clear the interval when the counter exceeds total_page
                                    }
                                }, 3000);
                            } else {
                                alert("please select any language");
                            }
                        });
                    </script>
                <?php
                }
                ?>
            </div>
            <div class="tab-pane fade" id="export-translate" role="tabpanel" aria-labelledby="export-translate-tab" tabindex="0">
                <label for="select_post_type">Select Product Status</label>
                <select name="" class="form-control mb-2" id="select_post_type">
                    <option value="">All</option>
                </select>
                <?php
                $current_datetime = current_datetime()->format('Ymd_His');
                ?>
                <input type="hidden" name="export_file_name" id="export_file_name" value="<?php echo esc_attr($current_datetime); ?>">
                <input type="hidden" name="export_file_name" id="total_pages" value="<?php echo $total_pages; ?>">
                <input type="button" class="btn btn-success" value="Export products" id="export_products_csv">
                <a href="" class="btn" id="view_file_csv" style="display:none;">View File</a>
                <script type="text/javascript">
                    jQuery(document).on("click", "#export_products_csv", function(e) {
                        e.preventDefault();
                        var file_name = jQuery("#export_file_name").val();
                        var total_page = jQuery("#total_pages").val();
                        // var total_page = 2;
                        var post_status = jQuery("#select_post_type").val();
                        let counter = 1;
                        jQuery('<div class="loader"></div>').insertBefore("#export_products_csv");
                        jQuery('<div class="progress"></div>').insertAfter("div.loader"); // Add a progress div
                        jQuery('<p class="progress_text">0%</p>').insertAfter("div.progress"); // Add a progress text
                        // if (counter <= total_page)
                        const intervalId = setInterval(function() {
                            if (counter <= total_page) {
                                jQuery.ajax({
                                    type: 'GET',
                                    dataType: "json", // add data type
                                    url: "<?php echo admin_url('admin-ajax.php'); ?>",
                                    data: {
                                        action: 'generate_csv_file',
                                        nonce: my_ajax_object.nonce, // Include nonce
                                        file_name: file_name,
                                        page_number: counter,
                                        post_status: post_status
                                    },
                                    success: function(data, response) {},
                                    error: function(response) { // Changed from 'data' to 'response'
                                        alert("error");
                                    },
                                    complete: function(data, jqXHR, textStatus) {
                                        if (counter == total_page) {
                                            var fileurl = data.responseJSON.data.file_url;
                                            // window.location.href = fileurl;
                                            jQuery("a#view_file_csv").attr('href', fileurl);
                                            jQuery("a#view_file_csv").hide();
                                        }
                                    }
                                });
                                // Calculate and update percentage
                                let percentage = Math.round((counter / total_page) * 100);
                                jQuery("p.progress_text").text(percentage + "%");
                                jQuery(".progress").css("width", percentage + "%");
                                counter++; // Increment the counter
                            } else {
                                clearInterval(intervalId);
                                jQuery("div.loader").remove();
                                jQuery("a#view_file_csv").show();
                            }
                        }, 3000);
                    });
                </script>
            </div>
        </div>
    </div>
<?php
}
add_action('wp_ajax_start_translating_products', 'start_translating_products_callback');
add_action('wp_ajax_nopriv_start_translating_products', 'start_translating_products_callback');

function start_translating_products_callback()
{
    // Verify nonce for security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'start_translating_products_nonce')) {
        wp_send_json_error(['message' => 'Invalid request'], 403);
    }

    // Sanitize inputs
    $updated_option = sanitize_text_field($_POST['updated_option']);
    $selected_language = sanitize_text_field($_POST['selected_language']);
    $current_page = intval($_POST['current_page']);
    $user_ID = intval($_POST['user_id']);

    // Generate a new nonce for the REST API request
    $rest_nonce = wp_create_nonce('wp_rest');

    // Construct API URL
    $url = get_home_url() . '/wp-json/myplugin/v1/update_translatepress_plugin?' . http_build_query([
        'page_number' => $current_page,
        'target_language' => $selected_language,
        'user_id' => $user_ID,
        'nonce' => $rest_nonce // Send the nonce in the API request
    ]);

    // API Request Arguments
    $args = [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'method' => 'GET',
    ];

    // Make GET Request
    $request = wp_remote_get($url, $args);

    // Handle API Errors
    if (is_wp_error($request)) {
        wp_send_json_error(['message' => 'Failed to fetch data', 'error' => $request->get_error_message()], 500);
    }

    $apiBody = json_decode(wp_remote_retrieve_body($request), true);

    // Validate Response
    if (empty($apiBody)) {
        wp_send_json_error(['message' => 'Invalid API response'], 500);
    }

    wp_send_json_success($apiBody);
}

add_action('rest_api_init', function () {
    register_rest_route('myplugin/v1', '/update_translatepress_plugin', array(
        'methods' => 'GET',
        'callback' => 'update_translatepress_plugin_callback',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));
});

function update_translatepress_plugin_callback(WP_REST_Request $request)
{

    // Verify the nonce
    $nonce = $request->get_param('nonce');
    if (!$nonce || !wp_verify_nonce($nonce, 'wp_rest')) {
        return new WP_REST_Response(['message' => 'Invalid nonce'], 403);
    }
    // Validate & Sanitize GET parameters
    $target_language = isset($_GET['target_language']) ? sanitize_text_field($_GET['target_language']) : '';
    $page_number = isset($_GET['page_number']) ? intval($_GET['page_number']) : 1;
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

    // Return error if required parameters are missing
    if (empty($target_language) || empty($user_id)) {
        return wp_send_json_error(['message' => 'Missing required parameters'], 400);
    }

    // Check if user exists and is an administrator
    $user = get_userdata($user_id);
    if (!$user || !in_array('administrator', (array) $user->roles)) {
        return wp_send_json_error(['message' => 'Unauthorized access'], 403);
    }

    // Ensure TranslatePress is active
    if (!class_exists('TRP_Translate_Press')) {
        return wp_send_json_error(['message' => 'TranslatePress plugin is not active'], 500);
    }

    $trp = TRP_Translate_Press::get_trp_instance();
    $url_converter = $trp->get_component('url_converter');

    // Query products
    $args = [
        'post_type'      => 'product',
        'posts_per_page' => 50,
        'paged'          => $page_number,
        'post_status'    => ['publish', 'pending', 'draft', 'private'],
    ];

    $query = new WP_Query($args);
    $permalink_array = [];

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $product_id = get_the_ID();
            $product = wc_get_product($product_id);
            if (!$product) continue;

            $permalink = get_permalink($product_id);
            if ($permalink) {
                $target_url = $url_converter->get_url_for_language($target_language, $permalink, '');
                update_post_meta($product_id, $target_language, $target_url);
                $permalink_array[$product_id] = ['url' => esc_url($target_url)];
            }

            // Process variations for variable products
            if ($product->is_type('variable')) {
                foreach ($product->get_children() as $variation_id) {
                    $variation_permalink = get_permalink($variation_id);
                    if ($variation_permalink) {
                        $variation_url = $url_converter->get_url_for_language($target_language, $variation_permalink, '');
                        update_post_meta($variation_id, $target_language, $variation_url);
                        $permalink_array[$variation_id] = ['url' => esc_url($variation_url)];
                    }
                }
            }
        }
        wp_reset_postdata();
    } else {
        return wp_send_json_error(['message' => 'No products found'], 404);
    }

    return wp_send_json_success(['translated_urls' => $permalink_array]);
}


add_action('wp_ajax_generate_csv_file', 'generate_csv_file_callback');
add_action('wp_ajax_nopriv_generate_csv_file', 'generate_csv_file_callback');

function generate_csv_file_callback()
{
    if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'generate_csv_nonce')) {
        wp_send_json_error(["error" => "Invalid request."], 403);
    }

    if (!current_user_can('manage_options')) {
        wp_send_json_error(["error" => "Unauthorized request."], 403);
    }

    $page_number = intval($_GET['page_number']);
    if ($page_number < 1) {
        wp_send_json_error(["error" => "Invalid page number."], 400);
    }

    $filename = sanitize_file_name($_GET['file_name'] ?? 'export');
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename);
    $upload_dir = wp_upload_dir();

    if (empty($upload_dir['basedir']) || empty($upload_dir['baseurl'])) {
        wp_send_json_error(["error" => "Unable to determine upload directory."], 500);
    }

    $export_folder = $upload_dir['basedir'] . '/product_exports/';
    $filepath = $export_folder . "products_{$filename}.csv";

    if (!file_exists($export_folder) && !mkdir($export_folder, 0755, true)) {
        wp_send_json_error(["error" => "Failed to create export directory."], 500);
    }

    if (!file_exists($export_folder . 'index.php')) {
        file_put_contents($export_folder . 'index.php', "<?php // Silence is golden.");
    }

    $query = new WP_Query([
        'post_type' => 'product',
        'posts_per_page' => 50,
        'paged' => $page_number,
        'post_status' => 'publish',
    ]);

    $mode = ($page_number == 1) ? 'w' : 'a';
    $output = fopen($filepath, $mode);
    if ($output === false) {
        wp_send_json_error(["error" => "Failed to open file for writing."], 500);
    }

    if ($page_number == 1) {
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['ID', 'Title', 'Product Type', 'SKU', 'Product URL', 'Regular Price', 'Sale Price', 'EAN', 'Delivery Time', 'Image URLs', 'Description', 'Brand Name', 'Brand Slug', 'Category', 'de_DE', 'en_US', 'es_ES', 'fr_FR']);
    }

    while ($query->have_posts()) {
        $query->the_post();
        $product = wc_get_product(get_the_ID());
        fputcsv($output, [
            get_the_ID(), get_the_title(), $product->get_type(), $product->get_sku(), get_permalink(),
            get_post_meta(get_the_ID(), '_regular_price', true), $product->get_sale_price(),
            get_post_meta(get_the_ID(), '_ts_gtin', true), get_post_meta(get_the_ID(), '_default_delivery_time', true),
            '', get_post_field('post_content', get_the_ID()), '', '', '',
            get_post_meta(get_the_ID(), 'de_DE', true), get_post_meta(get_the_ID(), 'en_US', true),
            get_post_meta(get_the_ID(), 'es_ES', true), get_post_meta(get_the_ID(), 'fr_FR', true)
        ]);
    }

    fclose($output);
    wp_send_json_success(['file_url' => $upload_dir['baseurl'] . "/product_exports/products_{$filename}.csv"]);
}


?>