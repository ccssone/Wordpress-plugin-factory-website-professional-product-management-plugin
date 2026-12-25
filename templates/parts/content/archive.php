<?php
/**
 * 内容归档/产品归档共享列表。
 *
 * @package GMProductCore
 *
 * @var array $gm 模板上下文。
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="gm-archive__head">
	<h1><?php echo esc_html( (string) $gm['title'] ); ?></h1>
	<?php if ( '' !== (string) $gm['description'] ) : ?>
		<p class="gm-archive__desc"><?php echo esc_html( (string) $gm['description'] ); ?></p>
	<?php endif; ?>
</div>

<?php if ( empty( $gm['items'] ) ) : ?>
	<p class="gm-empty"><?php echo esc_html( (string) $gm['empty_text'] ); ?></p>
<?php else : ?>
	<div class="gm-cards gm-cards--three">
		<?php foreach ( $gm['items'] as $gm_item ) : ?>
			<a class="gm-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
				<?php $gm_thumb = '' !== (string) $gm_item['icon_url'] ? $gm_item['icon_url'] : $gm_item['thumb_url']; ?>
				<?php if ( '' !== (string) $gm_thumb ) : ?>
					<img class="gm-card__icon" src="<?php echo esc_url( (string) $gm_thumb ); ?>" alt="" loading="lazy" />
				<?php endif; ?>
				<h2 class="gm-card__title"><?php echo esc_html( (string) $gm_item['title'] ); ?></h2>
				<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
					<p class="gm-card__desc"><?php echo esc_html( (string) $gm_item['excerpt'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== (string) $gm_item['model'] ) : ?>
					<p class="gm-card__model"><?php echo esc_html( (string) $gm_item['model'] ); ?></p>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</div>

	<?php
	$gm_links = paginate_links(
		array(
			'type'      => 'array',
			'prev_text' => '&laquo;',
			'next_text' => '&raquo;',
		)
	);

	if ( is_array( $gm_links ) && $gm_links ) :
		?>
		<nav class="gm-pagination">
			<?php foreach ( $gm_links as $gm_link ) : ?>
				<?php echo wp_kses_post( $gm_link ); ?>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
