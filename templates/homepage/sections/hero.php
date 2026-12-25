<?php
/**
 * Homepage Hero。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_banners = (array) ( $gm['hero']['banners'] ?? array() );
$gm_eyebrow = trim( (string) ( $gm['hero']['eyebrow'] ?? '' ) );

if ( ! $gm_banners ) {
	return;
}

$gm_first     = $gm_banners[0];
$gm_count     = count( $gm_banners );
$gm_slides    = array();
$gm_contact   = (string) \GMProductCore\Support\Settings::get( 'frontend.contact_url', '' );
$gm_contact   = \GMProductCore\Homepage\HomepageUrl::resolve( $gm_contact, '#contact' );
$gm_button_text = trim( (string) ( $gm_first['button_text'] ?? '' ) );
$gm_button_url  = (string) ( $gm_first['button_url'] ?? '' );

foreach ( $gm_banners as $gm_banner ) {
	$gm_slides[] = array(
		'heading'     => (string) ( $gm_banner['heading'] ?? '' ),
		'subheading'  => (string) ( $gm_banner['subheading'] ?? '' ),
		'button_text' => (string) ( $gm_banner['button_text'] ?? '' ),
		'button_url'  => (string) ( $gm_banner['button_url'] ?? '' ),
		'image'       => (string) ( $gm_banner['image_url'] ?? '' ),
		'mobile'      => (string) ( $gm_banner['mobile_url'] ?? '' ),
	);
}
?>
<section class="hero gm-home-hero" id="home" data-gm-hero data-count="<?php echo esc_attr( (string) $gm_count ); ?>" tabindex="0">
	<div class="hero-bgs" aria-hidden="true">
		<?php foreach ( $gm_banners as $gm_index => $gm_banner ) : ?>
			<?php
			$gm_style = sprintf(
				'--bg-desktop:url(%1$s);--bg-mobile:url(%2$s);',
				esc_url( (string) ( $gm_banner['image_url'] ?? '' ) ),
				esc_url( (string) ( $gm_banner['mobile_url'] ?? '' ) )
			);
			?>
			<div class="hero-bg<?php echo 0 === $gm_index ? ' is-active' : ''; ?>" data-gm-slide-bg style="<?php echo esc_attr( $gm_style ); ?>"></div>
		<?php endforeach; ?>
	</div>
	<div class="container">
		<div class="hero-content">
			<?php if ( '' !== $gm_eyebrow ) : ?>
				<span class="eyebrow"><?php echo esc_html( $gm_eyebrow ); ?></span>
			<?php endif; ?>
			<h1 data-gm-hero-title><?php echo esc_html( (string) $gm_first['heading'] ); ?></h1>
			<p data-gm-hero-subheading><?php echo esc_html( (string) $gm_first['subheading'] ); ?></p>
			<div class="hero-actions">
				<?php if ( '' !== $gm_button_text && '' !== $gm_button_url ) : ?>
					<a class="btn" href="<?php echo esc_url( $gm_button_url ); ?>" data-gm-hero-button>
						<?php echo esc_html( $gm_button_text ); ?> <span aria-hidden="true">→</span>
					</a>
				<?php endif; ?>
				<a class="btn btn-outline" href="<?php echo esc_url( $gm_contact ); ?>"><?php esc_html_e( 'TALK TO OUR TEAM', 'gm-product-core' ); ?></a>
			</div>
			<div class="hero-kicker">
				<span><b></b><?php esc_html_e( 'Wholesale Supply', 'gm-product-core' ); ?></span>
				<span><b></b><?php esc_html_e( 'OEM & ODM', 'gm-product-core' ); ?></span>
				<span><b></b><?php esc_html_e( 'Quality Focused', 'gm-product-core' ); ?></span>
			</div>
		</div>
	</div>
	<?php if ( $gm_count > 1 ) : ?>
		<button type="button" class="hero-arrow prev" data-gm-hero-prev aria-label="<?php esc_attr_e( 'Previous banner', 'gm-product-core' ); ?>">‹</button>
		<button type="button" class="hero-arrow next" data-gm-hero-next aria-label="<?php esc_attr_e( 'Next banner', 'gm-product-core' ); ?>">›</button>
		<div class="hero-dots" data-gm-hero-dots>
			<?php foreach ( $gm_banners as $gm_index => $gm_banner ) : ?>
				<button type="button" class="<?php echo 0 === $gm_index ? 'active' : ''; ?>" data-gm-hero-dot="<?php echo esc_attr( (string) $gm_index ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Banner %d', 'gm-product-core' ), $gm_index + 1 ) ); ?>"></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<script type="application/json" data-gm-hero-data><?php echo wp_json_encode( $gm_slides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?></script>
</section>
