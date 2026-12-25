<?php
/**
 * 应用详情页（按原型 application-single.html）。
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
	<a href="<?php echo esc_url( \GMProductCore\Services\URLService::archive_link( 'gm_application' ) ); ?>"><?php esc_html_e( 'Applications', 'gm-product-core' ); ?></a> /
	<?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<section class="hero-detail">
	<div class="container hero-detail-inner">
		<div class="hero-symbol">
			<?php if ( '' !== (string) $gm['icon_url'] ) : ?>
				<img src="<?php echo esc_url( (string) $gm['icon_url'] ); ?>" alt="" />
			<?php else : ?>
				&#9670;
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
		<h2 class="section-title">
			<?php
			/* translators: %s: 应用名称 */
			echo esc_html( sprintf( __( '%s Battery Solutions', 'gm-product-core' ), (string) $gm['title'] ) );
			?>
		</h2>
		<div class="content-copy">
			<?php
			// 兼容经典编辑器与古腾堡：区块内容先 do_blocks 再输出。
			echo \GMProductCore\Frontend\TemplateContext::content_html( (string) $gm['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content_html 内已 wp_kses_post
			?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $gm['battery_types'] ) || ! empty( $gm['voltages'] ) ) : ?>
	<section class="container section section--compact">
		<?php if ( ! empty( $gm['battery_types'] ) ) : ?>
			<h2 class="section-title">
				<?php echo esc_html( (string) $gm['title'] . ' ' . __( 'Recommended Battery Types', 'gm-product-core' ) ); ?>
			</h2>
			<div class="pills" style="margin:0 0 0">
				<?php foreach ( $gm['battery_types'] as $gm_type ) : ?>
					<span class="pill"><?php echo esc_html( (string) $gm_type ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $gm['voltages'] ) ) : ?>
			<h2 class="section-title" style="margin-top:24px">
				<?php echo esc_html( (string) $gm['title'] . ' ' . __( 'Recommended Voltages', 'gm-product-core' ) ); ?>
			</h2>
			<div class="pills" style="margin:0 0 0">
				<?php foreach ( $gm['voltages'] as $gm_volt ) : ?>
					<span class="pill"><?php echo esc_html( (string) $gm_volt ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php if ( ! empty( $gm['products'] ) ) : ?>
	<section class="container section">
		<h2 class="section-title"><?php esc_html_e( 'Related Products', 'gm-product-core' ); ?></h2>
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
