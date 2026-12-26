<?php

defined( 'ABSPATH' ) || exit;

get_header();
?>

<div id="primary" <?php astra_primary_class(); ?>>
	<?php astra_primary_content_top(); ?>

	<main id="main" class="site-main colours-front-page">
		<?php get_template_part( 'template-parts/home/hero' ); ?>
	</main>

	<?php astra_primary_content_bottom(); ?>
</div>

<?php
get_footer();
