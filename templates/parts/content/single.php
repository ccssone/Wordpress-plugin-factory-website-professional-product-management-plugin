<?php
/**
 * 内容对象详情页（证书 / 应用 / 服务 / FAQ 共用）。
 *
 * @package GMProductCore
 *
 * @var array $gm 模板上下文。
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="gm-breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a>
	<span class="gm-breadcrumb__sep">/</span>
	<span><?php echo esc_html( $gm['title'] ); ?></span>
</div>

<div class="gm-hero<?php echo '' !== (string) $gm['icon_url'] ? ' gm-hero--with-media' : ''; ?>">
	<div>
		<h1 class="gm-hero__title"><?php echo esc_html( $gm['title'] ); ?></h1>

		<?php if ( '' !== (string) $gm['short_desc'] ) : ?>
			<p class="gm-hero__desc"><?php echo esc_html( (string) $gm['short_desc'] ); ?></p>
		<?php endif; ?>

		<?php if ( 'gm_certificate' === $gm['post_type'] && '' !== (string) ( $gm['number'] ?? '' ) ) : ?>
			<p class="gm-hero__model">
				<?php echo esc_html( (string) $gm['number'] ); ?>
				<?php if ( '' !== (string) ( $gm['issuer'] ?? '' ) ) : ?>
					<?php echo ' · ' . esc_html( (string) $gm['issuer'] ); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( 'gm_certificate' === $gm['post_type'] && '' !== (string) ( $gm['pdf_url'] ?? '' ) ) : ?>
			<div class="gm-cta">
				<a class="gm-btn gm-btn--primary" href="<?php echo esc_url( (string) $gm['pdf_url'] ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Open certificate PDF', 'gm-product-core' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( '' !== (string) $gm['icon_url'] ) : ?>
		<div>
			<div class="gm-hero__media">
				<img src="<?php echo esc_url( (string) $gm['icon_url'] ); ?>" alt="" loading="lazy" />
			</div>
		</div>
	<?php endif; ?>
</div>

<?php if ( 'gm_certificate' === $gm['post_type'] && '' !== (string) ( $gm['image_url'] ?? '' ) ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'Certificate', 'gm-product-core' ); ?></h2>
		<div class="gm-hero__media">
			<img src="<?php echo esc_url( (string) $gm['image_url'] ); ?>" alt="<?php echo esc_attr( $gm['title'] ); ?>" loading="lazy" />
		</div>
	</section>
<?php endif; ?>

<?php if ( 'gm_application' === $gm['post_type'] ) : ?>
	<?php if ( ! empty( $gm['battery_types'] ) || ! empty( $gm['voltages'] ) ) : ?>
		<section class="gm-section">
			<h2 class="gm-section__title"><?php esc_html_e( 'Recommended battery', 'gm-product-core' ); ?></h2>
			<?php if ( ! empty( $gm['battery_types'] ) ) : ?>
				<ul class="gm-features">
					<?php foreach ( $gm['battery_types'] as $gm_type ) : ?>
						<li><?php echo esc_html( (string) $gm_type ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! empty( $gm['voltages'] ) ) : ?>
				<ul class="gm-tags" style="margin-top:14px;">
					<?php foreach ( $gm['voltages'] as $gm_volt ) : ?>
						<li><span><?php echo esc_html( (string) $gm_volt ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php if ( 'gm_service' === $gm['post_type'] && ! empty( $gm['items'] ) ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'What we can customize', 'gm-product-core' ); ?></h2>
		<ul class="gm-features">
			<?php foreach ( $gm['items'] as $gm_item ) : ?>
				<li><?php echo esc_html( (string) $gm_item ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<?php if ( 'gm_faq' === $gm['post_type'] && '' !== (string) ( $gm['short_answer'] ?? '' ) ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title"><?php esc_html_e( 'Answer', 'gm-product-core' ); ?></h2>
		<p class="gm-faq__a"><?php echo esc_html( (string) $gm['short_answer'] ); ?></p>
	</section>
<?php endif; ?>

<?php if ( '' !== trim( (string) $gm['content'] ) ) : ?>
	<section class="gm-section">
		<div class="gm-prose">
			<?php
			// 兼容经典编辑器与古腾堡：统一走 content_html（do_blocks + the_content）。
			// 不再二次 wp_kses_post，否则 Custom HTML 区块里的 <style> / JSON-LD 会被剥掉。
			echo \GMProductCore\Frontend\TemplateContext::content_html( (string) $gm['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content_html 已做安全输出
			?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $gm['products'] ) ) : ?>
	<section class="gm-section">
		<h2 class="gm-section__title">
			<?php
			if ( 'gm_faq' === $gm['post_type'] ) {
				esc_html_e( 'Applies to these products', 'gm-product-core' );
			} else {
				esc_html_e( 'Related products', 'gm-product-core' );
			}
			?>
		</h2>
		<div class="gm-cards">
			<?php foreach ( $gm['products'] as $gm_item ) : ?>
				<a class="gm-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<?php if ( '' !== (string) $gm_item['thumb_url'] ) : ?>
						<img class="gm-card__icon" src="<?php echo esc_url( (string) $gm_item['thumb_url'] ); ?>" alt="" loading="lazy" />
					<?php endif; ?>
					<h3 class="gm-card__title"><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
					<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
						<p class="gm-card__desc"><?php echo esc_html( (string) $gm_item['excerpt'] ); ?></p>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>
