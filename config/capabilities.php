<?php
/**
 * 权限清单。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * 结构：
 *   global  —— 插件级管理权限；
 *   content —— 按内容对象细分的编辑权限。
 *
 * ★ 必须同时包含 **复数** 与 **单数** 两组能力。
 *
 * WordPress 的 `map_meta_cap` 对"自己的文章"用的是**单数**能力
 * （`edit_gm_product`），对"别人的文章"才用复数（`edit_gm_products`）。
 * 只授予复数会出现一个很隐蔽的现象：**列表里看不到「编辑」链接**，
 * 因为 `edit_post` 判定失败，只剩「查看」。
 */
$gm_core_capability_sets = array();

$gm_core_content_types = array(
	'gm_product'     => array( 'gm_product', 'gm_products' ),
	'gm_certificate' => array( 'gm_certificate', 'gm_certificates' ),
	'gm_application' => array( 'gm_application', 'gm_applications' ),
	'gm_service'     => array( 'gm_service', 'gm_services' ),
	'gm_faq'         => array( 'gm_faq', 'gm_faqs' ),
);

foreach ( $gm_core_content_types as $gm_core_post_type => $gm_core_names ) {
	list( $singular, $plural ) = $gm_core_names;

	$gm_core_capability_sets[ $gm_core_post_type ] = array(
		// 复数：别人的文章 / 批量操作
		'edit_' . $plural,
		'edit_others_' . $plural,
		'edit_published_' . $plural,
		'edit_private_' . $plural,
		'publish_' . $plural,
		'delete_' . $plural,
		'delete_others_' . $plural,
		'delete_published_' . $plural,
		'delete_private_' . $plural,
		'read_private_' . $plural,
		// 单数：自己的文章（少了这组，列表就没有「编辑」）
		'edit_' . $singular,
		'read_' . $singular,
		'delete_' . $singular,
	);
}

return array(
	'global'  => array(
		'manage_gm_settings',
		'manage_gm_homepage',
		'manage_gm_product_types',
		'manage_gm_relations',
		// Inquiry & Forms（I09 权限模型）。
		'manage_gm_forms',
		'view_gm_inquiries',
		'manage_gm_inquiries',
		'export_gm_inquiries',
		'manage_gm_inquiry_settings',
		'manage_gm_email_settings',
		'view_gm_email_logs',
		'retry_gm_email',
	),
	'content' => $gm_core_capability_sets,
);
