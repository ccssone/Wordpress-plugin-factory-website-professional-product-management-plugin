<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Hero Banners Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_banners = (array) ( $gm_settings['hero']['banners'] ?? array() );
?>
<section class="tabpane<?php echo 'hero' === $gm_active_tab ? ' active' : ''; ?>" id="hero">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Hero Banners', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( '管理首页首屏轮播，最多 6 张启用 Banner。', 'gm-product-core' ); ?></p>
		</div>
		<button type="button" class="btn" data-gm-add="banners"><?php esc_html_e( '＋ Add Banner', 'gm-product-core' ); ?></button>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '模块注意事项：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( '建议 Desktop 1920 × 720 px（约 8:3），Mobile 750 × 900 px（5:6）；使用 WebP/AVIF，单张尽量 ≤ 350 KB。图片中不要烘焙标题文字。第一张 Banner 的 Heading 将作为首页唯一 H1。至少需要 1 张有效 Banner。', 'gm-product-core' ); ?>
	</div>
	<div class="field-grid">
		<div class="field">
			<?php echo HomepageAdminFields::label( __( 'Hero Eyebrow', 'gm-product-core' ), 'eyebrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo HomepageAdminFields::text( 'gm_homepage[hero][eyebrow]', (string) ( $gm_settings['hero']['eyebrow'] ?? '' ), array( 'hint' => __( 'Small text above the H1. Leave empty to hide it.', 'gm-product-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<div data-gm-repeat="banners" data-gm-next="<?php echo esc_attr( (string) count( $gm_banners ) ); ?>">
		<?php foreach ( $gm_banners as $gm_index => $gm_banner ) : ?>
			<?php
			if ( ! is_array( $gm_banner ) ) {
				continue;
			}
			include GM_CORE_PATH . 'templates/admin/homepage/parts/banner.php';
			?>
		<?php endforeach; ?>
	</div>
	<template data-gm-template="banners">
		<?php
		$gm_banner = array();
		$gm_index  = '__INDEX__';
		include GM_CORE_PATH . 'templates/admin/homepage/parts/banner.php';
		?>
	</template>
</section>
