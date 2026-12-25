<?php
/**
 * 后台资源加载。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 只在 GM 相关后台页面加载 CSS/JS，避免污染整个 wp-admin。
 */
final class Assets implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * 入队资源。
	 *
	 * @param string $hook_suffix 当前后台页面标识。
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! $this->is_gm_screen( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style(
			'gm-core-admin',
			GM_CORE_URL . 'assets/css/admin.css',
			array(),
			GM_CORE_VERSION
		);

		if ( ! $this->needs_editor_assets() ) {
			return;
		}

		// 媒体选择器需要 WordPress 的媒体弹窗脚本。
		wp_enqueue_media();

		wp_enqueue_script(
			'gm-core-admin',
			GM_CORE_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			GM_CORE_VERSION,
			true
		);

		wp_localize_script(
			'gm-core-admin',
			'gmCoreAdmin',
			array(
				'strings' => array(
					'galleryTitle'   => __( 'Select product images', 'gm-product-core' ),
					'datasheetTitle' => __( 'Select datasheet PDF', 'gm-product-core' ),
					'attachTitle'    => __( 'Select file', 'gm-product-core' ),
					'typeWarning'    => __( 'Product Type changed. Fields reload after saving; values of fields that no longer belong to this type are kept in the database but hidden.', 'gm-product-core' ),
				),
			)
		);
	}

	/**
	 * 判断当前是否 GM 后台页面。
	 *
	 * @param string $hook_suffix 页面标识。
	 */
	private function is_gm_screen( string $hook_suffix ): bool {
		if ( str_contains( $hook_suffix, Menu::SLUG ) ) {
			return true;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		/**
		 * GM 后台页面所涉及的 post type 列表。
		 *
		 * @param string[] $post_types post type 列表。
		 */
		$post_types = apply_filters(
			'gm_core_admin_screen_post_types',
			array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' )
		);

		if ( in_array( $screen->post_type, $post_types, true ) ) {
			return true;
		}

		// 分类法页面（产品分组）也要加载 GM 组件样式。
		return 'gm_product_group' === ( $screen->taxonomy ?? '' );
	}

	/**
	 * 当前是否需要编辑器资源（重复器 / 媒体选择器 / 类型切换）。
	 *
	 * 覆盖两类页面：插件内容编辑页（post）与产品分组分类页（edit-tags / term）。
	 */
	private function needs_editor_assets(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		if ( 'post' === $screen->base ) {
			return in_array( $screen->post_type, array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ), true );
		}

		// 产品分组的新建/编辑分类页也需要媒体选择器（图标）。
		if ( in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
			return 'gm_product_group' === ( $screen->taxonomy ?? '' );
		}

		return false;
	}
}
