<?php
use GMProductCore\Homepage\HomepageAdmin;
use GMProductCore\Homepage\HomepageAdminFields;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageIcons;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Homepage\HomepageUrl;
/**
 * Advantages Tab。
 *
 * @var array<string,mixed> $gm_settings
 * @var string              $gm_active_tab
 */

defined( 'ABSPATH' ) || exit;

$gm_advantages = (array) ( $gm_settings['advantages'] ?? array() );
?>
<section class="tabpane<?php echo 'advantages' === $gm_active_tab ? ' active' : ''; ?>" id="advantages">
	<div class="section-head">
		<div>
			<h2><?php esc_html_e( 'Factory Advantages', 'gm-product-core' ); ?></h2>
			<p><?php esc_html_e( 'Banner 下方四项核心工厂优势。', 'gm-product-core' ); ?></p>
		</div>
		<button type="button" class="btn" data-gm-add="advantages"><?php esc_html_e( '＋ Add Advantage', 'gm-product-core' ); ?></button>
	</div>
	<div class="helpbox">
		<b><?php esc_html_e( '显示规则：', 'gm-product-core' ); ?></b>
		<?php esc_html_e( 'PC 一排 4 项；移动端两排（2 × 2）。建议每项标题简短，描述不超过约 90 个字符。图标优先使用统一风格 SVG / 图标库，不建议上传复杂图片。', 'gm-product-core' ); ?>
	</div>
	<div class="panel">
		<div class="panel-head">
			<strong><?php esc_html_e( 'Advantage Items', 'gm-product-core' ); ?></strong>
			<span class="tag"><?php esc_html_e( 'Recommended: 4 items', 'gm-product-core' ); ?></span>
		</div>
		<div class="panel-body">
			<div data-gm-repeat="advantages" data-gm-next="<?php echo esc_attr( (string) count( $gm_advantages ) ); ?>">
				<?php foreach ( $gm_advantages as $gm_index => $gm_item ) : ?>
					<?php
					if ( ! is_array( $gm_item ) ) {
						continue;
					}
					$gm_root  = 'gm_homepage[advantages]';
					$gm_label = __( 'Advantage', 'gm-product-core' );
					$gm_mini  = false;
					include GM_CORE_PATH . 'templates/admin/homepage/parts/simple-item.php';
					?>
				<?php endforeach; ?>
			</div>
			<template data-gm-template="advantages">
				<?php
				$gm_item  = array();
				$gm_index = '__INDEX__';
				$gm_root  = 'gm_homepage[advantages]';
				$gm_label = __( 'Advantage', 'gm-product-core' );
				$gm_mini  = false;
				include GM_CORE_PATH . 'templates/admin/homepage/parts/simple-item.php';
				?>
			</template>
		</div>
	</div>
</section>
