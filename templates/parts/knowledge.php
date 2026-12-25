<?php
/**
 * 知识科普文章卡片区块（类型页 / 分类页底部共用）。需要 $gm 上下文，
 * 其中 $gm['knowledge'] 为文章卡片项数组。点击文章在新标签页打开。
 *
 * @package GMProductCore
 *
 * @var array $gm
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $gm['knowledge'] ) ) {
	return;
}
?>
<div class="grid knowledge-grid">
	<?php foreach ( $gm['knowledge'] as $gm_article ) : ?>
		<?php
		$gm_thumb = (string) ( $gm_article['thumb_html'] ?? '' );
		$gm_media = (string) ( $gm_article['thumb_url'] ?? '' );
		?>
		<article class="card card--knowledge">
			<?php if ( '' !== $gm_thumb || '' !== $gm_media ) : ?>
				<a class="card-media" href="<?php echo esc_url( (string) $gm_article['permalink'] ); ?>" target="_blank" rel="noopener">
					<?php
					if ( '' !== $gm_thumb ) {
						// get_the_post_thumbnail 生成的 <img>（含 srcset），由 WordPress 转义。
						echo $gm_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress 生成的受信任标记。
					} else {
						?>
						<img src="<?php echo esc_url( $gm_media ); ?>" alt="<?php echo esc_attr( (string) $gm_article['title'] ); ?>" loading="lazy" />
						<?php
					}
					?>
				</a>
			<?php endif; ?>
			<div class="card-body">
				<h3><a href="<?php echo esc_url( (string) $gm_article['permalink'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $gm_article['title'] ); ?></a></h3>
				<?php if ( '' !== trim( (string) $gm_article['excerpt'] ) ) : ?>
					<p><?php echo esc_html( mb_substr( (string) $gm_article['excerpt'], 0, 90 ) . ( mb_strlen( (string) $gm_article['excerpt'] ) > 90 ? '…' : '' ) ); ?></p>
				<?php endif; ?>
				<b><a class="link-more" href="<?php echo esc_url( (string) $gm_article['permalink'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read more →', 'gm-product-core' ); ?></a></b>
			</div>
		</article>
	<?php endforeach; ?>
</div>
