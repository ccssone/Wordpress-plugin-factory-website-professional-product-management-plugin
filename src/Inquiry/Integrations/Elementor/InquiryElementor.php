<?php
/**
 * Elementor 可选集成（询盘组件）。
 *
 * Elementor 未启用时本类一行都不执行。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Integrations\Elementor;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 注册组件分类与「Inquiry Form」。
 */
final class InquiryElementor implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		if ( ! defined( 'ELEMENTOR_VERSION' ) && ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		if ( did_action( 'elementor/loaded' ) ) {
			$this->boot();

			return;
		}

		add_action( 'elementor/loaded', array( $this, 'boot' ) );
	}

	/**
	 * Elementor 加载完成。
	 */
	public function boot(): void {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	/**
	 * 组件分类。
	 *
	 * @param object $elements_manager Elementor 元素管理器。
	 */
	public function register_category( $elements_manager ): void {
		if ( ! is_object( $elements_manager ) || ! method_exists( $elements_manager, 'add_category' ) ) {
			return;
		}

		$elements_manager->add_category(
			'gm-inquiry',
			array(
				'title' => __( 'Inquiry & Forms', 'gm-product-core' ),
				'icon'  => 'eicon-email',
			)
		);
	}

	/**
	 * 注册组件。
	 *
	 * @param object $widgets_manager Elementor 组件管理器。
	 */
	public function register_widget( $widgets_manager ): void {
		if ( ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}

		require_once GM_CORE_PATH . 'src/Inquiry/Integrations/Elementor/InquiryFormWidget.php';

		$class = __NAMESPACE__ . '\\InquiryFormWidget';

		if ( class_exists( $class ) ) {
			$widgets_manager->register( new $class() );
		}
	}
}
