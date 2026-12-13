<?php

class WPGens_ST_NinjaForms
{
    public function __construct()
    {
        add_action('ninja_forms_after_submission', array($this, 'process_form_submission'));
    }

    public function process_form_submission($form_data)
    {
        // Check if this is the specific form you want to process
        if ($form_data['form_id'] != 1) {
            return;
        }

        // Create WooCommerce order
        $order = $this->create_wc_order($form_data);

        if ($order) {
            $this->save_source_tracker_meta($order->get_id());
			// Save customer data to cookie
			$this->save_customer_data_to_cookie($form_data);
        }
    }
	
	private function save_customer_data_to_cookie($form_data)
	{
		$customer_data = array(
			'name' => $this->get_field_value($form_data, 'ime'),
			'email' => $this->get_field_value($form_data, 'email'),
			'phone' => $this->get_field_value($form_data, 'telefon'),
			'address' => $this->get_field_value($form_data, 'adresa')
		);

		// Encode the data as JSON and save it in a cookie that expires in 30 days
		setcookie('customer_data', json_encode($customer_data), time() + (30 * 24 * 60 * 60), '/');
	}

    private function create_wc_order($form_data)
    {
        // Extract customer details from the form data
        $customer_name = $this->get_field_value($form_data, 'ime');
        $customer_email = $this->get_field_value($form_data, 'email');
        $customer_email = $customer_email ? $customer_email : 'info@lunaris.ba'; // Use default email if not provided
        $customer_phone = $this->get_field_value($form_data, 'telefon');
        $customer_address = $this->get_field_value($form_data, 'adresa');
        $customer_note = $this->get_field_value($form_data, 'napomena');
        $product_id = $this->get_field_value($form_data, 'product');

        // Create a new WooCommerce order
        $order = wc_create_order();

        // Set customer details
        $order->set_billing_first_name($customer_name);
        $order->set_billing_email($customer_email);
        $order->set_billing_phone($customer_phone);
        $order->set_billing_address_1($customer_address);

        // Add customer note
        if (!empty($customer_note)) {
            $order->add_order_note($customer_note, 1, true); // 1 for customer note, false for not being private
        }

        // Add product to the order
        if ($product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                $order->add_product($product, 1); // Add 1 quantity of the product
            }
        }

		// Komadići sreće: slikovnica sa tagom u narudžbi = besplatna dostava
		$ks_tag = defined('LUNARIS_KS_TAG') ? LUNARIS_KS_TAG : 'komadici-srece';
		$ks_free_shipping = $product_id && has_term($ks_tag, 'product_tag', $product_id);

		// Dodatak iz popupa: kupac je odabrao slikovnicu (provjeravamo tag, da se ne može podmetnuti drugi proizvod)
		$ks_id = absint($this->get_field_value($form_data, 'komadici'));
		if ($ks_id && $ks_id != $product_id && has_term($ks_tag, 'product_tag', $ks_id)) {
			$ks_product = wc_get_product($ks_id);
			if ($ks_product && $ks_product->is_purchasable() && $ks_product->is_in_stock()) {
				$order->add_product($ks_product, 1);
				$order->add_order_note('Kupac je u brzoj narudžbi dodao slikovnicu „Komadići sreće“ (besplatna dostava).');
				$ks_free_shipping = true;
			}
		}

		$order->calculate_totals(false); // Calculate totals without taxes first

		if ($ks_free_shipping && $order->get_total() < 150) {
			$shipping_item = new WC_Order_Item_Shipping();
			$shipping_item->set_method_title('Besplatna dostava');
			$shipping_item->set_method_id('free_shipping:2');
			$shipping_item->set_total(0);
			$order->add_item($shipping_item);
		} elseif ($order->get_total() < 150) {
			// Add flat rate shipping
			$shipping_item = new WC_Order_Item_Shipping();
			$shipping_item->set_method_title('Brza Pošta');
			$shipping_item->set_method_id('flat_rate:1');
			$shipping_item->set_total(8);
			$order->add_item($shipping_item);
		}

        // Calculate totals and save the order
        $order->calculate_totals();
        $order->save();
		
		$order->update_status('processing'); // This will trigger the processing order email

