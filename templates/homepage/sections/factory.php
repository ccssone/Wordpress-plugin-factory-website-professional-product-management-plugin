<?php
/**
 * Homepage Factory。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_factory = (array) ( $gm['factory'] ?? array() );

if ( '' === trim( (string) $gm_factory['heading'] ) ) {
	return;
}

$gm_caps = (array) ( $gm_factory['capabilities'] ?? array() );
?>
<section class="section factory gm-home-factory" id="factory">
	<div class="container">
		<div class="factory-layout">
			<div>
				<div class="section-head">
					<?php if ( '' !== (string) $gm_factory['eyebrow'] ) : ?>
						<span class="eyebrow"><?php echo esc_html( (string) $gm_factory['eyebrow'] ); ?></span>
					<?php endif; ?>
					<h2><?php echo esc_html( (string) $gm_factory['heading'] ); ?></h2>
					<?php if ( '' !== (string) $gm_factory['description'] ) : ?>
						<p><?php echo esc_html( (string) $gm_factory['description'] ); ?></p>
					<?php endif; ?>
				</div>
				<div class="factory-photo">
					<?php if ( '' !== (string) $gm_factory['page_url'] ) : ?>
						<a href="<?php echo esc_url( (string) $gm_factory['page_url'] ); ?>">
					<?php endif; ?>
					<?php
					echo \GMProductCore\Homepage\HomepageMedia::img( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						(int) $gm_factory['image_id'],
						'large',
						array( 'alt' => (string) $gm_factory['image_alt'] ),
						(string) $gm_factory['image_url'],
						(string) $gm_factory['image_alt']
					);
					?>
					<?php if ( '' !== (string) $gm_factory['page_url'] ) : ?>
						</a>
					<?php endif; ?>
					<?php if ( '' !== (string) $gm_factory['image_caption'] ) : ?>
						<span class="factory-caption"><?php echo esc_html( (string) $gm_factory['image_caption'] ); ?></span>
					<?php endif; ?>
				</div>
			</div>
			<div class="capability-grid">
				<?php foreach ( $gm_caps as $gm_cap ) : ?>
					<?php $gm_tag = ! empty( $gm_cap['link_url'] ) ? 'a' : 'article'; ?>
					<<?php echo esc_attr( $gm_tag ); ?> class="capability"<?php echo 'a' === $gm_tag ? ' href="' . esc_url( (string) $gm_cap['link_url'] ) . '"' : ''; ?>>
						<div class="cap-icon"><?php echo \GMProductCore\Homepage\HomepageIcons::svg( (string) $gm_cap['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<h3><?php echo esc_html( (string) $gm_cap['title'] ); ?></h3>
						<?php if ( '' !== (string) $gm_cap['description'] ) : ?>
							<p><?php echo esc_html( (string) $gm_cap['description'] ); ?></p>
						<?php endif; ?>
					</<?php echo esc_attr( $gm_tag ); ?>>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
