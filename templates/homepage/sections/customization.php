<?php
/**
 * Homepage Customization。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_section = (array) ( $gm['customization'] ?? array() );
$gm_items   = (array) ( $gm_section['items'] ?? array() );

if ( ! $gm_items ) {
	return;
}
?>
<section class="section customization gm-home-customization" id="customization">
	<div class="container">
		<div class="section-head">
			<span class="eyebrow"><?php echo esc_html( (string) $gm_section['eyebrow'] ); ?></span>
			<h2><?php echo esc_html( (string) $gm_section['heading'] ); ?></h2>
			<p><?php echo esc_html( (string) $gm_section['description'] ); ?></p>
		</div>
		<div class="custom-grid">
			<?php foreach ( $gm_items as $gm_item ) : ?>
				<article class="custom-card">
					<?php
					echo \GMProductCore\Homepage\HomepageMedia::img( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						(int) $gm_item['image_id'],
						'large',
						array( 'alt' => (string) $gm_item['image_alt'] ),
						(string) $gm_item['image_url'],
						(string) $gm_item['image_alt']
					);
					?>
					<div class="custom-copy">
						<?php if ( '' !== (string) $gm_item['category_label'] ) : ?>
							<span class="eyebrow"><?php echo esc_html( (string) $gm_item['category_label'] ); ?></span>
						<?php endif; ?>
						<h3><?php echo esc_html( (string) $gm_item['heading'] ); ?></h3>
						<?php if ( '' !== (string) $gm_item['description'] ) : ?>
							<p><?php echo esc_html( (string) $gm_item['description'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== (string) $gm_item['button_text'] && '' !== (string) $gm_item['button_url'] ) : ?>
							<a class="btn btn-blue" href="<?php echo esc_url( (string) $gm_item['button_url'] ); ?>">
								<?php echo esc_html( (string) $gm_item['button_text'] ); ?> <span aria-hidden="true">→</span>
							</a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
