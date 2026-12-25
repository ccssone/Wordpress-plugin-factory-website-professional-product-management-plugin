<?php
/**
 * 后台菜单。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin;

use GMProductCore\Admin\Pages\StatusPage;
use GMProductCore\Admin\ProductGroup\ProductGroupPage;
use GMProductCore\Admin\ProductType\ProductTypePage;
use GMProductCore\Admin\Settings\GeneralSettingsPage;
use GMProductCore\Admin\Settings\UrlSettingsPage;
use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Product Management 后台一级菜单。
 *
 * 定位升级为企业官网管理插件后，菜单按运营使用顺序组织：
 * 概览 → 首页 → 产品 → 产品分组 → 产品类型 → 应用 → 证书 → 服务 → FAQ → 设置。
 *
 * 各业务模块仍通过 `gm_core_admin_menu` 追加子菜单；本类只负责一级菜单、
 * 内容类型入口与最终排序。
 */
final class Menu implements ModuleInterface {

	/**
	 * 一级菜单 slug。
	 */
	public const SLUG = 'gm-product-core';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_menu', array( $this, 'reorder_submenus' ), 99 );
	}

	/**
	 * 注册菜单。
	 */
	public function register_menu(): void {
		// 权限由 CapabilityManager::maybe_grant() 在 admin_init 保证已授予 administrator。
		$capability = 'manage_gm_settings';

		add_menu_page(
			__( 'Product Management', 'gm-product-core' ),
			__( 'Product Management', 'gm-product-core' ),
			$capability,
			self::SLUG,
			array( StatusPage::class, 'render' ),
			'dashicons-archive',
			26
		);

		// 与父级同 slug 的子菜单：让父级菜单本身可点开，且标题显示为「概览」。
		add_submenu_page(
			self::SLUG,
			__( 'Overview', 'gm-product-core' ),
			__( 'Overview', 'gm-product-core' ),
			$capability,
			self::SLUG,
			array( StatusPage::class, 'render' )
		);

		/**
		 * 允许各模块追加子菜单。
		 *
		 * @param string $parent_slug 父级菜单 slug。
		 * @param string $capability  所需权限。
		 */
		do_action( 'gm_core_admin_menu', self::SLUG, $capability );

		$this->add_content_menus();
	}

	/**
	 * 内容类型入口。
	 *
	 * CPT 的 show_in_menu 已设为 false（避免 5 个一级菜单把后台撑散），
	 * 这里用 edit.php?post_type=... 作为子菜单 slug，原列表页 / 权限 / URL 全部不变。
	 */
	private function add_content_menus(): void {
		$post_types = array(
			'gm_product',
			'gm_application',
			'gm_certificate',
			'gm_service',
			'gm_faq',
		);

		foreach ( $post_types as $post_type ) {
			$object = get_post_type_object( $post_type );

			if ( ! $object instanceof \WP_Post_Type ) {
				continue;
			}

			$label = isset( $object->labels->menu_name ) ? (string) $object->labels->menu_name : (string) $object->label;
			$cap   = isset( $object->cap->edit_posts ) ? (string) $object->cap->edit_posts : 'manage_gm_settings';

			add_submenu_page(
				self::SLUG,
				$label,
				$label,
				$cap,
				'edit.php?post_type=' . $post_type
			);
		}
	}

	/**
	 * 按企业官网运营顺序重排子菜单。
	 */
	public function reorder_submenus(): void {
		if ( empty( $GLOBALS['submenu'][ self::SLUG ] ) || ! is_array( $GLOBALS['submenu'][ self::SLUG ] ) ) {
			return;
		}

		$desired = array(
			self::SLUG,
			'gm-homepage',
			'edit.php?post_type=gm_product',
			\GMProductCore\Admin\Product\ProductImportExport::SLUG,
			ProductGroupPage::SLUG,
			ProductTypePage::SLUG,
			'edit.php?post_type=gm_application',
			'edit.php?post_type=gm_certificate',
			'edit.php?post_type=gm_service',
			'edit.php?post_type=gm_faq',
			GeneralSettingsPage::SLUG,
			UrlSettingsPage::SLUG,
		);

		$weights = array_flip( $desired );
		$unknown = count( $desired );
		$items   = $GLOBALS['submenu'][ self::SLUG ];
		$indexed = array();

		foreach ( $items as $position => $item ) {
			$slug  = isset( $item[2] ) ? (string) $item[2] : '';
			$indexed[] = array(
				'item'   => $item,
				'weight' => $weights[ $slug ] ?? ( $unknown + $position ),
			);
		}

		usort(
			$indexed,
			static function ( $a, $b ) {
				return $a['weight'] <=> $b['weight'];
			}
		);

		$GLOBALS['submenu'][ self::SLUG ] = array_map(
			static function ( $row ) {
				return $row['item'];
			},
			$indexed
		);
	}
}
