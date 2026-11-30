<?php

include_once get_stylesheet_directory() . '/brza-narudzba.php';

if (!function_exists('konsept_child_theme_enqueue_scripts')) {
    /**
     * Function that enqueue theme's child style
     */
    function konsept_child_theme_enqueue_scripts()
    {
        $main_style = 'konsept-main';

        wp_enqueue_style('konsept-child-style', get_stylesheet_directory_uri() . '/style.css', array($main_style), '5.0.3');
    }

    add_action('wp_enqueue_scripts', 'konsept_child_theme_enqueue_scripts');
}


add_filter('woocommerce_checkout_fields', 'remove_company_name');

function remove_company_name($fields)
{
    unset($fields['billing']['billing_company']);
    unset($fields['billing']['billing_state']);
    return $fields;
}

add_filter('woocommerce_product_tabs', 'lunaris_remove_product_tabs', 9999);
function lunaris_remove_product_tabs($tabs)
{
    unset($tabs['description']);
   $information = $tabs['additional_information'];
    // unset($tabs['additional_information']);
//     $tabs['desc_tab'] = array(
//         'title'     => __('O brendu', 'woocommerce'),
//         'priority'  => 1,
//         'callback'  => 'lunaris_brend_tab_content'
//     );

    $tabs['dostaava'] = array(
        'title'     => __('Dostava', 'woocommerce'),
        'priority'  => 1,
        'callback'  => 'lunaris_dostava_tab_content'
    );
//    $tabs['additional_information'] = $information;

    return $tabs;
}
add_filter('woocommerce_account_menu_items', 'lunaris_account_menu_item', 10, 1);
function lunaris_account_menu_item($items)
{
    $logout_exists = false;
    if (isset($items['customer-logout'])) {
        $logout_exists = true;
        $logout = $items['customer-logout'];
        unset($items['customer-logout']);
    }
    // Insert RAF Tab.
    $items['wishlist'] = apply_filters("gens_raf_tab_title", __('Lista želja', 'gens-raf'));
    // Insert back the logout tab.
    if ($logout_exists) {
        $items['customer-logout'] = $logout;
    }
    return $items;
}


function lunaris_dostava_tab_content()
{
    echo "<div style='text-align:center;'>";
	echo "<p>Cijena isporuke iznosi <strong>8KM</strong> za narudžbe do 150KM. Za narudžbe u vrijednosti 150KM ili više, dostava je besplatna.<br/>Rok isporuke je obično <strong>24-48 sati</strong>. Narudžbe pristigle u toku vikenda biće poslane u ponedeljak (u slučaju praznika, prvi radni dan). </p>";
    echo "</div>";
}

function lunaris_dostava_tab_content_old()
{
    echo "<div style='text-align:center;'>";
    echo "<h3 style='margin-bottom:0px;margin-top:35px;'>Cijena isporuke</h3>";
    echo "<p>Isporuka na kućnu adresu za sve narudžbe čiji je iznos preko 200 KM ili veći je besplatna.<br/>Ukoliko je vrijednost narudžbe manja od 200 KM, cijena isporuke će iznositi <strong>8KM</strong>  uključujući PDV.</p>";
    echo "<h3 style='margin-bottom:0px;margin-top:35px;'>Rok isporuke</h3>";
    echo "<p>Nakon potvrde o kreiranoj narudžbi, narudžba ulazi u status obrade. Nakon obrade bićete obavješteni o promjeni statusa Vaše narudžbe putem email-a.<br/> Rok isporuke je <strong>24-48 sati</strong>. Narudžbe obradjene petkom i subotom do 13:00, biće na isporuci u ponedjeljak. Bitna napomena je da dostava u sva veća mjesta bude unutar 24 sata, dok za manja mjesta dostava može potrajati do 2 radna dana.</p>";
    echo "<h3 style='margin-bottom:0px;'>Preuzimanje pošiljke</h3>";
    echo "<p>Dostava pošiljki se vrši u periodu od 08:00-16:00h radnim danom i subotom. Molimo Vas da u tom periodu obezbjedite da na adresi bude osoba koja može preuzeti pošiljku. Prilikom preuzimanja pošiljke potrebno je da vizuelno pregledate paket da slučajno ne postoje neka vidna oštećenja. Ukoliko primjetite da je transportna kutija značajno oštećena i posumnjate da je proizvod možda oštećen, odbijte prijem pošiljke i odmah nas obavjestite, pozivom na broj 066/173-183 ili putem email-a info@lunaris.ba. Ukoliko je pošiljka naizgled bez oštećenja, preuzmite pošiljku i potpišite kuriru adresnicu. Kurir svaku pošiljku pokušava da uruči u dva navrata.";
    echo "</div>";
}
function lunaris_brend_tab_content()
{
    $prod_id = get_the_ID();
    $terms = wp_get_post_terms($prod_id, 'pa_brend', 'all');
    if ($terms && count($terms) > 0) {
        $post = get_page_by_path($terms[0]->slug, OBJECT, 'portfolio-item');
        $logo = get_field('logo', $post->ID);
        $content = apply_filters('the_content', $post->post_content);
		$term_link = get_term_link($terms[0]);
    //    echo "<a href='".get_home_url()."/".$terms[0]->slug."'><img class='brend-logo " . $terms[0]->slug . "' src='" . $logo . "' /></a>";
    //    echo "<div style='text-align:center;'" . $content . "</div>";
    }
}

