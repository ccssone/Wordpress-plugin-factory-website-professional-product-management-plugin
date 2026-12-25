<?php
/**
 * 卡片网格（归档页共用）。需要 $gm 上下文。
 *
 * @package GMProductCore
 *
 * @var array $gm
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $gm['items'] ) ) {
	echo '<p class="empty-note">' . esc_html( (string) ( $gm['empty_text'] ?? __( 'Nothing here yet.', 'gm-product-core' ) ) ) . '</p>';

	return;
}
?>
<div class="grid">
	<?php foreach ( $gm['items'] as $gm_item ) : ?>
		<?php $gm_media = '' !== (string) $gm_item['thumb_url'] ? $gm_item['thumb_url'] : (string) $gm_item['icon_url']; ?>
		<article class="card<?php echo 'gm_product' === (string) ( $gm_item['post_type'] ?? '' ) ? ' card--product' : ''; ?>">
			<?php if ( '' !== $gm_media ) : ?>
				<a class="card-media<?php echo ! empty( $gm_item['icon_only'] ) ? ' is-icon' : ''; ?>" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<img src="<?php echo esc_url( $gm_media ); ?>" alt="<?php echo esc_attr( (string) $gm_item['title'] ); ?>" loading="lazy" />
				</a>
			<?php endif; ?>
			<div class="card-body">
				<h2><a href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php echo esc_html( (string) $gm_item['title'] ); ?></a></h2>
				<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
					<p><?php echo esc_html( mb_substr( (string) $gm_item['excerpt'], 0, 60 ) . ( mb_strlen( (string) $gm_item['excerpt'] ) > 60 ? '…' : '' ) ); ?></p>
				<?php endif; ?>
				<b><a class="link-more" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php esc_html_e( 'View details →', 'gm-product-core' ); ?></a></b>
			</div>
		</article>
	<?php endforeach; ?>
</div>
