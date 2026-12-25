<?php
/**
 * Inquiry & Forms 模块入口。
 *
 * 本模块是 gm-product-core 1.5.5 之上的**增量模块**：
 * - 不改变既有 Product / Certificate / Application / Service / FAQ / Homepage 的业务逻辑；
 * - 通过公开 Repository / Service / ProductTypeRegistry 读取产品数据；
 * - 需要接入前端的页面只做「追加表单」的兼容性改动。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 询盘模块启动器。
 *
 * 只负责把子模块的 hook 注册到 WordPress；业务规则在 Services / Repositories。
 */
final class InquiryModule implements ModuleInterface {

	/**
	 * 模块版本（与插件版本解耦，供前端缓存使用）。
	 */
	public const VERSION = '1.0.0';

	/**
	 * 是否已经启动。
	 */
	private static bool $booted = false;

	/**
	 * 注册全部 hook。
	 */
	public function register(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		$modules = array(
			\GMProductCore\Inquiry\Admin\InquiryMenu::class,
			\GMProductCore\Inquiry\Admin\InquiryAssets::class,
			\GMProductCore\Inquiry\Admin\Preview::class,
			\GMProductCore\Inquiry\Admin\MetaBoxes\FormAssociationMetaBox::class,
			\GMProductCore\Inquiry\Frontend\InquiryFrontend::class,
			\GMProductCore\Inquiry\Integrations\Elementor\InquiryElementor::class,
			\GMProductCore\Inquiry\Tracking\Tracking::class,
			\GMProductCore\Inquiry\Email\EmailModule::class,
			\GMProductCore\Inquiry\Maintenance::class,
		);

		/**
		 * 过滤 Inquiry 子模块列表。
		 *
		 * @param string[] $modules 实现 ModuleInterface 的类名。
		 */
		$modules = apply_filters( 'gm_inquiry_modules', $modules );

		foreach ( $modules as $class ) {
			if ( ! class_exists( $class ) || ! is_subclass_of( $class, ModuleInterface::class ) ) {
				continue;
			}

			( new $class() )->register();
		}

		add_action( 'gm_core_deactivated', array( self::class, 'clear_schedules' ) );

		/**
		 * 询盘模块启动完成。
		 */
		do_action( 'gm_inquiry_loaded', $this );
	}

	/**
	 * 停用插件时清掉询盘的定时任务（不删业务数据）。
	 */
	public static function clear_schedules(): void {
		wp_clear_scheduled_hook( \GMProductCore\Inquiry\Email\EmailQueueWorker::HOOK );
		wp_clear_scheduled_hook( \GMProductCore\Inquiry\Email\EmailQueueWorker::CRON_HOOK );
		wp_clear_scheduled_hook( \GMProductCore\Inquiry\Maintenance::HOOK );
	}
}