add_action('woocommerce_product_meta_end', 'cw_woo_brand_attribute', 25);

function cw_woo_brand_attribute()
{
    global $product;
    $attributes = $product->get_attributes();
    if (!$attributes) {
        return;
    }

    foreach ($attributes as $attribute) {
        $name = $attribute->get_name();
        
        // Check if the attribute is 'Brand'
        if ($name !== 'pa_brend') {
            continue;
        }

        if ($attribute->is_taxonomy()) {
            $terms = wp_get_post_terms($product->get_id(), $name, 'all');

            if (empty($terms)) {
                return;
            }

            $brand_name = esc_html($terms[0]->name);
            $brand_category = get_brand_category($brand_name);

            echo '<span class="sku_wrapper">';
            echo '<span class="qodef-woo-meta-label">Brand:</span> ';

            if ($brand_category) {
                echo '<a href="' . esc_url(get_category_link($brand_category->term_id)) . '" class="sku qodef-woo-meta-value">' . $brand_name . '</a>';
            } else {
                echo '<span class="sku qodef-woo-meta-value">' . $brand_name . '</span>';
            }

            echo '</span>';
        }

        break;
    }
}

function get_brand_category($brand_name) {
    $args = array(
        'taxonomy' => 'product_cat',
        'name__like' => $brand_name,
        'hide_empty' => false,
    );
    
    $categories = get_terms($args);
    
    if (!empty($categories) && !is_wp_error($categories)) {
        return $categories[0];
    }
    
    return false;
}


remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
add_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 45);


add_action('wp_footer', 'wpshout_action_example');
function wpshout_action_example()
{  ?>
    
    <script>

        jQuery(document).ready(function() {
            jQuery(".expand").on("click", function() {
                jQuery(".term-description").toggleClass("active");
            })
        });
    </script>
<?php
}

function my_wc_hide_in_stock_message($html, $product)
{
    if ($product->is_in_stock()) {
        return '';
    }
    return $html;
}
add_filter('woocommerce_get_stock_html', 'my_wc_hide_in_stock_message', 10, 2);


function remove_search_wishlist($list)
{
    unset($list[2]);

    return $list;
}
add_filter('yith_wcwl_action_links', 'remove_search_wishlist');

// Automatically Delete Woocommerce Images After Deleting a Product
// add_action( 'before_delete_post', 'delete_product_images', 10, 1 );
function delete_product_images($post_id)
{
    $product = wc_get_product($post_id);

    if (!$product) {
        return;
    }

    $featured_image_id = $product->get_image_id();
    $image_galleries_id = $product->get_gallery_image_ids();

    if (!empty($featured_image_id)) {
        wp_delete_post($featured_image_id);
    }

    if (!empty($image_galleries_id)) {
        foreach ($image_galleries_id as $single_image_id) {
            wp_delete_post($single_image_id);
        }
    }
}

add_filter('woocommerce_product_related_products_heading', function () {
    return "Moglo bi vas zanimati";
});
add_filter('yith_wcwl_wishlist_title', function () {
    return '';
});

add_filter('woocommerce_related_products', 'lunaris_change_related_products_count', 50, 1);
function lunaris_change_related_products_count($args)
{
    // Current post as global
    global $post;

    $slicni_proizvodi = get_field('slicni_proizvodi', $post->ID);

    if ($slicni_proizvodi) {
        return $slicni_proizvodi;
    }

    $terms = get_the_terms($post->ID, 'pa_brend');

    // Empty array
    $ids = array();
    if ($terms && !is_wp_error($terms)) {
        foreach ($terms as $term) {
            $term_id = is_object($term) ? $term->term_id : ($term["term_id"] ?? null);
            if ($term_id) {
                array_push($ids, $term_id);
            }
        }

        $ids_by_model_attribute = get_posts(array(
            'post_type' => 'product',
            'numberposts' => -1,
            'post_status' => 'publish',
            'fields' => 'ids',
            'tax_query' => array(
                array(
                    'taxonomy' => 'pa_brend',
                    'terms' => $ids,
                    'field' => 'term_id',
                    'include_children' => true,
                    'operator' => 'IN'
                )
            )
        ));
        if ($ids_by_model_attribute) {
            $args = array();
            foreach ($ids_by_model_attribute as $product_id) {
                array_push($args, $product_id);
            }
        }
    }
    //	var_dump($args);
    return $args;
}

