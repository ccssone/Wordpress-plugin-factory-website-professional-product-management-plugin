<?php
/**
 * 产品首屏。
 *
 * @package GMProductCore
 *
 * @var array $gm 模板上下文。
 */

defined( 'ABSPATH' ) || exit;

$gm_cover = $gm['gallery'][0]['url'] ?? '';
?>
<div class="gm-breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a>
	<?php foreach ( $gm['groups'] as $gm_group ) : ?>
		<span class="gm-breadcrumb__sep">/</span>
		<a href="<?php echo esc_url( $gm_group['permalink'] ); ?>"><?php echo esc_html( $gm_group['name'] ); ?></a>
	<?php endforeach; ?>
	<span class="gm-breadcrumb__sep">/</span>
	<span><?php echo esc_html( $gm['title'] ); ?></span>
</div>

<div class="gm-hero<?php echo '' !== $gm_cover ? ' gm-hero--with-media' : ''; ?>">
	<div>
		<?php if ( '' !== $gm['type_label'] ) : ?>
			<span class="gm-hero__eyebrow"><?php echo esc_html( $gm['type_label'] ); ?></span>
		<?php endif; ?>

		<h1 class="gm-hero__title"><?php echo esc_html( $gm['title'] ); ?></h1>

		<?php if ( '' !== $gm['model'] ) : ?>
			<p class="gm-hero__model"><?php echo esc_html( $gm['model'] ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $gm['short_desc'] ) : ?>
			<p class="gm-hero__desc"><?php echo esc_html( $gm['short_desc'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $gm['price']['visible'] ) && '' !== (string) $gm['price']['value'] ) : ?>
			<p class="gm-hero__price">
				<?php esc_html_e( 'Reference price', 'gm-product-core' ); ?>
				<strong>
					<?php
					echo esc_html(
						trim( (string) $gm['price']['value'] . ' ' . (string) $gm['price']['currency'] )
					);
					?>
				</strong>
			</p>
		<?php endif; ?>

		<?php if ( $gm['cta'] ) : ?>
			<div class="gm-cta">
				<?php if ( isset( $gm['cta']['datasheet'] ) ) : ?>
					<?php $gm_ds_url = $gm['datasheets'][0]['url'] ?? ''; ?>
					<?php if ( '' !== $gm_ds_url ) : ?>
						<a class="gm-btn gm-btn--primary" href="<?php echo esc_url( $gm_ds_url ); ?>" target="_blank" rel="noopener">
							<?php echo esc_html( (string) $gm['cta']['datasheet']['label'] ); ?>
						</a>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( isset( $gm['cta']['technical_consultation'] ) ) : ?>
					<a class="gm-btn" href="<?php echo esc_url( home_url( (string) $gm['cta']['technical_consultation']['url'] ) ); ?>">
						<?php echo esc_html( (string) $gm['cta']['technical_consultation']['label'] ); ?>
					</a>
				<?php endif; ?>

				<?php if ( isset( $gm['cta']['inquiry'] ) ) : ?>
					<a class="gm-btn" href="<?php echo esc_url( home_url( (string) $gm['cta']['inquiry']['url'] ) ); ?>">
						<?php echo esc_html( (string) $gm['cta']['inquiry']['label'] ); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( '' !== $gm_cover ) : ?>
		<div>
			<div class="gm-hero__media">
				<img src="<?php echo esc_url( $gm_cover ); ?>" alt="<?php echo esc_attr( (string) ( $gm['gallery'][0]['alt'] ?? $gm['title'] ) ); ?>" loading="eager" />
			</div>

			<?php if ( count( $gm['gallery'] ) > 1 ) : ?>
				<div class="gm-gallery">
					<?php foreach ( array_slice( $gm['gallery'], 1, 6 ) as $gm_image ) : ?>
						<img class="gm-gallery__thumb" src="<?php echo esc_url( $gm_image['url'] ); ?>" alt="<?php echo esc_attr( (string) $gm_image['alt'] ); ?>" loading="lazy" />
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
