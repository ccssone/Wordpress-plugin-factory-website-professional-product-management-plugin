<?php
/**
 * GM Homepage 独立首页模板。
 *
 * Header / Footer 由当前主题渲染：
 * - 块主题（Twenty Twenty-Five 等）：渲染 header/footer 模板部件；
 * - 经典主题（Hello Elementor 等）：get_header() / get_footer()。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_is_block = \GMProductCore\Homepage\HomepageRenderer::is_block_theme();
$gm_main_id  = \GMProductCore\Homepage\HomepageRenderer::main_id();
?>
<?php if ( $gm_is_block ) : ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php if ( function_exists( 'block_template_part' ) ) : ?>
		<header class="wp-block-template-part">
			<?php block_template_part( 'header' ); ?>
		</header>
	<?php endif; ?>
	<main id="<?php echo esc_attr( $gm_main_id ); ?>" class="gm-home" data-gm-home>
		<?php \GMProductCore\Homepage\HomepageRenderer::render_sections(); ?>
	</main>
	<?php if ( function_exists( 'block_template_part' ) ) : ?>
		<footer class="wp-block-template-part">
			<?php block_template_part( 'footer' ); ?>
		</footer>
	<?php endif; ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
<?php else : ?>
<?php get_header(); ?>
<main id="<?php echo esc_attr( $gm_main_id ); ?>" class="gm-home" data-gm-home>
	<?php \GMProductCore\Homepage\HomepageRenderer::render_sections(); ?>
</main>
<?php get_footer(); ?>
<?php endif; ?>