        return $order;
    }

    private function get_field_value($form_data, $field_name)
    {
        foreach ($form_data['fields'] as $field) {
            if ($field['key'] === $field_name) {
                return $field['value'];
            }
        }
        return '';
    }

    private function sanitize_array($array)
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->sanitize_array($value);
            } else {
                $array[$key] = sanitize_text_field($value);
            }
        }
        return $array;
    }
	
	public function save_source_tracker_meta($order_id)
	{
		$order = wc_get_order($order_id);

		// Save RFA visitor/session cookies
		$rfa_visitor = isset($_COOKIE['_rfa_vid']) ? sanitize_text_field($_COOKIE['_rfa_vid']) : '';
		$rfa_session = isset($_COOKIE['_rfa_sid']) ? sanitize_text_field($_COOKIE['_rfa_sid']) : '';

		if ($rfa_visitor) {
			$order->update_meta_data('_rfa_visitor_id', $rfa_visitor);
		}
		if ($rfa_session) {
			$order->update_meta_data('_rfa_session_id', $rfa_session);
		}

		$order->save();

		return $order_id;
	}
	

//     public function save_source_tracker_meta($order_id)
//     {
//         $disabled = get_option('wpgens_st_disable');

//         if ($disabled) {
//             return;
//         }
        
//         $last_touch = isset($_COOKIE['wpg_last']) ? json_decode(stripslashes($_COOKIE['wpg_last']), true) : null;
//         $first_touch = isset($_COOKIE['wpg_first']) ? json_decode(stripslashes($_COOKIE['wpg_first']), true) : null;
//         $unique_id = isset($_COOKIE['wpg_id']) ? sanitize_text_field($_COOKIE['wpg_id']) : null;

//         if (!$last_touch && !$first_touch) {
//             return;
//         }

//         $data_to_save = WPGens_ST\Includes\WPGens_ST_Config::getDataToSave();

//         $order = wc_get_order($order_id);

//         if ($unique_id) {
//             $order->update_meta_data('_wpg_id', $unique_id);
//         }

//         if ($last_touch) {
//             $last_touch = $this->sanitize_array($last_touch);
//             $order->update_meta_data('wpg_last', $last_touch);
//             foreach ($data_to_save as $key) {
//                 if (isset($last_touch[$key]) && $last_touch[$key] !== '') {
//                     $order->update_meta_data('_wpg_last_' . $key, $last_touch[$key]);
//                 }
//             }

//             // Extract and save click identifiers from the URL
//             if (isset($last_touch['url'])) {
//                 $url_components = parse_url($last_touch['url']);
//                 if (isset($url_components['query'])) {
//                     parse_str($url_components['query'], $params);
//                     $click_ids = ['gclid', 'fbclid', 'msclkid'];
//                     foreach ($click_ids as $id) {
//                         if (isset($params[$id])) {
//                             $order->update_meta_data('_wpg_last_' . $id, sanitize_text_field($params[$id]));
//                         }
//                     }
//                 }
//             }
//         }

//         if ($first_touch) {
//             $first_touch = $this->sanitize_array($first_touch);
//             $order->update_meta_data('wpg_first', $first_touch);
//             foreach ($data_to_save as $key) {
//                 if (isset($first_touch[$key]) && $first_touch[$key] !== '') {
//                     $order->update_meta_data('_wpg_first_' . $key, $first_touch[$key]);
//                 }
//             }

//             // Extract and save click identifiers from the URL
//             if (isset($first_touch['url'])) {
//                 $url_components = parse_url($first_touch['url']);
//                 if (isset($url_components['query'])) {
//                     parse_str($url_components['query'], $params);
//                     $click_ids = ['gclid', 'fbclid', 'msclkid'];
//                     foreach ($click_ids as $id) {
//                         if (isset($params[$id])) {
//                             $order->update_meta_data('_wpg_first_' . $id, sanitize_text_field($params[$id]));
//                         }
//                     }
//                 }
//             }
//         }
		
// 		// Save RFA visitor/session cookies
// 		$rfa_visitor = isset($_COOKIE['_rfa_vid']) ? sanitize_text_field($_COOKIE['_rfa_vid']) : '';
// 		$rfa_session = isset($_COOKIE['_rfa_sid']) ? sanitize_text_field($_COOKIE['_rfa_sid']) : '';

