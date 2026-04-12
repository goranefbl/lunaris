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
		
		$order->calculate_totals(false); // Calculate totals without taxes first

		// Check if order total is less than 200 BAM
		if ($order->get_total() < 150) {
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
                
                // Fire Facebook Pixel purchase event
                fbq('track', 'Purchase', {
                    value: totalValue,
                    currency: 'BAM' // Replace with your actual currency code
                });
				
				if (typeof gtag !== 'undefined') {
                    gtag('event', 'purchase', {
                        currency: 'BAM',
                        value: totalValue,
                        items: [{
                            item_name: jQuery('.product_title').text(),
                            price: totalValue
                        }]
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