if (defined('YITH_WCWL')) {
    if (!function_exists('yith_wcwl_set_visited_wishlist_cookie')) {
        function yith_wcwl_set_visited_wishlist_cookie()
        {
            $wishlist = YITH_WCWL_Wishlist_Factory::get_current_wishlist();

            if (!$wishlist) {
                return;
            }

            if ($wishlist->is_current_user_owner()) {
                return;
            }

            wc_setcookie('yith_wcwl_visited_wishlist', $wishlist->get_id(), time() + apply_filters('yith_wcwl_cookie_expiration', 60 * 60 * 24 * 30), false);
        }

        add_action('template_redirect', 'yith_wcwl_set_visited_wishlist_cookie', 10);
    }

    if (!function_exists('yith_wcwl_set_visited_wishlist_order_meta')) {
        function yith_wcwl_set_visited_wishlist_order_meta($order_id)
        {
            $visited_wishlist = $_COOKIE['yith_wcwl_visited_wishlist'];

            update_post_meta($order_id, '_yith_wcwl_visited_wishlist', $visited_wishlist);
            wc_setcookie('yith_wcwl_visited_wishlist', '', time() - 3600, false);
        }
        add_action('woocommerce_checkout_update_order_meta', 'yith_wcwl_set_visited_wishlist_order_meta', 10, 1);
    }

    if (!function_exists('yith_wcwl_delete_wishlist_item')) {
        function yith_wcwl_delete_wishlist_item($order_id)
        {
            $visited_wishlist = get_post_meta($order_id, '_yith_wcwl_visited_wishlist', true);

            if (!empty($visited_wishlist)) {
                $wishlist = yith_wcwl_get_wishlist($visited_wishlist);
                $order = wc_get_order($order_id);

                if ($wishlist && $order) {
                    $items = $order->get_items();

                    if (!empty($items)) {
                        foreach ($items as $item) {
                            $prod_id = $item['product_id'];
                            $wishlist->remove_product($prod_id);
                        }

                        $wishlist->save();
                    }
                }
            }

            delete_post_meta($order_id, '_yith_wcwl_visited_wishlist');
        }
        add_action('woocommerce_order_status_completed', 'yith_wcwl_delete_wishlist_item', 10, 1);
    }
}

// Remove /product/ and /brend/

function na_remove_slug($post_link, $post, $leavename)
{
    if (('portfolio-item' != $post->post_type && 'product' != $post->post_type) || 'publish' != $post->post_status) {
        return $post_link;
    }
    $post_link = str_replace('/brend/', '/', $post_link);
    return $post_link;
}
add_filter('post_type_link', 'na_remove_slug', 10, 3);

function change_slug_struct($query)
{
    if (!$query->is_main_query() || 2 != count($query->query) || !isset($query->query['page'])) {
        return;
    }

    if (!empty($query->query['name'])) {
        $query->set('post_type', array('post', 'portfolio-item', 'page'));
    } elseif (!empty($query->query['pagename']) && false === strpos($query->query['pagename'], '/')) {
        $query->set('post_type', array('post', 'portfolio-item', 'page'));

        // We also need to set the name query var since redirect_guess_404_permalink() relies on it.
        $query->set('name', $query->query['pagename']);
    }
}
add_action('pre_get_posts', 'change_slug_struct', 99);


/**
 * Remove password strength check.
 */
add_filter('woocommerce_min_password_strength', 'reduce_min_strength_password_requirement');
function reduce_min_strength_password_requirement($strength)
{
    // 3 => Strong (default) | 2 => Medium | 1 => Weak | 0 => Very Weak (anything).
    return 0;
}
add_action('wp_print_scripts', 'themeprefix_remove_password_strength', 100);
function themeprefix_remove_password_strength()
{
    if (wp_script_is('wc-password-strength-meter', 'enqueued')) {
        wp_dequeue_script('wc-password-strength-meter');
    }
}

/**
 * Hide shipping rates when free shipping is available.
 * Updated to support WooCommerce 2.6 Shipping Zones.
 *
 * @param array $rates Array of rates found for the package.
 * @return array
 */
function my_hide_shipping_when_free_is_available($rates)
{
    $free = array();
    foreach ($rates as $rate_id => $rate) {
        if ('free_shipping' === $rate->method_id) {
            $free[$rate_id] = $rate;
            break;
        }
    }
    return !empty($free) ? $free : $rates;
}
add_filter('woocommerce_package_rates', 'my_hide_shipping_when_free_is_available', 100);



// Povuci stanje robe:

/**
 * Get All orders IDs for a given product ID.
 *
 * @param  integer  $product_id (required)
 * @param  array    $order_status (optional) Default is 'wc-completed'
 *
 * @return array
 */
function get_orders_ids_by_product_id($product_id, $order_status = array('wc-completed'))
{
    global $wpdb;

    $results = $wpdb->get_col("
        SELECT order_items.order_id
        FROM {$wpdb->prefix}woocommerce_order_items as order_items
        LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta as order_item_meta ON order_items.order_item_id = order_item_meta.order_item_id
        LEFT JOIN {$wpdb->posts} AS posts ON order_items.order_id = posts.ID
        WHERE posts.post_type = 'shop_order'
        AND posts.post_status IN ( '" . implode("','", $order_status) . "' )
        AND order_items.order_item_type = 'line_item'
        AND order_item_meta.meta_key = '_product_id'
        AND order_item_meta.meta_value = '$product_id'
    ");

    return $results;
}


add_filter('cron_schedules', 'offline_sync_add_cron_interval');

function offline_sync_add_cron_interval($schedules)
{
    $schedules['five_minutes'] = array(
        'interval' => 300,
        'display' => esc_html__('Every Five Minutes'),
    );
    $schedules['ten_minutes'] = array(
        'interval' => 900,
        'display' => esc_html__('Every 15 Minutes'),
    );
    return $schedules;
}


//add_action('sync_with_offline_store_hook', 'sync_with_offline_store', 10, 2);
if (!wp_next_scheduled('sync_with_offline_store_hook')) {
//    wp_schedule_event(time(), 'ten_minutes', 'sync_with_offline_store_hook');
}
function sync_with_offline_store()
{
	return;
	
    $url = 'http://h01.itproconsulting.org:8085/pantheon_api_lunaris/request?action=lager';
    $username = 'pantheon';
    $password = 'lunarisAPI2021+';
    $response = wp_remote_post(
        $url,
        array(
            'method'      => 'POST',
            'timeout'     => 45,
            'redirection' => 45,
            'body'      => '{}',
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Basic ' . base64_encode($username . ':' . $password),
            )
        )
    );

    if (is_wp_error($response)) {
        $error_message = $response->get_error_message();
        wp_mail('goranefbl@gmail.com', 'sajt API problem', $error_message);
    } else {
        $response = json_decode($response['body'])->lager;
        $products = wc_get_products(array('status' => 'publish', 'limit' => -1));

        foreach ($products as $product) {
            $sku = $product->get_sku();
            $id = $product->get_id();
            foreach ($response as $zalihe) {
                if ($sku == $zalihe->ID) {
                    $statuses = array('wc-processing');
                    $orders_ids = get_orders_ids_by_product_id($id, $statuses);
                    $nova_zaliha = $zalihe->zalihe[0]->zaliha;
                    wc_update_product_stock($product, intval($nova_zaliha) - count($orders_ids));
                    update_post_meta($id, 'zadnji_update', date('m/d/Y H:i:s', strtotime('+1 hours')));
                }
            }
        }
    }
}