// 		if ($rfa_visitor) {
// 			$order->update_meta_data('_rfa_visitor_id', $rfa_visitor);
// 		}
// 		if ($rfa_session) {
// 			$order->update_meta_data('_rfa_session_id', $rfa_session);
// 		}

//         $order->save();

//         return $order_id;
//     }
}

function initialize_ninja_forms_integration() {
    new WPGens_ST_NinjaForms();
}
add_action('init', 'initialize_ninja_forms_integration');

add_action('woocommerce_before_add_to_cart_button', 'ubaci_kupi_dugme');
function ubaci_kupi_dugme()
{ 
?>
    <a href="#" class="kupi-odmah">Kupi odmah</a>
<?php
}

add_action('wp_footer', 'add_form_prefill_script');
function add_form_prefill_script() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var filled = false;
        var clickHandled = false;

        // Function to get cookie value
        function getCookie(name) {
            var value = "; " + document.cookie;
            var parts = value.split("; " + name + "=");
            if (parts.length == 2) return parts.pop().split(";").shift();
        }

        // Function to prefill the form
        function prefillForm() {
            if(filled === true) {
                return;
            }
            filled = true;
            var customerDataCookie = getCookie('customer_data');
            if (customerDataCookie && customerDataCookie.trim() !== '') {
                try {
                    var decodedCookie = decodeURIComponent(customerDataCookie);
                    var customerData = JSON.parse(decodedCookie);

                    // Prefill the form fields
                    if (customerData.name) $('#nf-field-8').val(customerData.name);
                    if (customerData.email) $('#nf-field-13').val(customerData.email);
                    if (customerData.phone) $('#nf-field-1').val(customerData.phone);
                    if (customerData.address) $('#nf-field-3').val(customerData.address);

                    // Trigger change event on the fields
                    $('#nf-field-8, #nf-field-13, #nf-field-1, #nf-field-3').trigger('change');

                } catch (e) {
                    console.error("Error parsing customer data cookie:", e);
                }
            } else {
                console.log("No customer data cookie found or cookie is empty");
            }
            
            // Add click event listener to the submit button
            $("#nf-field-4").on("click", handleSubmitClick);
        }

        function handleSubmitClick(e) {
            if (clickHandled) {
                return;
            }
            clickHandled = true;
            console.log('Form submitted');
            
            // Delay the Facebook event to ensure it fires after form submission
            setTimeout(function() {
                // Get the total value from a hidden field or calculate it
                var totalValue = parseFloat(jQuery(".product .summary .price .amount:first").text());
                var ksExtra = window.lunarisKsSelected || null; // Komadići sreće dodatak iz popupa
                var trackItems = [{ item_name: jQuery('.product_title').text(), price: totalValue }];
                if (ksExtra) {
                    totalValue += ksExtra.price;
                    trackItems.push({ item_name: ksExtra.name, price: ksExtra.price });
                }

                // Fire Facebook Pixel purchase event
                fbq('track', 'Purchase', {
                    value: totalValue,
                    currency: 'BAM' // Replace with your actual currency code
                });
				
				if (typeof gtag !== 'undefined') {
                    gtag('event', 'purchase', {
                        currency: 'BAM',
                        value: totalValue,
                        items: trackItems
                    });
                }
                
                console.log('Facebook Purchase event fired');
            }, 500);
        }

        // Function to check for Ninja Form and prefill
        function checkAndPrefillForm() {
            if ($('.nf-form-cont').length > 0) {
                setTimeout(prefillForm, 500);
            }
        }

        // Hook into Popup Maker's events
        $(document).on('pumAfterOpen', function(event) {
            checkAndPrefillForm();
            fbq('track', 'InitiateCheckout');
        });

        // Check on document ready for non-popup forms
        checkAndPrefillForm();

        // Hook into Ninja Forms' render event as well
        if (typeof nfRadio !== 'undefined') {
            nfRadio.channel('form').on('render:view', prefillForm);
        }
    });
    </script>
    <?php
}

