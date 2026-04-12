<?php
// Hook to include additional content before page header
do_action( 'konsept_action_before_page_header' );
?>
<header id="qodef-page-header">
	<?php
	// Hook to include additional content before page header inner
	do_action( 'konsept_action_before_page_header_inner' );
	?>
	<div id="qodef-page-header-inner" class="qodef-content-grid">
		<?php
		// Include module content template
		echo apply_filters( 'konsept_filter_header_content_template', konsept_get_template_part( 'header', 'templates/header-content' ) ); ?>
	</div>
	<?php
	// Hook to include additional content after page header inner
	do_action( 'konsept_action_after_page_header_inner' );
	?>
</header>