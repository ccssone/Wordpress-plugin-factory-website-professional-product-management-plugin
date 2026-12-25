<?php
/**
 * Homepage Applications。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_section = (array) ( $gm['applications'] ?? array() );
$gm_items   = (array) ( $gm_section['items'] ?? array() );

if ( empty( $gm_section['status'] ) || ! $gm_items ) {
	return;
}
?>
<section class="section applications gm-home-applications" id="applications">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow"><?php echo esc_html( (string) $gm_section['eyebrow'] ); ?></span>
			<h2><?php echo esc_html( (string) $gm_section['heading'] ); ?></h2>
			<?php if ( '' !== (string) $gm_section['description'] ) : ?>
				<p><?php echo esc_html( (string) $gm_section['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="app-grid">
			<?php foreach ( $gm_items as $gm_item ) : ?>
				<a class="app-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
					<div class="app-icon">
						<?php
						$gm_icon_html = \GMProductCore\Homepage\HomepageMedia::img(
							(int) $gm_item['icon_id'],
							'medium',
							array( 'alt' => (string) $gm_item['icon_alt'] ),
							'',
							''
						);

						if ( '' !== $gm_icon_html ) {
							echo $gm_icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						} else {
							echo \GMProductCore\Homepage\HomepageIcons::svg( (string) $gm_item['icon_key'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
					</div>
					<h3><?php echo esc_html( (string) $gm_item['title'] ); ?></h3>
					<?php if ( '' !== (string) $gm_item['excerpt'] ) : ?>
						<p><?php echo esc_html( (string) $gm_item['excerpt'] ); ?></p>
					<?php endif; ?>
					<span class="text-link"><?php esc_html_e( 'EXPLORE APPLICATION', 'gm-product-core' ); ?> <span aria-hidden="true">→</span></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
