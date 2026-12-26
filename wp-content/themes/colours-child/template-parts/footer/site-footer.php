<?php

defined( 'ABSPATH' ) || exit;
?>
<footer class="colours-site-footer">
	<div class="colours-site-footer__inner">
		<p class="colours-site-footer__copyright">
			<?php
			printf(
				/* translators: %1$s: Current year. */
				esc_html__( '© %1$s COLOURS', 'colours-child' ),
				esc_html( wp_date( 'Y' ) )
			);
			?>
		</p>
	</div>
</footer>
