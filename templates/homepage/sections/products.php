<?php
/**
 * Homepage Products。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_products = (array) ( $gm['products'] ?? array() );
$gm_groups   = (array) ( $gm_products['groups'] ?? array() );

if ( ! $gm_groups ) {
	return;
}

$gm_first_group = $gm_groups[0];
?>
<section class="section products-section gm-home-products" id="products" data-gm-products>
	<div class="container">
		<div class="section-head">
			<span class="eyebrow"><?php echo esc_html( (string) $gm_products['section_eyebrow'] ); ?></span>
			<h2><?php echo esc_html( (string) $gm_products['section_heading'] ); ?></h2>
			<p><?php echo esc_html( (string) $gm_products['section_description'] ); ?></p>
		</div>
		<div class="tabs-wrap">
			<div class="product-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Battery product groups', 'gm-product-core' ); ?>">
				<?php foreach ( $gm_groups as $gm_index => $gm_group ) : ?>
					<button type="button" class="tab<?php echo 0 === $gm_index ? ' active' : ''; ?>" id="gm-home-product-tab-<?php echo esc_attr( (string) $gm_index ); ?>" role="tab" aria-selected="<?php echo 0 === $gm_index ? 'true' : 'false'; ?>" aria-controls="gm-home-product-panel-<?php echo esc_attr( (string) $gm_index ); ?>" tabindex="<?php echo 0 === $gm_index ? '0' : '-1'; ?>" data-gm-product-tab="<?php echo esc_attr( (string) $gm_index ); ?>" data-view-all-url="<?php echo esc_url( (string) $gm_group['view_all_url'] ); ?>" data-view-all-text="<?php echo esc_attr( (string) $gm_group['view_all_text'] ); ?>">
						<?php echo esc_html( (string) $gm_group['label'] ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<a class="view-all" href="<?php echo esc_url( (string) $gm_first_group['view_all_url'] ); ?>" data-gm-product-view-all>
				<span data-gm-view-all-text><?php echo esc_html( (string) $gm_first_group['view_all_text'] ); ?></span> <span aria-hidden="true">→</span>
			</a>
		</div>
		<?php foreach ( $gm_groups as $gm_index => $gm_group ) : ?>
			<div class="product-panel<?php echo 0 === $gm_index ? ' active' : ''; ?>" id="gm-home-product-panel-<?php echo esc_attr( (string) $gm_index ); ?>" role="tabpanel" aria-labelledby="gm-home-product-tab-<?php echo esc_attr( (string) $gm_index ); ?>" data-gm-product-panel="<?php echo esc_attr( (string) $gm_index ); ?>">
				<div class="product-grid">
					<?php foreach ( (array) $gm_group['products'] as $gm_product ) : ?>
						<article class="product-card">
							<a class="product-image" href="<?php echo esc_url( (string) $gm_product['permalink'] ); ?>" aria-label="<?php echo esc_attr( (string) $gm_product['title'] ); ?>">
								<?php
								echo \GMProductCore\Homepage\HomepageMedia::img( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									(int) $gm_product['image_id'],
									'medium',
									array( 'alt' => (string) $gm_product['image_alt'] ),
									\GMProductCore\Homepage\HomepageMedia::default_url( 'default-product.jpg' ),
									(string) $gm_product['image_alt']
								);
								?>
							</a>
							<div class="product-info">
								<span class="product-tag"><?php echo esc_html( (string) $gm_product['tag'] ); ?></span>
								<h3><a href="<?php echo esc_url( (string) $gm_product['permalink'] ); ?>"><?php echo esc_html( (string) $gm_product['title'] ); ?></a></h3>
								<?php if ( '' !== (string) $gm_product['excerpt'] ) : ?>
									<p><?php echo esc_html( (string) $gm_product['excerpt'] ); ?></p>
								<?php endif; ?>
								<a class="text-link" href="<?php echo esc_url( (string) $gm_product['permalink'] ); ?>"><?php esc_html_e( 'VIEW DETAILS', 'gm-product-core' ); ?> <span aria-hidden="true">→</span></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
		<noscript><style>.gm-home .product-panel{display:block!important}</style></noscript>
	</div>
</section>