/**
 * Remove the generated product schema markup from Product Category and Shop pages.
 */
function wc_remove_product_schema_product_archive()
{
    remove_action('woocommerce_shop_loop', array(WC()->structured_data, 'generate_product_data'), 10, 0);
}
add_action('woocommerce_init', 'wc_remove_product_schema_product_archive');

add_filter('woocommerce_get_catalog_ordering_args', 'bbloomer_first_sort_by_stock_amount', 9999);

function bbloomer_first_sort_by_stock_amount($args)
{
    $args['orderby'] = 'meta_value';
    $args['meta_key'] = '_stock_status';
    return $args;
}




add_filter('wp_get_attachment_image_attributes', 'change_attachement_image_attributes', 20, 2);

function change_attachement_image_attributes($attr, $attachment)
{
    // Get post parent
    $parent = get_post_field('post_parent', $attachment);

    // Get post type to check if it's product
    $type = get_post_field('post_type', $parent);
    if ($type != 'product') {
        return $attr;
    }

    if (isset($attr['class']) && 'custom-logo' === $attr['class']) {
        return $attr;
    }

    if (isset($attr['alt']) && $attr['alt'] != '') {
        return $attr;
    }

    /// Get title
    $title = get_post_field('post_title', $parent);

    $attr['alt'] = $title;
    $attr['title'] = $title;

    return $attr;
}

add_action('woocommerce_product_thumbnails', 'lunaris_new_product', 3);
function lunaris_new_product()
{
    global $product;
    $datetime_created  = $product->get_date_created();
    $timestamp_created = $datetime_created->getTimestamp();

    $datetime_now      = new WC_DateTime();
    $timestamp_now     = $datetime_now->getTimestamp();

    $time_delta        = $timestamp_now - $timestamp_created;
    $thirty_days        = 45 * 24 * 60 * 60;

    if ($time_delta < $thirty_days) {
        echo '<img src="https://lunaris.ba/wp-content/uploads/2023/09/novo.png" style="position:absolute; top:-21px; max-width:112px; height:auto; right:-21px; z-index:9;" />';
    }
}

add_action('woocommerce_single_product_summary', 'lunaris_shipping_info', 25);

function lunaris_shipping_info()
{
    echo "<span style='display: inline-block; font-size: 14px; font-weight: 600; padding:8px 16px; margin-top:16px; background:#efeff0;'>Sve narudžbe primljene do 13:00 sati radnim danom, šaljemo isti dan.</span>";
}

add_action('woocommerce_single_product_summary', 'lunaris_free_shipping_info', 26);

function lunaris_free_shipping_info()
{
    global $product;
    if (current_user_can('edit_posts')) {
        $price = $product->get_price();
        if (floatval($price) > 200) {
            echo "<span style='display: inline-block; font-size: 14px; font-weight: 600; padding:8px 16px; margin-top:16px; background:#efeff0; color: red;'>Besplatna dostava.</span>";
        }
    }
}



// Add custom shortcode for displaying products by IDs
function custom_products_shortcode($atts)
{
    // Extract shortcode attributes
    $atts = shortcode_atts(
        array(
            'ids' => '', // IDs of the products separated by commas
        ),
        $atts,
        'custom_products'
    );

    // Extract IDs from shortcode attribute
    $product_ids = explode(',', $atts['ids']);
    $product_ids = array_map('intval', $product_ids); // Ensure IDs are integers

    // Query arguments
    $args = array(
        'post_type'      => 'product',
        'post__in'       => $product_ids,
        'posts_per_page' => 4, // Limit to 4 products
    );

    // Query products
    $products_query = new WP_Query($args);

    // Output products
    ob_start();
    if ($products_query->have_posts()) {
        echo '<div class="qodef-woo-product-list qodef-item-layout--info-below-centered qodef-gutter--small">';
        echo '<ul class="products columns-4">';
        while ($products_query->have_posts()) {
            $products_query->the_post();
            wc_get_template_part('content', 'product'); // Use WooCommerce product template
        }
        echo '</ul>';
        echo '</div>';
    } else {
        echo 'No products found';
    }
    wp_reset_postdata();

    return ob_get_clean();
}
add_shortcode('lunaris_proizvodi', 'custom_products_shortcode');


