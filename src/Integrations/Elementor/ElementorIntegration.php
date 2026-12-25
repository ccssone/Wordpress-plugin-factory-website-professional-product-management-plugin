<?php
/**
 * Elementor 适配。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Integrations\Elementor;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor 可选适配层。
 *
 * 铁律（CONTRACT §0.1 / D1）：
 * - Elementor 未安装或未启用时，本类**一行都不会执行**，更不会触发 Elementor 的类；
 * - 停用 Elementor 后，插件的数据、URL、SEO、默认模板完全不受影响；
 * - 这里只注册"读取 插件数据"的入口（动态标签），不改 插件的任何数据结构。
 */
final class ElementorIntegration implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		if ( ! self::elementor_active() ) {
			// 不加载任何 Elementor 相关代码。
			return;
		}

		if ( did_action( 'elementor/loaded' ) ) {
			$this->boot();
			return;
		}

		add_action( 'elementor/loaded', array( $this, 'boot' ) );
	}

	/**
	 * Elementor 是否已启用。
	 */
	public static function elementor_active(): bool {
		return defined( 'ELEMENTOR_VERSION' ) || did_action( 'elementor/loaded' );
	}

	/**
	 * Elementor 已加载后注册组件。
	 */
	public function boot(): void {
		add_action( 'elementor/dynamic_tags/register_groups', array( $this, 'register_group' ) );
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tags' ) );

		do_action( 'gm_core_elementor_ready' );

		Logger::info( 'Elementor 适配已加载' );
	}

	/**
	 * 注册动态标签分组。
	 *
	 * @param object $dynamic_tags Elementor 动态标签管理器。
	 */
	public function register_group( $dynamic_tags ): void {
		if ( ! is_object( $dynamic_tags ) || ! method_exists( $dynamic_tags, 'register_group' ) ) {
			return;
		}

		$dynamic_tags->register_group(
			'gm-product',
			array( 'title' => __( 'Product Management', 'gm-product-core' ) )
		);
	}

	/**
	 * 注册动态标签。
	 *
	 * @param object $dynamic_tags Elementor 动态标签管理器。
	 */
	public function register_tags( $dynamic_tags ): void {
		if ( ! is_object( $dynamic_tags ) || ! method_exists( $dynamic_tags, 'register' ) ) {
			return;
		}

		$file = GM_CORE_PATH . 'src/Integrations/Elementor/DynamicTags/ProductFieldTag.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		// 直接用 require 而不是让自动加载器去解析：这个文件继承了 Elementor 的类，
		// 一旦在没有 Elementor 的环境被自动加载就是致命错误。
		require_once $file;

		$class = __NAMESPACE__ . '\\DynamicTags\\ProductFieldTag';

		if ( ! class_exists( $class ) ) {
			Logger::warning( 'Elementor 动态标签类未加载', array( 'class' => $class ) );

			return;
		}

		$dynamic_tags->register( new $class() );
	}
}
