<?php
/*
Template Name: SKU Inventory Management
*/

get_header();
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main">
        <div class="sku-inventory-form">
            <input type="text" id="sku-input" placeholder="Unesi SKU">
            <button id="fetch-product">Povuci Proizvod</button>
            <div id="product-info"></div>
            <button id="decrease-quantity" style="display:none;">Smanji količinu</button>
        </div>
    </main>
</div>

<script>
	jQuery(document).ready(function($) {
		$('#fetch-product').on('click', function() {
			var sku = $('#sku-input').val();
			$.ajax({
				url: '<?php echo admin_url('admin-ajax.php'); ?>',
				type: 'POST',
				data: {
					action: 'fetch_product_by_sku',
					sku: sku
				},
				success: function(response) {
					$('#product-info').html(response);
					$('#decrease-quantity').show();
				}
			});
		});

		$('#decrease-quantity').on('click', function() {
			var sku = $('#sku-input').val();
			$.ajax({
				url: '<?php echo admin_url('admin-ajax.php'); ?>',
				type: 'POST',
				data: {
					action: 'decrease_product_quantity',
					sku: sku
				},
				success: function(response) {
					alert(response);
				}
			});
		});
	});
</script>

<?php
get_footer();