add_filter('rank_math/json_ld', function ($data, $jsonld) {
    if (empty($data['richSnippet']) || !in_array($data['richSnippet']['@type'], ['Product', 'ProductGroup'])) {
        return $data;
    }

    $data['shippingDetails'] = [
        '@context' => 'https://schema.org/',
        '@type' => 'OfferShippingDetails',
        '@id' => '#shipping_policy',
        'deliveryTime' => [
            '@type' => 'ShippingDeliveryTime',
            'handlingTime' => [
                '@type' => 'QuantitativeValue',
                'minValue' => 0,
                'maxValue' => 1,
                'unitCode' => 'DAY',
            ],
            'transitTime' => [
                '@type' => 'QuantitativeValue',
                'minValue' => 1,
                'maxValue' => 2,
                'unitCode' => 'DAY',
            ],
            'cutOffTime' => '13:00:00',
        ],
        'shippingRate' => [
            '@type' => 'MonetaryAmount',
            'value' => 8.00,
            'currency' => 'BAM',
        ],
        'shippingDestination' => [
            '@type' => 'DefinedRegion',
            'addressCountry' => 'BA',
        ],
    ];

    $data['hasMerchantReturnPolicy'] = [
        '@context' => 'https://schema.org/',
        '@type' => 'MerchantReturnPolicy',
        '@id' => '#merchant_policy',
        'applicableCountry' => 'BA',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays' => 15,
        'returnMethod' => 'https://schema.org/ReturnByMail',
        'returnFees' => 'https://schema.org/FreeReturn',
    ];

    if ('Product' === $data['richSnippet']['@type']) {
        $data['richSnippet']['offers']['shippingDetails'] = ['@id' => '#shipping_policy'];
        $data['richSnippet']['offers']['hasMerchantReturnPolicy'] = ['@id' => '#merchant_policy'];
        return $data;
    }

    if (empty($data['richSnippet']['hasVariant'])) {
        return $data;
    }

    foreach ($data['richSnippet']['hasVariant'] as $key => $value) {
        if (empty($value['offers'])) {
            continue;
        }
        $data['richSnippet']['hasVariant'][$key]['offers']['shippingDetails'] = ['@id' => '#shipping_policy'];
        $data['richSnippet']['hasVariant'][$key]['offers']['hasMerchantReturnPolicy'] = ['@id' => '#merchant_policy'];
    }

    return $data;
}, 99, 2);


add_filter( 'woocommerce_loop_add_to_cart_args', 'remove_rel', 10, 2 );
function remove_rel( $args, $product ) {
    unset( $args['attributes']['rel'] );

    return $args;
}


// Remove feed URLs from the header
function disable_feed_links() {
	remove_action('wp_head', 'feed_links', 2);
	remove_action('wp_head', 'feed_links_extra', 3);
}
add_action('init', 'disable_feed_links');

// Redirect feed requests to the original page
function redirect_feed_requests_to_original_page($query) {
	if ($query->is_feed) {
		global $wp;
		$current_url = home_url(add_query_arg(array(), $wp->request));
		$original_url = preg_replace('/\/feed(\/.*|$)/', '', $current_url);
		wp_redirect($original_url, 301);
		exit;
	}
}
add_action('parse_query', 'redirect_feed_requests_to_original_page');


add_action( 'wp_print_styles', 'my_deregister_styles', 100 );
function my_deregister_styles()    { 
    if(!is_user_logged_in(  )) {
       wp_deregister_style( 'dashicons' ); 
    } 
}



function remove_href_attribute_from_thumbnail_html( $html, $attachment_id ) {
    // Remove the href attribute from the <a> tag
    $html = preg_replace( '/(<a\b[^>]*?)\s*href="[^"]*"/i', '$1', $html );
    return $html;
}

// Apply the filter to the WooCommerce single product image thumbnail HTML
add_filter( 'woocommerce_single_product_image_thumbnail_html', 'remove_href_attribute_from_thumbnail_html', 10, 2 );

add_filter('register_taxonomy_args', 'change_product_tag_slug', 10, 2);
function change_product_tag_slug($args, $taxonomy) {
    if ('product_tag' === $taxonomy) {
        $args['rewrite']['slug'] = 't';
    }
    return $args;
}



add_action('rest_api_init', function () {
    register_rest_route('pantheon/v1', '/update-stock', array(
        'methods' => 'POST',
        'callback' => 'update_stock_callback',
        'permission_callback' => 'check_api_key',
    ));
});

function check_api_key($request) {
    $api_key = $request->get_param('api_key');
    return $api_key === 'optimus';
}

function update_stock_callback($request) {
    // Rate limit: skip if already ran within the last 60 seconds
    if (get_transient('pantheon_stock_update_lock')) {
        return new WP_REST_Response(array('status' => 'skipped', 'message' => 'Rate limited — try again in 60 seconds'), 200);
    }
    set_transient('pantheon_stock_update_lock', true, 60);

    $items = $request->get_json_params();
    if (!is_array($items)) {
        return new WP_Error('invalid_input', 'Input must be an array of items', array('status' => 400));
    }

    // Build product_id => processing_quantity map in a single DB query
    $processing_map = get_processing_quantities_map();

    $results = array();

    foreach ($items as $item) {
        if (!isset($item['sku']) || !isset($item['quantity'])) {
            continue;
        }

        $product_id = wc_get_product_id_by_sku($item['sku']);

        if (!$product_id) {
            $results[] = array(
                'sku'     => $item['sku'],
                'status'  => 'error',
                'message' => 'Product not found',
            );
            continue;
        }

        $product            = wc_get_product($product_id);
        $processing_quantity = $processing_map[$product_id] ?? 0;
        $new_quantity        = max(0, $item['quantity'] - $processing_quantity);

        $product->set_stock_quantity($new_quantity);
        $product->save();

        $results[] = array(
            'sku'          => $item['sku'],
            'status'       => 'success',
            'new_quantity' => $new_quantity,
        );
    }

    return new WP_REST_Response($results, 200);
}

