<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Products Tab。
 *
 * @var array<string,mixed>            $gm_settings
 * @var array<int,array<string,mixed>> $gm_groups
 * @var string                         $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_product_groups = (array) ( $gm_settings['products']['groups'] ?? array() );
?>
<section class="tabpane<?php echo 'products' === $gm_active_tab ? ' active' : ''; ?>" id="products">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Wholesale Battery Products', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '按 Product Group 建立首页产品 Tab，每组最多精选 4 个产品。', 'gm-product-core' ); ?></p>
		</div>
		<button type="button" class="btn" data-gm-add="product-groups"><?php esc_html_e( '＋ Add Product Group Tab', 'gm-product-core' ); ?></button>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '重要关联规则：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '数据源必须是 Product Group，不是 Product Type。产品候选只允许显示明确关联当前 Group 的已发布产品；不继承父级分组。每组最多 4 个产品；无有效产品的 Tab 前端自动隐藏。产品卡不显示价格。', 'gm-product-core' ); ?>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Section Copy', 'gm-product-core' ); ?></strong>
		</div>
		<div class="panel-body">
			<div class="field-grid">
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Section Eyebrow', 'gm-product-core' ), 'section_eyebrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[products][section_eyebrow]', (string) ( $gm_settings['products']['section_eyebrow'] ?? '' ), array( 'hint' => __( 'Small text above the heading, e.g. OUR PRODUCT RANGE. Leave empty to hide it.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Section Heading', 'gm-product-core' ), 'section_heading' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[products][section_heading]', (string) ( $gm_settings['products']['section_heading'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Section Description', 'gm-product-core' ), 'section_description' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::textarea( 'gm_homepage[products][section_description]', (string) ( $gm_settings['products']['section_description'] ?? '' ), array( 'rows' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	</div>
	<div data-gm-repeat="product-groups" data-gm-next="<?php echo esc_attr( (string) count( $gm_product_groups ) ); ?>">
		<?php foreach ( $gm_product_groups as $gm_index => $gm_group ) : ?>
			<?php
			if ( ! is_array( $gm_group ) ) {
				continue;
			}
			include GM_CORE_PATH . 'templates/admin/homepage/parts/product-group.php';
			?>
		<?php endforeach; ?>
	</div>
	<template data-gm-template="product-groups">
		<?php
		$gm_group = array();
		$gm_index = '__INDEX__';
		include GM_CORE_PATH . 'templates/admin/homepage/parts/product-group.php';
		?>
	</template>
</section>
