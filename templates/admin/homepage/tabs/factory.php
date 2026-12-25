<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Factory Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_factory      = (array) ( $gm_settings['factory'] ?? array() );
$gm_capabilities = (array) ( $gm_factory['capabilities'] ?? array() );
?>
<section class="tabpane<?php echo 'factory' === $gm_active_tab ? ' active' : ''; ?>" id="factory">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Factory Strength & Quality Control', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '工厂主图 + 四项制造与质量能力。', 'gm-product-core' ); ?></p>
		</div>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '布局：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( 'PC 左侧大图、右侧 2 × 2 能力标签；移动端上图下方 2 × 2。工厂主图建议 1400 × 1100 px（接近 4:3），图片应真实反映工厂、设备或检测环境；避免无关图库图。', 'gm-product-core' ); ?>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Factory Section Content', 'gm-product-core' ); ?></strong>
		</div>
		<div class="panel-body">
			<div class="field-grid">
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Factory Main Image', 'gm-product-core' ), 'image_id', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php
					echo HomepageAdminFields::media( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						'gm_homepage[factory][image_id]',
						(int) ( $gm_factory['image_id'] ?? 0 ),
						__( 'Factory Image<br>1400 × 1100', 'gm-product-core' ),
						__( 'Recommended 1400 × 1100 px; responsive srcset is generated automatically. If empty, the built-in placeholder is used.', 'gm-product-core' ),
						array( 'title' => __( 'Select factory image', 'gm-product-core' ) )
					);
					?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Image Alt', 'gm-product-core' ), 'image_alt', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[factory][image_alt]', (string) ( $gm_factory['image_alt'] ?? '' ), array( 'placeholder' => __( 'Manufacturing facility', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Image Caption', 'gm-product-core' ), 'image_caption' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[factory][image_caption]', (string) ( $gm_factory['image_caption'] ?? '' ), array( 'placeholder' => __( 'Optional', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Eyebrow', 'gm-product-core' ), 'section_eyebrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[factory][section_eyebrow]', (string) ( $gm_factory['section_eyebrow'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Section Heading', 'gm-product-core' ), 'section_heading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[factory][section_heading]', (string) ( $gm_factory['section_heading'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Description', 'gm-product-core' ), 'section_description', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::textarea( 'gm_homepage[factory][section_description]', (string) ( $gm_factory['section_description'] ?? '' ), array( 'rows' => 3 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Section Link URL', 'gm-product-core' ), 'factory_page_url' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[factory][factory_page_url]', (string) ( $gm_factory['factory_page_url'] ?? '' ), array( 'placeholder' => '/factory/' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Factory Capabilities', 'gm-product-core' ); ?> · <?php echo esc_html( (string) count( $gm_capabilities ) ); ?> items</strong>
			<button type="button" class="btn small" data-gm-add="capabilities"><?php esc_html_e( '＋ Add Capability', 'gm-product-core' ); ?></button>
		</div>
		<div class="panel-body">
			<div class="mini-grid" data-gm-repeat="capabilities" data-gm-next="<?php echo esc_attr( (string) count( $gm_capabilities ) ); ?>">
				<?php foreach ( $gm_capabilities as $gm_index => $gm_item ) : ?>
					<?php
					if ( ! is_array( $gm_item ) ) {
						continue;
					}
					$gm_root  = 'gm_homepage[factory][capabilities]';
					$gm_label = __( 'Capability', 'gm-product-core' );
					$gm_mini  = true;
					include GM_CORE_PATH . 'templates/admin/homepage/parts/simple-item.php';
					?>
				<?php endforeach; ?>
			</div>
			<template data-gm-template="capabilities">
				<?php
				$gm_item  = array();
				$gm_index = '__INDEX__';
				$gm_root  = 'gm_homepage[factory][capabilities]';
				$gm_label = __( 'Capability', 'gm-product-core' );
				$gm_mini  = true;
				include GM_CORE_PATH . 'templates/admin/homepage/parts/simple-item.php';
				?>
			</template>
			<div class="hint"><?php esc_html_e( 'Each capability has Sort Order and Status; all four can be enabled or disabled independently.', 'gm-product-core' ); ?></div>
		</div>
	</div>
</section>