function get_processing_quantities_map() {
    global $wpdb;

    $rows = $wpdb->get_results("
        SELECT
            oim_product.meta_value AS product_id,
            SUM(oim_qty.meta_value) AS total_qty
        FROM {$wpdb->prefix}woocommerce_order_items oi
        INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_product
            ON oi.order_item_id = oim_product.order_item_id
            AND oim_product.meta_key = '_product_id'
        INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_qty
            ON oi.order_item_id = oim_qty.order_item_id
            AND oim_qty.meta_key = '_qty'
        INNER JOIN {$wpdb->posts} p
            ON oi.order_id = p.ID
            AND p.post_status = 'wc-processing'
        WHERE oi.order_item_type = 'line_item'
        GROUP BY oim_product.meta_value
    ");

    $map = array();
    foreach ($rows as $row) {
        $map[(int) $row->product_id] = (int) $row->total_qty;
    }
    return $map;
}



function fetch_product_by_sku() {
    $sku = $_POST['sku'];
    $product_id = wc_get_product_id_by_sku($sku);
    
    if ($product_id) {
        $product = wc_get_product($product_id);
        echo 'Naziv Proizvoda: ' . $product->get_name() . '<br>';
        echo 'Stanje: ' . $product->get_stock_quantity();
    } else {
        echo 'Product not found';
    }
    
    wp_die();
}
add_action('wp_ajax_fetch_product_by_sku', 'fetch_product_by_sku');
add_action('wp_ajax_nopriv_fetch_product_by_sku', 'fetch_product_by_sku');

function decrease_product_quantity() {
    $sku = $_POST['sku'];
    $product_id = wc_get_product_id_by_sku($sku);
    
    if ($product_id) {
        $product = wc_get_product($product_id);
        $current_stock = $product->get_stock_quantity();
        
        if ($current_stock > 0) {
            $new_stock = $current_stock - 1;
            wc_update_product_stock($product, $new_stock);
            echo 'Stock decreased. New stock: ' . $new_stock;
        } else {
            echo 'Cannot decrease stock. Current stock is 0.';
        }
    } else {
        echo 'Product not found';
    }
    
    wp_die();
}
add_action('wp_ajax_decrease_product_quantity', 'decrease_product_quantity');
add_action('wp_ajax_nopriv_decrease_product_quantity', 'decrease_product_quantity');


// Besplatno praznicno pakovanje 

add_action( 'woocommerce_after_order_notes', 'add_custom_checkout_field' );

function add_custom_checkout_field( $checkout ) {
    woocommerce_form_field( 'holiday_packaging', array(
        'type'          => 'checkbox',
        'class'         => array('form-row-wide'),
        'label'         => __('Želim besplatno pakovanje', 'woocommerce'),
        'required'      => false,
    ), $checkout->get_value( 'holiday_packaging' ));
}

add_action( 'woocommerce_checkout_update_order_meta', 'save_custom_checkout_field' );

function save_custom_checkout_field( $order_id ) {
    if ( ! empty( $_POST['holiday_packaging'] ) ) {
        update_post_meta( $order_id, 'Holiday Packaging', 'Yes' );
    }
}

add_action( 'woocommerce_admin_order_data_after_billing_address', 'display_custom_field_in_admin_order' );

function display_custom_field_in_admin_order( $order ){
    $holiday_packaging = get_post_meta( $order->get_id(), 'Holiday Packaging', true );
    if( $holiday_packaging ) {
        echo '<p><strong>'.__('Holiday Packaging').':</strong> ' . $holiday_packaging . '</p>';
    }
}



// Clear Kinsta cache on processing.
function clear_product_cache_on_new_order($order_id) {
    if (!$order_id) {
        return;
    }

    $order = wc_get_order($order_id);

    // Check if the order status is 'processing'
    if ($order->get_status() !== 'processing') {
        return;
    }

    // Loop through order items
    foreach ($order->get_items() as $item_id => $item) {
        $product = $item->get_product();
        if (!$product) {
            continue;
        }

        $product_slug = $product->get_slug();

        // URLs to clear cache
        $urls = array(
            "https://lunaris.ba/kinsta-clear-mobile-cache/{$product_slug}/",
            "https://lunaris.ba/kinsta-clear-cache/{$product_slug}/"
        );

        // Make requests to clear cache
        foreach ($urls as $url) {
            wp_remote_get($url, array(
                'timeout' => 5,
                'sslverify' => false
            ));
        }
    }
}

add_action('woocommerce_new_order', 'clear_product_cache_on_new_order', 10, 1);



add_filter('woocommerce_related_products', function($related_posts, $product_id, $args){

    // keep only instock
    $related_posts = array_values(array_filter($related_posts, function($id){
        $p = wc_get_product($id);
        return $p && $p->is_in_stock();
    }));

    // force max 4
    return array_slice($related_posts, 0, 4);

}, 100, 3);

add_action('init', function() {
    remove_action('konsept_action_before_wrapper_close_tag', 'konsept_core_load_back_to_top');
});

add_filter('gettext', function($translated, $text, $domain) {
    if ($domain === 'konsept' || $domain === 'konsept-core') {
        if ($text === 'Read More') return 'Pročitaj više';
        if ($text === 'Load More') return 'Učitaj još';
    }
    return $translated;
}, 10, 3);

add_action('wp_footer', function() {
    if (!function_exists('is_product') || !is_product()) return;

    global $product;
    if (!$product instanceof WC_Product) $product = wc_get_product(get_the_ID());
    if (!$product || !$product->is_purchasable() || !$product->is_in_stock()) return;
    ?>
    <div id="lunaris-sticky-buy" aria-hidden="true">
        <div class="lsb-info">
            <div class="lsb-title"><?php echo esc_html($product->get_name()); ?></div>
            <div class="lsb-price"><?php echo $product->get_price_html(); ?></div>
        </div>
        <div class="lsb-actions">
            <button type="button" class="lsb-btn lsb-buy">Kupi odmah</button>
            <button type="button" class="lsb-btn lsb-cart">Dodaj u košaricu</button>
        </div>
    </div>
    <style>
        #lunaris-sticky-buy {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 9990;
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 10px 12px;
            background: #fff;
            box-shadow: 0 -4px 16px rgba(0,0,0,0.12);
            transform: translateY(110%);
            transition: transform 0.25s ease;
            color: #39303f;
        }
        #lunaris-sticky-buy.is-visible { transform: translateY(0); }
        #lunaris-sticky-buy .lsb-info { display: none; }
        #lunaris-sticky-buy .lsb-actions {
            display: flex;
            gap: 8px;
            flex: 1;
        }
        #lunaris-sticky-buy .lsb-btn {
            flex: 1;
            min-height: 48px;
            padding: 12px 16px;
            border: 0;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            font-family: inherit;
            line-height: 1.2;
        }
        #lunaris-sticky-buy .lsb-cart { background: #fb767e; color: #fff; }
        #lunaris-sticky-buy .lsb-buy  { background: #ffe78f; color: #39303f; }
        #lunaris-sticky-buy .lsb-btn:hover { opacity: 0.9; }
        body.lsb-active { padding-bottom: 76px; }
        @media (max-width: 480px) {
            #lunaris-sticky-buy .lsb-btn { padding: 12px 10px; }
        }
        @media (min-width: 769px) {
            #lunaris-sticky-buy {
                left: auto;
                right: 16px;
                bottom: 16px;
                width: auto;
                padding: 8px;
                gap: 8px;
                background: transparent;
                box-shadow: none;
            }
            #lunaris-sticky-buy .lsb-actions { flex: 0 0 auto; }
            #lunaris-sticky-buy .lsb-btn {
                flex: 0 0 auto;
                min-width: 180px;
                min-height: 44px;
                padding: 10px 22px;
                box-shadow: 0 8px 24px rgba(0,0,0,0.32);
            }
            body.lsb-active { padding-bottom: 0; }
        }
    </style>
    <script>
    (function(){
        var bar = document.getElementById('lunaris-sticky-buy');
        if (!bar) return;
        var cartBtn = bar.querySelector('.lsb-cart');
        var buyBtn  = bar.querySelector('.lsb-buy');
        var ticking = false;
        function update() {
            ticking = false;
            var show = window.scrollY > 100;
            bar.classList.toggle('is-visible', show);
            document.body.classList.toggle('lsb-active', show);
            bar.setAttribute('aria-hidden', show ? 'false' : 'true');
        }
        window.addEventListener('scroll', function(){
            if (!ticking) { requestAnimationFrame(update); ticking = true; }
        }, { passive: true });
        update();

        cartBtn.addEventListener('click', function(e){
            e.preventDefault();
            var target = document.querySelector('form.cart .single_add_to_cart_button')
                      || document.querySelector('.single_add_to_cart_button');
            if (target) target.click();
        });
        buyBtn.addEventListener('click', function(e){
            e.preventDefault();
            var target = document.querySelector('.kupi-odmah');
            if (target) target.click();
        });
    })();
    </script>
    <?php
});


