<?php
/**
 * 内容模型定义（CPT / Taxonomy / Meta 的唯一真相源）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Content;

defined( 'ABSPATH' ) || exit;

/**
 * 内容模型的一处定义，三处消费：
 *   PostTypes      —— 注册 CPT
 *   Taxonomies     —— 注册 Taxonomy
 *   MetaRegistry   —— 注册 Meta（含 sanitize / authorize）
 *
 * 改 Meta Key 或类型只改这里；不得在别处另写一份字典。
 * 与 docs/CONTRACT.md §1 / §2 一一对应。
 */
final class ContentSchema {

	/**
	 * SEO 字段：所有带独立详情页的对象共用。
	 */
	public const SEO_META = array(
		'_gm_seo_title'       => array( 'string', 'text' ),
		'_gm_seo_description' => array( 'string', 'textarea' ),
		'_gm_seo_canonical'   => array( 'string', 'url' ),
		'_gm_seo_robots'      => array( 'object', 'seo_robots' ),
	);

	/**
	 * 语言字段。
	 */
	public const LANGUAGE_META = array(
		'_gm_language'             => array( 'string', 'language' ),
		'_gm_translation_group_id' => array( 'string', 'text' ),
	);

	/**
	 * 产品 Meta。
	 */
	public const PRODUCT_META = array(
		'_gm_product_model'          => array( 'string', 'text' ),
		'_gm_product_type'           => array( 'string', 'type_key' ),
		'_gm_product_field_values'   => array( 'object', 'field_values' ),
		'_gm_product_features'       => array( 'array', 'string_list' ),
		'_gm_product_gallery_ids'    => array( 'array', 'id_list' ),
		'_gm_product_price'          => array( 'string', 'price' ),
		'_gm_product_currency'       => array( 'string', 'currency' ),
		'_gm_product_price_visible'  => array( 'boolean', 'bool' ),
		'_gm_product_cta_config'     => array( 'object', 'cta_config' ),
		'_gm_relations'              => array( 'array', 'relations' ),
		'_gm_external_links'         => array( 'array', 'external_links' ),
	);

	/**
	 * 认证 Meta。
	 */
	public const CERTIFICATE_META = array(
		'_gm_certificate_icon_id'      => array( 'integer', 'id' ),
		'_gm_certificate_image_id'     => array( 'integer', 'id' ),
		'_gm_certificate_pdf_id'       => array( 'integer', 'id' ),
		'_gm_certificate_number'       => array( 'string', 'text' ),
		'_gm_certificate_issuer'       => array( 'string', 'text' ),
		'_gm_certificate_issue_date'   => array( 'string', 'date' ),
		'_gm_certificate_expiry_date'  => array( 'string', 'date' ),
		'_gm_certificate_type_targets' => array( 'array', 'type_key_list' ),
		'_gm_certificate_product_targets' => array( 'array', 'id_list' ),
		'_gm_certificate_sort_order'   => array( 'integer', 'int' ),
	);

	/**
	 * 应用 Meta。
	 */
	public const APPLICATION_META = array(
		'_gm_application_summary'          => array( 'string', 'textarea' ),
		'_gm_application_icon_id'          => array( 'integer', 'id' ),
		'_gm_application_battery_types'    => array( 'array', 'string_list' ),
		'_gm_application_voltages'         => array( 'array', 'string_list' ),
		'_gm_application_product_targets'  => array( 'array', 'id_list' ),
		'_gm_application_sort_order'       => array( 'integer', 'int' ),
	);

	/**
	 * 服务 Meta。
	 */
	public const SERVICE_META = array(
		'_gm_service_summary'         => array( 'string', 'textarea' ),
		'_gm_service_icon_id'         => array( 'integer', 'id' ),
		'_gm_service_items'           => array( 'array', 'service_items' ),
		'_gm_service_product_targets' => array( 'array', 'id_list' ),
		'_gm_service_sort_order'      => array( 'integer', 'int' ),
	);

	/**
	 * FAQ Meta。
	 */
	public const FAQ_META = array(
		'_gm_faq_type_targets'    => array( 'array', 'type_key_list' ),
		'_gm_faq_product_targets' => array( 'array', 'id_list' ),
		'_gm_faq_sort_order'      => array( 'integer', 'int' ),
	);

