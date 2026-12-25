<?php
/**
 * 全站 CTA 带（原型各页底部的 Need Help 区块）。
 *
 * 询盘模块接入：只保留原有标题 / 文案 / 按钮；按钮唤起弹窗，
 * 页面底部不再输出任何可见的询盘区块。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_url = \GMProductCore\Services\URLService::contact_link();

$gm_inquiry_href = \GMProductCore\Inquiry\Services\Renderer::cta_href( $gm_url );
$gm_inquiry_attr = \GMProductCore\Inquiry\Services\Renderer::trigger_attr();

// 产品详情页：弹窗表单默认带入当前产品与 Product Type，减少重复选择。
$gm_inquiry_product = is_singular( 'gm_product' ) ? (int) get_queried_object_id() : 0;
$gm_inquiry_type    = is_singular( 'gm_product' ) ? (string) ( $gm['type_key'] ?? '' ) : '';
?>
<section class="cta">
	<h2><?php esc_html_e( 'Need Help With Your Battery Project?', 'gm-product-core' ); ?></h2>
	<p><?php esc_html_e( 'Contact our team to discuss product requirements and technical questions.', 'gm-product-core' ); ?></p>
	<a class="btn btn-light" href="<?php echo esc_url( $gm_inquiry_href ); ?>"<?php echo $gm_inquiry_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已由 Renderer 转义 ?>><?php esc_html_e( 'Contact Us', 'gm-product-core' ); ?></a>
</section>

<?php
echo \GMProductCore\Inquiry\Services\Renderer::modal(
	0,
	array(
		'title'             => __( 'Request a Quote', 'gm-product-core' ),
		'preselect_product' => $gm_inquiry_product,
		'preselect_type'    => $gm_inquiry_type,
	)
); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer 内部已转义
