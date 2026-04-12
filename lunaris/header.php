<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	
	<?php if ( is_singular() && pings_open( get_queried_object() ) ) { ?>
		<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">
	<?php } ?>

	<?php wp_head(); ?>
	<meta name="facebook-domain-verification" content="l18nve3ksi1rppv10a362pih8xn4wd" />
	<!-- 
	<script async src="https://www.googletagmanager.com/gtag/js?id=G-3S4BMCXHXP"></script>
	<script>
	  window.dataLayer = window.dataLayer || [];
	  function gtag(){dataLayer.push(arguments);}
	  gtag('js', new Date());

	  gtag('config', 'G-3S4BMCXHXP');
	</script>
Google tag (gtag.js) -->
	
</head>
<body <?php body_class(); ?> itemscope itemtype="https://schema.org/WebPage">
	<?php
    if ( function_exists( 'wp_body_open' ) ) {
        wp_body_open();
    }
	// Hook to include additional content after body tag open
	do_action( 'konsept_action_after_body_tag_open' );
	?>
	<div id="qodef-page-wrapper" class="<?php echo esc_attr( konsept_get_page_wrapper_classes() ); ?>">
		<?php
		// Hook to include page header template
		do_action( 'konsept_action_page_header_template' ); ?>
		<div id="qodef-page-outer">
			<?php
			// Include title template
			get_template_part( 'title' );
			
			// Hook to include additional content before page inner content
            do_action( 'konsept_action_before_page_inner' ); ?>
			<div id="qodef-page-inner" class="<?php echo esc_attr( konsept_get_page_inner_classes() ); ?>">