	/**
	 * 分组（term）Meta。
	 */
	public const GROUP_TERM_META = array(
		'_gm_group_sort_order' => array( 'integer', 'int' ),
		'_gm_group_icon_id'    => array( 'integer', 'id' ),
		'_gm_group_status'     => array( 'string', 'text' ),
	);

	/**
	 * 证书分组（term）Meta。
	 */
	public const CERT_GROUP_TERM_META = array(
		'_gm_certificate_group_sort_order' => array( 'integer', 'int' ),
	);

	/**
	 * CPT 定义。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function post_types(): array {
		return array(
			'gm_product'     => array(
				'singular'    => 'Product',
				'plural'      => 'Products',
				'menu_icon'   => 'dashicons-products',
				'menu_pos'    => 26.1,
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'page-attributes' ),
				'taxonomies'  => array( 'gm_product_group' ),
				'has_archive' => true,
				'url_key'     => 'product_base',
			),
			'gm_certificate' => array(
				'singular'    => 'Certificate',
				'plural'      => 'Certificates',
				'menu_icon'   => 'dashicons-awards',
				'menu_pos'    => 26.2,
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'taxonomies'  => array( 'gm_certificate_group' ),
				'has_archive' => true,
				'url_key'     => 'certificate_base',
			),
			'gm_application' => array(
				'singular'    => 'Application',
				'plural'      => 'Applications',
				'menu_icon'   => 'dashicons-screenoptions',
				'menu_pos'    => 26.3,
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'taxonomies'  => array(),
				'has_archive' => true,
				'url_key'     => 'application_base',
			),
			'gm_service'     => array(
				'singular'    => 'Service',
				'plural'      => 'Services',
				'menu_icon'   => 'dashicons-admin-tools',
				'menu_pos'    => 26.4,
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'taxonomies'  => array(),
				'has_archive' => true,
				'url_key'     => 'service_base',
			),
			'gm_faq'         => array(
				'singular'    => 'FAQ',
				'plural'      => 'FAQs',
				'menu_icon'   => 'dashicons-editor-help',
				'menu_pos'    => 26.5,
				'supports'    => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'taxonomies'  => array(),
				'has_archive' => true,
				'url_key'     => 'faq_base',
			),
		);
	}

	/**
	 * Taxonomy 定义。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function taxonomies(): array {
		return array(
			'gm_product_group' => array(
				'singular'     => 'Product Group',
				'plural'       => 'Product Groups',
				'object_types' => array( 'gm_product' ),
				'hierarchical' => true,
				'max_depth'    => 3,
				'url_key'      => 'product_group_base',
			),
			'gm_faq_category'  => array(
				'singular'     => 'FAQ Category',
				'plural'       => 'FAQ Categories',
				'object_types' => array( 'gm_faq' ),
				'hierarchical' => false,
				'url_key'      => '',
			),
			/*
			 * 证书分组：独立于产品类型的归类维度。
			 * 证书可能只关联某个类型下的单个产品（而不是整个类型），所以不能用产品类型代替分组。
			 * 分组结构建议与产品类型保持一致，便于前台归类展示，但不做强制绑定。
			 */
			'gm_certificate_group' => array(
				'singular'     => 'Certificate Group',
				'plural'       => 'Certificate Groups',
				'object_types' => array( 'gm_certificate' ),
				'hierarchical' => true,
				'max_depth'    => 3,
				'url_key'      => '',
			),
		);
	}

	/**
	 * 某个 post type 的 Meta 定义。
	 *
	 * @param string $post_type post type。
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function meta_for( string $post_type ): array {
		$own = match ( $post_type ) {
			'gm_product'     => self::PRODUCT_META,
			'gm_certificate' => self::CERTIFICATE_META,
			'gm_application' => self::APPLICATION_META,
			'gm_service'     => self::SERVICE_META,
			'gm_faq'         => self::FAQ_META,
			default          => array(),
		};

		return array_merge( $own, self::LANGUAGE_META, self::SEO_META );
	}

	/**
	 * GM 全部 post type 名。
	 *
	 * @return string[]
	 */
	public static function post_type_names(): array {
		return array_keys( self::post_types() );
	}

	/**
	 * 支持动态参数的 post type（只有产品）。
	 *
	 * @return string[]
	 */
	public static function field_value_post_types(): array {
		return array( 'gm_product' );
	}
}