/* =========================================================================
 * Komadići sreće u brzoj narudžbi (popup "Kupi odmah"):
 * ponuda za dodavanje slikovnice + besplatna dostava. Odabir ide u skriveno
 * Ninja Forms polje "komadici", a narudžbu pravi create_wc_order() iznad.
 * ========================================================================= */
add_action('wp_footer', 'lunaris_ks_quick_offer', 20);
function lunaris_ks_quick_offer()
{
    if (!function_exists('is_product') || !is_product() || !defined('LUNARIS_KS_TAG')) return;
    $product = wc_get_product(get_queried_object_id());
    if (!$product) return;

    $is_ks = has_term(LUNARIS_KS_TAG, 'product_tag', $product->get_id());
    $price = (float) $product->get_price();
    $offer = [];
    if (!$is_ks && $price < 150 && function_exists('lunaris_ks_products')) {
        foreach (lunaris_ks_products() as $p) {
            $parts = explode(' - ', $p->get_name());
            $offer[] = [
                'id'    => $p->get_id(),
                'name'  => $p->get_name(),
                'label' => mb_convert_case(trim(end($parts)), MB_CASE_TITLE, 'UTF-8'),
                'price' => (float) $p->get_price(),
                'img'   => wp_get_attachment_image_url($p->get_image_id(), 'woocommerce_gallery_thumbnail') ?: wc_placeholder_img_src(),
            ];
        }
    }
    if (!$is_ks && !$offer) return;

    $field_id = 0;
    foreach (Ninja_Forms()->form(1)->get_fields() as $f) {
        if ($f->get_setting('key') === 'komadici') $field_id = (int) $f->get_id();
    }

    $cfg = ['isKs' => $is_ks, 'price' => $price, 'shipping' => 8, 'offer' => $offer, 'fieldId' => $field_id];
    ?>
    <style>
        .lunaris-ks-quick { background: #d8f3f7; border-radius: 8px; padding: 14px; margin: 0 0 20px; color: #39303f; font-size: 14px; line-height: 1.4; }
        .lunaris-ks-quick .lkq-head { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 10px; }
        .lunaris-ks-quick .lkq-head svg { flex: 0 0 auto; margin-top: 1px; }
        .lunaris-ks-quick .lkq-items { display: flex; gap: 8px; }
        .lunaris-ks-quick .lkq-item { flex: 1 1 0; min-width: 0; display: flex; align-items: center; gap: 8px; background: #fff; border: 2px solid #fff; border-radius: 6px; padding: 8px; cursor: pointer; transition: border-color .15s; }
        .lunaris-ks-quick .lkq-item.is-selected { border-color: #39303f; }
        .lunaris-ks-quick .lkq-item img { width: 44px; height: 44px; object-fit: cover; border-radius: 4px; flex: 0 0 44px; margin: 0; }
        .lunaris-ks-quick .lkq-info { flex: 1; min-width: 0; display: flex; flex-direction: column; font-size: 13px; line-height: 1.25; }
        .lunaris-ks-quick .lkq-info strong { font-weight: 600; }
        .lunaris-ks-quick .lkq-btn { display: inline-block; margin-top: 4px; align-self: flex-start; background: #39303f; color: #fff; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 4px; }
        .lunaris-ks-quick .lkq-item.is-selected .lkq-btn { background: #10b981; }
        .lunaris-ks-quick .lkq-total { margin-top: 10px; font-weight: 600; }
        .lunaris-ks-quick .lkq-total .lkq-free { color: #0a7a55; }
        .lunaris-ks-quick .lkq-title { font-size: 17px; font-weight: 700; margin-bottom: 6px; }
        .lunaris-ks-quick .lkq-pitch { margin-top: 6px; font-size: 13px; }
        @media (max-width: 420px) { .lunaris-ks-quick .lkq-items { flex-direction: column; } }
    </style>
    <script>
    jQuery(function ($) {
        var cfg = <?php echo wp_json_encode($cfg); ?>;
        var truck = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>';
        window.lunarisKsSelected = null;

        function fmt(n) { return n.toFixed(2).replace('.', ',') + ' KM'; }
        function fmtShort(n) { return (Math.round(n * 100) / 100).toString().replace('.', ',') + ' KM'; }
        var minPrice = cfg.offer.length ? Math.min.apply(null, cfg.offer.map(function (o) { return o.price; })) : 0;
        function esc(s) { return $('<div>').text(s).html(); }

        function setField(val) {
            if (!cfg.fieldId) return;
            if (typeof nfRadio !== 'undefined') {
                var model = nfRadio.channel('fields').request('get:field', cfg.fieldId);
                if (model) model.set('value', val);
            }
            $('#nf-field-' + cfg.fieldId).val(val).trigger('change');
        }

        function renderTotal($box) {
            var sel = window.lunarisKsSelected;
            var total = cfg.price + (sel ? sel.price : 0);
            var html = sel
                ? 'Ukupno: ' + fmt(total) + ', <span class="lkq-free">dostava besplatna</span>'
                : 'Ukupno: ' + fmt(cfg.price) + ' + dostava ' + fmt(cfg.shipping);
            $box.find('.lkq-total').html(html);
            $box.find('.lkq-pitch').toggle(!sel);
        }

        function buildBox() {
            if (cfg.isKs) {
                return $('<div class="lunaris-ks-quick"><div class="lkq-head">' + truck + '<span>Dostava za ovu slikovnicu je <strong>BESPLATNA!</strong></span></div></div>');
            }
            var items = cfg.offer.map(function (p) {
                return '<div class="lkq-item" role="button" tabindex="0" data-id="' + p.id + '">' +
                    '<img src="' + esc(p.img) + '" alt="">' +
                    '<div class="lkq-info"><strong>' + esc(p.label) + '</strong><span>' + fmt(p.price) + '</span>' +
                    '<span class="lkq-btn">Dodaj</span></div></div>';
            }).join('');
            var $box = $('<div class="lunaris-ks-quick">' +
                '<div class="lkq-title">Kupujete praznične poklone?</div>' +
                '<div class="lkq-head">' + truck + '<span>Dodajte slikovnicu <strong>„Komadići sreće“</strong> i dostava je <strong>BESPLATNA!</strong></span></div>' +
                '<div class="lkq-items">' + items + '</div><div class="lkq-total"></div>' +
                '<div class="lkq-pitch">Umjesto da platite ' + fmtShort(cfg.shipping) + ' za poštarinu, za samo <strong>' + fmtShort(minPrice - cfg.shipping) + ' više</strong> dobijete još jedan poklon!</div></div>');
            renderTotal($box);
            return $box;
        }

        function inject() {
            $('.nf-form-cont').each(function () {
                var $form = $(this);
                if ($form.find('.lunaris-ks-quick').length) return;
                var $submit = $form.find('.submit-container').first();
                if (!$submit.length) return;
                var $anchor = $submit.closest('nf-field').length ? $submit.closest('nf-field') : $submit;
                var $box = buildBox();
                $anchor.before($box);
                if (window.lunarisKsSelected) {
                    $box.find('.lkq-item[data-id="' + window.lunarisKsSelected.id + '"]').addClass('is-selected').find('.lkq-btn').text('Dodano ✓');
                }
            });
        }

        $(document).on('click keydown', '.lunaris-ks-quick .lkq-item', function (e) {
            if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            var $item = $(this), id = parseInt($item.data('id'), 10);
            var $box = $item.closest('.lunaris-ks-quick');
            var wasSelected = $item.hasClass('is-selected');
            $box.find('.lkq-item').removeClass('is-selected').find('.lkq-btn').text('Dodaj');
            if (wasSelected) {
                window.lunarisKsSelected = null;
                setField('');
            } else {
                var p = cfg.offer.filter(function (o) { return o.id === id; })[0];
                window.lunarisKsSelected = p ? { id: p.id, name: p.name, price: p.price } : null;
                $item.addClass('is-selected').find('.lkq-btn').text('Dodano ✓');
                setField(p ? String(p.id) : '');
            }
            renderTotal($box);
        });

        if (typeof nfRadio !== 'undefined') {
            nfRadio.channel('form').on('render:view', function () { setTimeout(inject, 0); });
        }
        $(document).on('pumAfterOpen', function () { setTimeout(inject, 100); });
        setTimeout(inject, 1000);
    });
    </script>
    <?php
}
