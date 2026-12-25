<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Customization Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_section = (array) ( $gm_settings['customization'] ?? array() );
$gm_items   = (array) ( $gm_section['items'] ?? array() );
?>
<section class="tabpane<?php echo 'custom' === $gm_active_tab ? ' active' : ''; ?>" id="custom">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'OEM Battery Customization', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '四组独立图文内容，后台自定义，不调用 GM Service。', 'gm-product-core' ); ?></p>
		</div>
		<button type="button" class="btn" data-gm-add="customization-items"><?php esc_html_e( '＋ Add Customization Item', 'gm-product-core' ); ?></button>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '图片建议：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '每组使用 4:3 横图，建议 1200 × 900 px；统一视觉风格。Alt Text 必填。默认 4 组：Battery Pack Customization、Electrical Customization、Battery Design & Specifications、Branding & Packaging。', 'gm-product-core' ); ?>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Section Copy', 'gm-product-core' ); ?></strong>
		</div>
		<div class="panel-body">
			<div class="field-grid">
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Section Eyebrow', 'gm-product-core' ), 'section_eyebrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[customization][section_eyebrow]', (string) ( $gm_section['section_eyebrow'] ?? '' ), array( 'hint' => __( 'Small text above the heading. Leave empty to hide it.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Section Heading', 'gm-product-core' ), 'section_heading' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[customization][section_heading]', (string) ( $gm_section['section_heading'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Section Description', 'gm-product-core' ), 'section_description' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::textarea( 'gm_homepage[customization][section_description]', (string) ( $gm_section['section_description'] ?? '' ), array( 'rows' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	</div>
	<div data-gm-repeat="customization-items" data-gm-next="<?php echo esc_attr( (string) count( $gm_items ) ); ?>">
		<?php foreach ( $gm_items as $gm_index => $gm_item ) : ?>
			<?php
			if ( ! is_array( $gm_item ) ) {
				continue;
			}
			include GM_CORE_PATH . 'templates/admin/homepage/parts/customization-item.php';
			?>
		<?php endforeach; ?>
	</div>
	<template data-gm-template="customization-items">
		<?php
		$gm_item  = array();
		$gm_index = '__INDEX__';
		include GM_CORE_PATH . 'templates/admin/homepage/parts/customization-item.php';
		?>
	</template>
</section>
