<?php
/**
 * Product Type 列表页（按原型 product-types.html）。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm = \GMProductCore\Frontend\TemplateContext::for_product_types();

get_header();
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a>
	/ <?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<section class="hero">
	<div class="container">
		<h1><?php echo esc_html( (string) $gm['title'] ); ?></h1>
		<p><?php echo esc_html( (string) $gm['description'] ); ?></p>
	</div>
</section>

<div class="container section">
	<?php if ( empty( $gm['items'] ) ) : ?>
		<p class="empty-note"><?php esc_html_e( 'No product types yet.', 'gm-product-core' ); ?></p>
	<?php else : ?>
		<div class="grid">
			<?php foreach ( $gm['items'] as $gm_type ) : ?>
				<article class="card">
					<?php if ( '' !== (string) $gm_type['hero_url'] ) : ?>
						<a class="card-media" href="<?php echo esc_url( (string) $gm_type['permalink'] ); ?>">
							<img src="<?php echo esc_url( (string) $gm_type['hero_url'] ); ?>" alt="<?php echo esc_attr( (string) $gm_type['label'] ); ?>" loading="lazy" />
						</a>
					<?php endif; ?>
					<div class="card-body">
						<?php if ( '' === (string) $gm_type['hero_url'] ) : ?>
							<div class="icon-tile">&#9670;</div>
						<?php endif; ?>
						<h2><a href="<?php echo esc_url( (string) $gm_type['permalink'] ); ?>"><?php echo esc_html( (string) $gm_type['label'] ); ?></a></h2>
						<?php
						$gm_type_desc = (string) ( $gm_type['excerpt'] ?? '' );
						?>
						<?php if ( '' !== $gm_type_desc ) : ?>
							<p><?php echo esc_html( $gm_type_desc ); ?></p>
						<?php endif; ?>
						<b><a class="link-more" href="<?php echo esc_url( (string) $gm_type['permalink'] ); ?>">
							<?php
							/* translators: %d: 产品数量 */
							echo esc_html( sprintf( __( '%d products →', 'gm-product-core' ), (int) $gm_type['count'] ) );
							?>
						</a></b>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', array() ); ?>

<?php
get_footer();
