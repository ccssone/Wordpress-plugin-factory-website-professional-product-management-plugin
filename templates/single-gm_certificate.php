<?php
/**
 * 认证详情页（按原型 certificate-single.html）。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_post = get_queried_object();

if ( ! $gm_post instanceof WP_Post ) {
	return;
}

$gm = \GMProductCore\Frontend\TemplateContext::for_content( $gm_post );

get_header();
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a> /
	<a href="<?php echo esc_url( \GMProductCore\Services\URLService::archive_link( 'gm_certificate' ) ); ?>"><?php esc_html_e( 'Certifications', 'gm-product-core' ); ?></a> /
	<?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<section class="hero-detail">
	<div class="container hero-detail-inner">
		<div class="hero-symbol">
			<?php if ( '' !== (string) $gm['icon_url'] ) : ?>
				<img src="<?php echo esc_url( (string) $gm['icon_url'] ); ?>" alt="" />
			<?php else : ?>
				&check;
			<?php endif; ?>
		</div>
		<div>
			<h1><?php echo esc_html( (string) $gm['title'] ); ?></h1>
			<?php if ( '' !== (string) $gm['short_desc'] ) : ?>
				<p><?php echo esc_html( (string) $gm['short_desc'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php if ( '' !== trim( (string) $gm['content'] ) ) : ?>
	<section class="container section">
		<h2 class="section-title"><?php esc_html_e( 'About This Certification', 'gm-product-core' ); ?></h2>
		<div class="content-copy">
			<?php
			// 不用 the_content 全链：某些主题/插件会忽略传入值或把它清空。
			echo wp_kses_post( wpautop( strip_shortcodes( do_shortcode( (string) $gm['content'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已转义
			?>
		</div>
	</section>
<?php endif; ?>

<?php if ( '' !== (string) $gm['image_url'] || '' !== (string) $gm['pdf_url'] ) : ?>
	<section class="container section">
		<h2 class="section-title"><?php esc_html_e( 'Certificate Documents', 'gm-product-core' ); ?></h2>
		<div class="two-col">
			<div>
				<h3><?php esc_html_e( 'Certificate Image', 'gm-product-core' ); ?></h3>
				<div class="doc-preview">
					<?php if ( '' !== (string) $gm['image_url'] ) : ?>
						<img src="<?php echo esc_url( (string) $gm['image_url'] ); ?>" alt="<?php echo esc_attr( (string) $gm['title'] ); ?>" loading="lazy" />
					<?php else : ?>
						<span><?php esc_html_e( 'No image uploaded', 'gm-product-core' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
			<div>
				<h3><?php esc_html_e( 'Certificate PDF', 'gm-product-core' ); ?></h3>
				<?php if ( '' !== (string) $gm['pdf_url'] ) : ?>
					<div class="doc-panel">
						<p><?php esc_html_e( 'Download the certificate document for your records.', 'gm-product-core' ); ?></p>
						<a class="btn" href="<?php echo esc_url( (string) $gm['pdf_url'] ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'View / Download PDF', 'gm-product-core' ); ?>
						</a>
					</div>
				<?php else : ?>
					<p class="empty-note"><?php esc_html_e( 'No PDF uploaded', 'gm-product-core' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $gm['products'] ) ) : ?>
	<section class="container section">
		<h2 class="section-title"><?php esc_html_e( 'Applicable Products', 'gm-product-core' ); ?></h2>
		<div class="grid">
			<?php foreach ( $gm['products'] as $gm_item ) : ?>
				<article class="card">
					<?php if ( '' !== (string) $gm_item['thumb_url'] ) : ?>
						<a class="card-media" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><img src="<?php echo esc_url( (string) $gm_item['thumb_url'] ); ?>" alt="<?php echo esc_attr( (string) $gm_item['title'] ); ?>" loading="lazy" /></a>
					<?php endif; ?>
					<div class="card-body">
						<h3><a href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php echo esc_html( (string) $gm_item['title'] ); ?></a></h3>
						<b><a class="link-more" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php esc_html_e( 'View Product →', 'gm-product-core' ); ?></a></b>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>

<?php
get_footer();
