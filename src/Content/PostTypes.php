<?php
/**
 * Custom Post Type 注册。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Content;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Services\URLService;

defined( 'ABSPATH' ) || exit;

/**
 * 注册 5 个 内容类型。
 *
 * 与 WooCommerce 的 `product` 完全独立：不改、不读、不写它。
 */
final class PostTypes implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_types' ), 5 );

		/*
		 * 插件内容默认使用「结构化字段 + 一段介绍」的经典编辑页。
		 * 仅 Applications / Services 允许按文章切换古腾堡，切换逻辑见 EditorMode；
		 * 其它 内容类型继续强制经典编辑器，避免把字段面板拆散。
		 */
		add_filter( 'use_block_editor_for_post_type', array( $this, 'force_classic_editor' ), 10, 2 );

		// 列表页显示「顺序」列（配合编辑页的 Order 字段）。
		foreach ( array_keys( ContentSchema::post_types() ) as $gm_type ) {
			add_filter( 'manage_' . $gm_type . '_posts_columns', array( $this, 'add_order_column' ) );
			add_action( 'manage_' . $gm_type . '_posts_custom_column', array( $this, 'render_order_column' ), 10, 2 );
		}
	}

	/**
	 * 在列表页插入「顺序」列。
	 *
	 * @param array<string,string> $columns 列。
	 * @return array<string,string>
	 */
	public function add_order_column( $columns ) {
		$out = array();

		foreach ( (array) $columns as $key => $label ) {
			$out[ $key ] = $label;

			if ( 'title' === $key ) {
				$out['gm_order'] = __( 'Order', 'gm-product-core' );
			}
		}

		return $out;
	}

	/**
	 * 输出「顺序」列的值。
	 *
	 * @param string $column  列名。
	 * @param int    $post_id 文章 ID。
	 */
	public function render_order_column( $column, $post_id ): void {
		if ( 'gm_order' === $column ) {
			echo (int) get_post_field( 'menu_order', $post_id );
		}
	}

	/**
	 * 插件内容默认不使用区块编辑器；Applications / Services 允许按文章切换。
	 *
	 * @param bool   $use       是否使用区块编辑器。
	 * @param string $post_type 内容类型。
	 * @return bool
	 */
	public function force_classic_editor( $use, $post_type ) {
		if ( ! in_array( (string) $post_type, ContentSchema::post_type_names(), true ) ) {
			return $use;
		}

		// 由 EditorMode 按文章 mode 决定；Applications 与 Service 均支持切换。
		if ( in_array( (string) $post_type, array( 'gm_application', 'gm_service' ), true ) ) {
			return $use;
		}

		return false;
	}

	/**
	 * 注册。
	 */
	public function register_post_types(): void {
		foreach ( ContentSchema::post_types() as $post_type => $spec ) {
			$base = URLService::base( $spec['url_key'] );

			register_post_type(
				$post_type,
				array(
					'labels'              => $this->labels( $spec['singular'], $spec['plural'] ),
					'description'         => sprintf(
						/* translators: %s: 内容对象名称 */
						__( '%s content.', 'gm-product-core' ),
						$spec['singular']
					),
					'public'              => true,
					'publicly_queryable'  => true,
					'show_ui'             => true,
					// 企业官网管理：内容类型统一收起在 Product Management 一级菜单下，
					// 由 Menu 类按“首页 → 产品 → 分组 → 应用 → 证书 → 服务 → FAQ”的顺序注册。
					'show_in_menu'        => false,
					'show_in_nav_menus'   => true,
					'show_in_admin_bar'   => true,
					'show_in_rest'        => true,
					'rest_base'           => $this->rest_base( $post_type ),
					'menu_icon'           => $spec['menu_icon'],
					'menu_position'       => $spec['menu_pos'],
					'capability_type'     => array( $post_type, $post_type . 's' ),
					'map_meta_cap'        => true,
					'hierarchical'        => false,
					'has_archive'         => $spec['has_archive'],
					'rewrite'             => array(
						'slug'       => $base,
						// 关键：不继承固定链接前缀。/blog/%postname%/ 下若为 true，产品会变成 /blog/gm-product/…
						'with_front' => false,
						'feeds'      => false,
						'pages'      => true,
					),
					'query_var'           => true,
					'supports'            => $spec['supports'],
					'taxonomies'          => $spec['taxonomies'],
					'delete_with_user'    => false,
				)
			);
		}
	}

	/**
	 * 后台标签。
	 *
	 * 源码用英文，中文等语言通过 .po/.mo 翻译提供 —— 这样插件才能装在任何语言的站点上。
	 *
	 * @param string $singular 单数。
	 * @param string $plural   复数。
	 * @return array<string,string>
	 */
	private function labels( string $singular, string $plural ): array {
		return array(
			'name'                  => $plural,
			'singular_name'         => $singular,
			'menu_name'             => $plural,
			'all_items'             => sprintf( /* translators: %s: 复数名称 */ __( 'All %s', 'gm-product-core' ), $plural ),
			'add_new'               => __( 'Add New', 'gm-product-core' ),
			'add_new_item'          => sprintf( /* translators: %s: 单数名称 */ __( 'Add New %s', 'gm-product-core' ), $singular ),
			'edit_item'             => sprintf( /* translators: %s: 单数名称 */ __( 'Edit %s', 'gm-product-core' ), $singular ),
			'new_item'              => sprintf( /* translators: %s: 单数名称 */ __( 'New %s', 'gm-product-core' ), $singular ),
			'view_item'             => sprintf( /* translators: %s: 单数名称 */ __( 'View %s', 'gm-product-core' ), $singular ),
			'view_items'            => sprintf( /* translators: %s: 复数名称 */ __( 'View %s', 'gm-product-core' ), $plural ),
			'search_items'          => sprintf( /* translators: %s: 复数名称 */ __( 'Search %s', 'gm-product-core' ), $plural ),
			'not_found'             => sprintf( /* translators: %s: 复数名称 */ __( 'No %s found', 'gm-product-core' ), strtolower( $plural ) ),
			'not_found_in_trash'    => sprintf( /* translators: %s: 复数名称 */ __( 'No %s found in Trash', 'gm-product-core' ), strtolower( $plural ) ),
			'archives'              => sprintf( /* translators: %s: 单数名称 */ __( '%s Archives', 'gm-product-core' ), $singular ),
			'attributes'            => sprintf( /* translators: %s: 单数名称 */ __( '%s Attributes', 'gm-product-core' ), $singular ),
			'featured_image'        => __( 'Featured Image', 'gm-product-core' ),
			'set_featured_image'    => __( 'Set featured image', 'gm-product-core' ),
			'remove_featured_image' => __( 'Remove featured image', 'gm-product-core' ),
			'use_featured_image'    => __( 'Use as featured image', 'gm-product-core' ),
			'menu_icon'             => $singular,
			'name_admin_bar'        => $singular,
		);
	}

	/**
	 * REST base。
	 *
	 * @param string $post_type post type。
	 */
	private function rest_base( string $post_type ): string {
		$map = array(
			'gm_product'     => 'products',
			'gm_certificate' => 'certificates',
			'gm_application' => 'applications',
			'gm_service'     => 'services',
			'gm_faq'         => 'faqs',
		);

		return $map[ $post_type ] ?? $post_type;
	}
}
