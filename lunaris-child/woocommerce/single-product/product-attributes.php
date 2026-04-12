<?php
/**
 * Product attributes
 *
 * Used by list_attributes() in the products class.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/product-attributes.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! $product_attributes ) {
	return;
}
global $product;
?>
<table class="woocommerce-product-attributes shop_attributes">
	<?php 
	$materijal = get_post_meta($product->get_id(), 'materijal', true);
	if ( $materijal ) : 
	?>
	<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute_pa_uzrast">
		<th class="woocommerce-product-attributes-item__label">Materijal</th>
		<td class="woocommerce-product-attributes-item__value">
			<p><?php echo $materijal; ?></p>
		</td>
	</tr>
	<?php endif; ?>
	
	<?php 
	$dimenzije = get_post_meta($product->get_id(), 'dimenzije', true);
	if ( $dimenzije ) : 
	?>
	<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute_pa_uzrast">
		<th class="woocommerce-product-attributes-item__label">Dimenzije</th>
		<td class="woocommerce-product-attributes-item__value">
			<p><?php echo str_replace("##", "<br/>", $dimenzije); ?></p>
		</td>
	</tr>
	<?php endif; ?>
	<?php 
	// Categories
	$category_list = get_the_term_list($product->get_id(), 'product_cat', '', ', ');
	if ( $category_list ) {
		echo '<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute_pa_uzrast">';
		echo '<th class="woocommerce-product-attributes-item__label">' . _n( 'Kategorija:', 'Kategorije:', count(get_the_terms($product->get_id(), 'product_cat')), 'konsept' ) . '</th>';
		echo '<td class="woocommerce-product-attributes-item__value">' . $category_list . '</td>';
		echo '</tr>';
	}

	// Tags
	$tags = wc_get_product_tag_list( $product->get_id(), ', ', '<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute_pa_uzrast"><th class="woocommerce-product-attributes-item__label">' . _n( 'Tag:', 'Tagovi:', count( $product->get_tag_ids() ), 'konsept' ) . '</th><td class="woocommerce-product-attributes-item__value">', '</td></tr>' );
	if ( $tags ) {
		echo $tags;
	}
	?>
	<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute_pa_uzrast">
		<th class="woocommerce-product-attributes-item__label">SKU</th>
		<td class="woocommerce-product-attributes-item__value">
			<p>
				<?php echo esc_attr( $sku = $product->get_sku() ) ? $sku : esc_html__( 'N/A', 'konsept' ); ?>
			</p>
		</td>
	</tr>
</table>