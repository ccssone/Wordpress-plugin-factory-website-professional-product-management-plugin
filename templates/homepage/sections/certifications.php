<?php
/**
 * Homepage Certifications。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_section = (array) ( $gm['certifications'] ?? array() );
$gm_items   = (array) ( $gm_section['items'] ?? array() );

if ( empty( $gm_section['status'] ) || ! $gm_items ) {
	return;
}
?>
<section class="section certifications gm-home-certifications" id="certifications">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow"><?php echo esc_html( (string) $gm_section['eyebrow'] ); ?></span>
			<h2><?php echo esc_html( (string) $gm_section['heading'] ); ?></h2>
			<?php if ( '' !== (string) $gm_section['description'] ) : ?>
				<p><?php echo esc_html( (string) $gm_section['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="cert-grid">
			<?php foreach ( $gm_items as $gm_item ) : ?>
				<a class="cert-card" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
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
						echo '<span class="cert-seal">' . esc_html( (string) $gm_item['seal'] ) . '</span>';
					}
					?>
					<strong><?php echo esc_html( (string) $gm_item['title'] ); ?></strong>
				</a>
			<?php endforeach; ?>
		</div>
		<?php if ( '' !== (string) $gm_section['view_all_url'] ) : ?>
			<div class="cert-bottom">
				<a class="text-link" href="<?php echo esc_url( (string) $gm_section['view_all_url'] ); ?>">
					<?php echo esc_html( (string) $gm_section['view_all_text'] ); ?> <span aria-hidden="true">→</span>
				</a>
			</div>
		<?php endif; ?>
	</div>
</section>
