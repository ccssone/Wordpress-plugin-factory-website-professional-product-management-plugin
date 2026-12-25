<?php
/**
 * Homepage Settings · 10. Other Control
 *
 * @package GMProductCore
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

use GMProductCore\Homepage\HomepageAdminFields;

defined( 'ABSPATH' ) || exit;

$gm_other = isset( $gm_settings['other'] ) && is_array( $gm_settings['other'] ) ? $gm_settings['other'] : array();

$gm_archive_rows = array(
	'certificates' => array(
		'label'       => __( 'Certifications Page', 'gm-product-core' ),
		'description' => __( 'Banner and intro text at the top of /certificate/.', 'gm-product-core' ),
	),
	'services'     => array(
		'label'       => __( 'Customization Services Page', 'gm-product-core' ),
		'description' => __( 'Banner and intro text at the top of /service/.', 'gm-product-core' ),
	),
	'applications' => array(
		'label'       => __( 'Applications Page', 'gm-product-core' ),
		'description' => __( 'Banner and intro text at the top of /application/.', 'gm-product-core' ),
	),
	'faqs'         => array(
		'label'       => __( 'FAQ Page', 'gm-product-core' ),
		'description' => __( 'Banner and intro text at the top of /faq/.', 'gm-product-core' ),
	),
);
?>
<section class="tabpane<?php echo 'other' === $gm_active_tab ? ' active' : ''; ?>" id="other">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Other Control', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( 'Banner images and intro text for the four archive pages.', 'gm-product-core' ); ?></p>
		</div>
	</div>

	<div class="helpbox">
		<b><?php esc_html_e( 'Banner 图：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '建议 1920 × 640 px；有图时覆盖默认纯色 Hero，无图时保持原样式。标题与描述显示在图片上，请避免把文字直接做进图片。', 'gm-product-core' ); ?>
	</div>

	<?php foreach ( $gm_archive_rows as $gm_key => $gm_row ) : ?>
		<?php $gm_value = isset( $gm_other[ $gm_key ] ) && is_array( $gm_other[ $gm_key ] ) ? $gm_other[ $gm_key ] : array(); ?>
		<div class="panel">
			<div class="panel-head">
				<strong><?php echo esc_html( (string) $gm_row['label'] ); ?></strong>
				<span class="muted-small"><?php echo esc_html( (string) $gm_row['description'] ); ?></span>
			</div>
			<div class="panel-body">
				<div class="field-grid">
					<div class="field full">
						<?php echo HomepageAdminFields::label( __( 'Banner Image', 'gm-product-core' ), 'banner_id' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php
						echo HomepageAdminFields::media( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'gm_homepage[other][' . $gm_key . '][banner_id]',
							(int) ( $gm_value['banner_id'] ?? 0 ),
							__( 'Archive Banner<br>1920 × 640', 'gm-product-core' ),
							__( 'Optional. Leave empty to keep the current solid-color hero.', 'gm-product-core' ),
							array( 'title' => __( 'Select archive banner', 'gm-product-core' ) )
						);
						?>
					</div>
					<div class="field full">
						<?php echo HomepageAdminFields::label( __( 'Banner Title', 'gm-product-core' ), 'title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo HomepageAdminFields::text( 'gm_homepage[other][' . $gm_key . '][title]', (string) ( $gm_value['title'] ?? '' ), array( 'placeholder' => __( 'Certifications', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="field full">
						<?php echo HomepageAdminFields::label( __( 'Banner Description', 'gm-product-core' ), 'description' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo HomepageAdminFields::textarea( 'gm_homepage[other][' . $gm_key . '][description]', (string) ( $gm_value['description'] ?? '' ), array( 'rows' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
</section>
