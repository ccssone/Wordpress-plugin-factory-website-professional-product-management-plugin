<?php
/**
 * 分楼层卡片：每层一个 H2 + 一行卡片的网格 + More 入口。
 *
 * 超出的卡片**仍然输出到 HTML**，只是用 `.is-extra` 折叠，
 * 因此不会丢内链与收录（Google 能读到）。
 *
 * @package GMProductCore
 *
 * @var array $gm
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $gm['floors'] ) ) {
	echo '<p class="empty-note">' . esc_html( (string) ( $gm['empty_text'] ?? __( 'Nothing here yet.', 'gm-product-core' ) ) ) . '</p>';

	return;
}

foreach ( $gm['floors'] as $gm_floor ) :
	?>
	<section class="gm-floor">
		<div class="section-head">
			<h2 class="section-title"><?php echo esc_html( (string) $gm_floor['name'] ); ?></h2>
			<?php if ( '' !== (string) $gm_floor['link'] ) : ?>
				<a class="link-more" href="<?php echo esc_url( (string) $gm_floor['link'] ); ?>"><?php esc_html_e( 'More >>', 'gm-product-core' ); ?></a>
			<?php endif; ?>
		</div>

		<div class="grid">
			<?php
			foreach ( $gm_floor['items'] as $gm_index => $gm_item ) :
				$gm_media = '' !== (string) $gm_item['thumb_url'] ? $gm_item['thumb_url'] : (string) $gm_item['icon_url'];
				?>
				<article class="card<?php echo 'gm_product' === (string) $gm_item['post_type'] ? ' card--product' : ' card--content'; ?><?php echo $gm_index >= (int) $gm_floor['visible'] ? ' is-extra' : ''; ?>">
					<?php if ( '' !== (string) $gm_media ) : ?>
						<a class="card-media<?php echo ! empty( $gm_item['icon_only'] ) ? ' is-icon' : ''; ?>" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
							<img src="<?php echo esc_url( $gm_media ); ?>" alt="<?php echo esc_attr( (string) $gm_item['title'] ); ?>" loading="lazy" />
						</a>
					<?php endif; ?>
					<div class="card-body">
						<h3><a href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php echo esc_html( (string) $gm_item['title'] ); ?></a></h3>
						<b><a class="link-more" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php esc_html_e( 'View details →', 'gm-product-core' ); ?></a></b>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<?php if ( ! empty( $gm_floor['has_more'] ) ) : ?>
			<p class="gm-floor__actions">
				<button type="button" class="btn gm-floor__toggle"><?php esc_html_e( 'Show all in this section', 'gm-product-core' ); ?></button>
			</p>
		<?php endif; ?>
	</section>
	<?php
endforeach;