/* =========================================================================
 * Komadići sreće: besplatna dostava kada je u korpi slikovnica sa tagom
 * "komadici-srece" (latinica / ćirilica), bez obzira na iznos korpe.
 * ========================================================================= */
define('LUNARIS_KS_TAG', 'komadici-srece');

function lunaris_ks_cart_has_tagged_product()
{
    if (!function_exists('WC') || !WC()->cart || !did_action('wp_loaded')) return false;
    foreach (WC()->cart->get_cart() as $item) {
        $pid = !empty($item['product_id']) ? $item['product_id'] : 0;
        if ($pid && has_term(LUNARIS_KS_TAG, 'product_tag', $pid)) return true;
    }
    return false;
}

function lunaris_ks_products()
{
    $ids = get_posts([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 4,
        'fields'         => 'ids',
        'orderby'        => 'title',
        'order'          => 'DESC', // latinica prije ćirilice
        'tax_query'      => [['taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => LUNARIS_KS_TAG]],
    ]);
    $products = [];
    foreach ($ids as $id) {
        $p = wc_get_product($id);
        if ($p && $p->is_purchasable() && $p->is_in_stock()) $products[] = $p;
    }
    return $products;
}

// 1) Funkcionalnost: free_shipping metoda postaje dostupna ako je slikovnica u korpi.
add_filter('woocommerce_shipping_free_shipping_is_available', function ($available, $package) {
    if ($available) return $available;
    foreach (($package['contents'] ?? []) as $item) {
        if (!empty($item['product_id']) && has_term(LUNARIS_KS_TAG, 'product_tag', $item['product_id'])) return true;
    }
    return $available;
}, 20, 2);

// 2) Free Shipping Bar plugin: prikaži "otključano" kada je slikovnica u korpi.
add_filter('option_wcfsb_settings', function ($settings) {
    if (is_admin() && !wp_doing_ajax()) return $settings;
    if (wp_doing_ajax() && isset($_REQUEST['action']) && $_REQUEST['action'] === 'wcfsb_save_settings') return $settings;
    if (!is_array($settings) || empty($settings['goals']) || !lunaris_ks_cart_has_tagged_product()) return $settings;
    foreach ($settings['goals'] as &$goal) {
        if (($goal['type'] ?? '') === 'free_shipping') $goal['threshold'] = 0;
    }
    unset($goal);
    return $settings;
});

// 3) UI: ponuda u korpi i na checkoutu dok dostava nije besplatna.
function lunaris_ks_should_show_offer()
{
    if (!WC()->cart || WC()->cart->is_empty() || !WC()->cart->needs_shipping()) return false;
    if (lunaris_ks_cart_has_tagged_product()) return false;
    foreach (WC()->shipping()->get_packages() as $package) {
        foreach (($package['rates'] ?? []) as $rate) {
            if ($rate->method_id === 'free_shipping' || (float) $rate->cost == 0) return false;
        }
    }
    return true;
}

function lunaris_ks_offer_html()
{
    $products = lunaris_ks_products();
    if (!$products) return '';
    $base = is_checkout() ? wc_get_checkout_url() : wc_get_cart_url();
    ob_start(); ?>
    <div class="lunaris-ks-offer">
        <div class="lks-head">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            <span>Dodajte slikovnicu <strong>„Komadići sreće“</strong> i dostava je <strong>BESPLATNA!</strong></span>
        </div>
        <div class="lks-items">
            <?php foreach ($products as $p) : ?>
                <div class="lks-item">
                    <a class="lks-img" href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo $p->get_image('woocommerce_gallery_thumbnail'); ?></a>
                    <div class="lks-info">
                        <a class="lks-name" href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo esc_html($p->get_name()); ?></a>
                        <span class="lks-price"><?php echo $p->get_price_html(); ?></span>
                    </div>
                    <a class="lks-add" rel="nofollow" href="<?php echo esc_url(add_query_arg('add-to-cart', $p->get_id(), $base)); ?>">Dodaj</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function lunaris_ks_offer_row()
{
    if (!lunaris_ks_should_show_offer()) return;
    $html = lunaris_ks_offer_html();
    if ($html) echo '<tr class="lunaris-ks-row"><td colspan="2">' . $html . '</td></tr>';
}
add_action('woocommerce_cart_totals_after_shipping', 'lunaris_ks_offer_row');
add_action('woocommerce_review_order_after_shipping', 'lunaris_ks_offer_row');

add_action('wp_head', function () {
    if (!function_exists('is_cart') || (!is_cart() && !is_checkout())) return; ?>
    <style>
        .lunaris-ks-row td { padding: 12px 0 !important; border: 0 !important; }
        .lunaris-ks-row td::before { display: none !important; }
        .lunaris-ks-offer { background: #d8f3f7; border-radius: 8px; padding: 14px; color: #39303f; text-align: left; }
        .lunaris-ks-offer .lks-head { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; line-height: 1.4; margin-bottom: 10px; }
        .lunaris-ks-offer .lks-head svg { flex: 0 0 auto; margin-top: 1px; }
        .lunaris-ks-offer .lks-items { display: flex; flex-direction: column; gap: 8px; }
        .lunaris-ks-offer .lks-item { display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 6px; padding: 8px; }
        .lunaris-ks-offer .lks-img { flex: 0 0 48px; }
        .lunaris-ks-offer .lks-img img { width: 48px !important; height: 48px; object-fit: cover; border-radius: 4px; display: block; margin: 0 !important; }
        .lunaris-ks-offer .lks-info { flex: 1; min-width: 0; display: flex; flex-direction: column; font-size: 13px; line-height: 1.3; }
        .lunaris-ks-offer .lks-name { color: #39303f; font-weight: 600; text-decoration: none; }
        .lunaris-ks-offer .lks-price { font-size: 13px; }
        .lunaris-ks-offer .lks-add { flex: 0 0 auto; background: #39303f; color: #fff !important; font-size: 13px; font-weight: 600; padding: 7px 14px; border-radius: 4px; text-decoration: none; white-space: nowrap; }
        .lunaris-ks-offer .lks-add:hover { opacity: .85; }
    </style>
<?php });

// "Pošiljka 1" -> "Pošiljka" (sajt uvijek ima samo jednu pošiljku)
add_filter('woocommerce_shipping_package_name', function ($name) {
    return 'Pošiljka';
}, 20);
