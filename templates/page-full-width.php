<?php
/**
 * RUN MENU P0/V8: "bitevio full width (no theme title)". The page content across the whole width,
 * under the theme's (or Elementor's) header and above its footer: no theme title, no sidebar, no
 * content box. Used by the menu page the plugin made, and by any page that picks it under Template.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="webfymt-page" class="webfymt-page">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<h1 class="screen-reader-text"><?php the_title(); ?></h1>
		<?php
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
