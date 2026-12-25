<?php
/**
 * 归档栏目页 Hero：有 Banner 图时用图，无图回退纯色 Hero。
 *
 * @package GMProductCore
 *
 * @var array $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_banner       = isset( $gm['banner'] ) && is_array( $gm['banner'] ) ? $gm['banner'] : array();
$gm_banner_image = (string) ( $gm_banner['image'] ?? '' );
$gm_title        = (string) ( $gm['title'] ?? '' );
$gm_description  = (string) ( $gm['description'] ?? '' );
?>
<?php if ( '' !== $gm_banner_image ) : ?>
	<section class="archive-banner">
		<img class="archive-banner__img" src="<?php echo esc_url( $gm_banner_image ); ?>" alt="" />
		<span class="archive-banner__shade" aria-hidden="true"></span>
		<div class="container archive-banner__content">
			<h1><?php echo esc_html( $gm_title ); ?></h1>
			<?php if ( '' !== $gm_description ) : ?>
				<p><?php echo esc_html( $gm_description ); ?></p>
			<?php endif; ?>
		</div>
	</section>
<?php else : ?>
	<section class="hero">
		<div class="container">
			<h1><?php echo esc_html( $gm_title ); ?></h1>
			<?php if ( '' !== $gm_description ) : ?>
				<p><?php echo esc_html( $gm_description ); ?></p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
