			</div><!-- close #qodef-page-inner div from header.php -->
		</div><!-- close #qodef-page-outer div from header.php -->
		<?php
		// Hook to include page footer template
		do_action( 'konsept_action_page_footer_template' );
		
		// Hook to include additional content before wrapper close tag
		do_action( 'konsept_action_before_wrapper_close_tag' );
		?>

	</div><!-- close #qodef-page-wrapper div from header.php -->

	<?php
	// Hook to include additional content before body tag closed
	do_action( 'konsept_action_before_body_tag_close' );
	?>
<?php wp_footer(); ?>

<script type="text/javascript">window.$crisp=[];window.CRISP_WEBSITE_ID="6b4d1a0e-f247-4474-ae73-889cff17d700";(function(){d=document;s=d.createElement("script");s.src="https://client.crisp.chat/l.js";s.async=1;d.getElementsByTagName("head")[0].appendChild(s);})();</script>


</body>
</html>