<?php
/**
 * Homepage Advantages。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_items = (array) ( $gm['advantages'] ?? array() );

if ( ! $gm_items ) {
	return;
}
?>
<section class="advantages gm-home-advantages" aria-label="<?php esc_attr_e( 'Factory advantages', 'gm-product-core' ); ?>">
	<div class="container adv-grid">
		<?php foreach ( $gm_items as $gm_item ) : ?>
			<?php $gm_tag = ! empty( $gm_item['link_url'] ) ? 'a' : 'div'; ?>
			<<?php echo esc_attr( $gm_tag ); ?> class="adv-item"<?php echo 'a' === $gm_tag ? ' href="' . esc_url( (string) $gm_item['link_url'] ) . '"' : ''; ?>>
				<div class="adv-icon"><?php echo \GMProductCore\Homepage\HomepageIcons::svg( (string) $gm_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<div>
					<strong><?php echo esc_html( (string) $gm_item['title'] ); ?></strong>
					<?php if ( '' !== (string) $gm_item['description'] ) : ?>
						<small><?php echo esc_html( (string) $gm_item['description'] ); ?></small>
					<?php endif; ?>
				</div>
			</<?php echo esc_attr( $gm_tag ); ?>>
		<?php endforeach; ?>
	</div>
</section>
