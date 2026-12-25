<?php
/**
 * Taxonomy 注册。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Content;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Services\URLService;

defined( 'ABSPATH' ) || exit;

/**
 * 注册产品分组 Taxonomy。
 *
 * 与 WooCommerce 的 `product_cat` 完全独立，互不影响。
 */
final class Taxonomies implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_taxonomies' ), 6 );
	}

	/**
	 * 注册。
	 */
	public function register_taxonomies(): void {
		$rest_bases = array(
			'gm_product_group'     => 'product-groups',
			'gm_faq_category'      => 'faq-categories',
			'gm_certificate_group' => 'certificate-groups',
		);
		$assign_caps = array(
			'gm_product_group'     => 'edit_gm_products',
			'gm_faq_category'      => 'edit_gm_products',
			'gm_certificate_group' => 'edit_gm_certificates',
		);

		foreach ( ContentSchema::taxonomies() as $taxonomy => $spec ) {
			$has_url = ! empty( $spec['url_key'] );
			$base    = $has_url ? URLService::base( $spec['url_key'] ) : '';

			register_taxonomy(
				$taxonomy,
				$spec['object_types'],
				array(
					'labels'            => $this->labels( $spec['singular'], $spec['plural'] ),
					'description'       => sprintf(
						/* translators: %s: 分类名称 */
						__( '%s for navigation and archives.', 'gm-product-core' ),
						$spec['singular']
					),
					'public'            => true,
					'publicly_queryable' => $has_url,
					'show_ui'           => true,
					// 产品分组改由插件自建管理页（按 UI 原型 03），原生菜单不再出现；
					// show_ui 仍为 true，产品编辑页上的分组选择框照旧可用。
					'show_in_menu'      => 'gm_product_group' === $taxonomy ? false : true,
					'show_in_nav_menus' => true,
					'show_in_rest'      => true,
					'rest_base'         => $rest_bases[ $taxonomy ] ?? $taxonomy,
					'hierarchical'      => $spec['hierarchical'],
					// 无 URL 需求的分类（如 FAQ 分类、证书分组）不注册归档路由。
					'rewrite'           => $has_url ? array(
						'slug'         => $base,
						'with_front'   => false,
						'hierarchical' => true,
					) : false,
					'query_var'         => $has_url,
					'capabilities'      => array(
						'manage_terms' => 'manage_gm_settings',
						'edit_terms'   => 'manage_gm_settings',
						'delete_terms' => 'manage_gm_settings',
						'assign_terms' => $assign_caps[ $taxonomy ] ?? 'edit_gm_products',
					),
				)
			);
		}
	}

	/**
	 * 后台标签。
	 *
	 * @param string $singular 单数。
	 * @param string $plural   复数。
	 * @return array<string,string>
	 */
	private function labels( string $singular, string $plural ): array {
		return array(
			'name'              => $plural,
			'singular_name'     => $singular,
			'menu_name'         => $plural,
			'all_items'         => sprintf( /* translators: %s: 复数名称 */ __( 'All %s', 'gm-product-core' ), $plural ),
			'add_new_item'      => sprintf( /* translators: %s: 单数名称 */ __( 'Add New %s', 'gm-product-core' ), $singular ),
			'edit_item'         => sprintf( /* translators: %s: 单数名称 */ __( 'Edit %s', 'gm-product-core' ), $singular ),
			'new_item_name'     => sprintf( /* translators: %s: 单数名称 */ __( 'New %s Name', 'gm-product-core' ), $singular ),
			'parent_item'       => __( 'Parent', 'gm-product-core' ),
			'parent_item_colon' => __( 'Parent:', 'gm-product-core' ),
			'search_items'      => sprintf( /* translators: %s: 复数名称 */ __( 'Search %s', 'gm-product-core' ), $plural ),
			'not_found'         => sprintf( /* translators: %s: 复数名称 */ __( 'No %s found', 'gm-product-core' ), strtolower( $plural ) ),
			'back_to_items'     => sprintf( /* translators: %s: 复数名称 */ __( 'Back to %s', 'gm-product-core' ), $plural ),
		);
	}
}
