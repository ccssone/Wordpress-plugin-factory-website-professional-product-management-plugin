<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * CTA Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_cta    = (array) ( $gm_settings['cta'] ?? array() );
$gm_status = ! isset( $gm_cta['status'] ) || ! empty( $gm_cta['status'] );
?>
<section class="tabpane<?php echo 'cta' === $gm_active_tab ? ' active' : ''; ?>" id="cta">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Call to Action', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '首页底部 CTA 区域。Footer 继续使用 WordPress 当前主题输出。', 'gm-product-core' ); ?></p>
		</div>
	</div>
	<div class="gm-home-notice warn">
		<b><?php esc_html_e( 'Footer 边界说明：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '本页面只管理 CTA，不提供重复的 Footer Logo、Footer 菜单、公司信息或版权设置。Footer 统一由当前 WordPress 主题管理和渲染。', 'gm-product-core' ); ?>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Homepage CTA', 'gm-product-core' ); ?></strong>
			<span class="tag <?php echo $gm_status ? 'good' : ''; ?>" data-gm-status-tag><?php echo $gm_status ? esc_html__( 'Enabled', 'gm-product-core' ) : esc_html__( 'Disabled', 'gm-product-core' ); ?></span>
		</div>
		<div class="panel-body">
			<div class="field-grid">
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Heading', 'gm-product-core' ), 'heading', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[cta][heading]', (string) ( $gm_cta['heading'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field full">
					<?php echo HomepageAdminFields::label( __( 'Description', 'gm-product-core' ), 'description', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::textarea( 'gm_homepage[cta][description]', (string) ( $gm_cta['description'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Button Text', 'gm-product-core' ), 'button_text', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[cta][button_text]', (string) ( $gm_cta['button_text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Button URL', 'gm-product-core' ), 'button_url', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::text( 'gm_homepage[cta][button_url]', (string) ( $gm_cta['button_url'] ?? '' ), array( 'placeholder' => '/contact/' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="field">
					<?php echo HomepageAdminFields::label( __( 'Status', 'gm-product-core' ), 'status', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo HomepageAdminFields::status_select( 'gm_homepage[cta][status]', $gm_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	</div>
	<div class="preview-card">
		<b><?php esc_html_e( 'Theme Footer (not managed here)', 'gm-product-core' ); ?></b>
		<p class="muted-small"><?php esc_html_e( 'Logo · Footer Navigation · Company Information · Contact Details · Privacy Policy · Copyright', 'gm-product-core' ); ?></p>
		<span class="tag"><?php esc_html_e( 'Rendered by active WordPress theme', 'gm-product-core' ); ?></span>
	</div>
</section>
