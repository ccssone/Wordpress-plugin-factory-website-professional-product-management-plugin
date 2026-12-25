<?php
/**
 * 默认设置。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

/*
 * 与 docs/CONTRACT.md §3.1 保持一致。改这里必须同步改契约文档。
 */
return array(
	'general'   => array(
		'plugin_enabled' => true,
	),
	'url'       => array(
		'product_base'       => 'gm-product',
		'product_group_base' => 'gm-product-group',
		'product_types_base' => 'product-types',
		'product_type_base'  => 'product-type',
		'certificate_base'   => 'certificate',
		'application_base'   => 'application',
		'service_base'       => 'service',
		'faq_base'           => 'faq',
	),
	'seo'       => array(
		'enable_default_output' => true,
		'adapter'               => 'auto',
	),
	'frontend'  => array(
		'default_template_enabled' => true,
		// 空字符串 = 未配置。此时「技术咨询 / 询价」按钮不输出，避免跳到不存在的页面。
		'contact_url'              => '',
		// 品牌名：用于产品页区块标题前缀（品牌 + 类型 + 型号）。留空则用站点标题。
		'brand_name'               => '',
	),
	'credit'    => array(
		// 后台页脚署名：默认开启，站长可在「前台设置」关闭。
		'enabled' => true,
	),
	'elementor' => array(
		'integration_enabled' => true,
	),
	'language'  => array(
		// native = 插件自管（唯一真相源）；polylang = 由适配器同步。
		'mode'    => 'native',
		'default' => 'en',
	),
);
