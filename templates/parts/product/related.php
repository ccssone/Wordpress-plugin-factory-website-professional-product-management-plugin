<?php
/**
 * 相关产品。
 *
 * @package GMProductCore
 *
 * @var array $gm 模板上下文。
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $gm['related'] ) ) {
	return;
}
?>
<section class="gm-section">
	<h2 class="gm-section__title"><?php esc_html_e( 'Related products', 'gm-product-core' ); ?></h2>
	<div class="gm-cards">
		<?php foreach ( $gm['related'] as $gm_item ) : ?>
			<a class="gm-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
				<?php if ( '' !== (string) $gm_item['thumb_url'] ) : ?>
					<img class="gm-card__icon" src="<?php echo esc_url( (string) $gm_item['thumb_url'] ); ?>" alt="" loading="lazy" />
				<?php endif; ?>
				<h3 class="gm-card__title"><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
				<?php if ( '' !== (string) $gm_item['model'] ) : ?>
					<p class="gm-card__model"><?php echo esc_html( (string) $gm_item['model'] ); ?></p>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</div>
</section>
