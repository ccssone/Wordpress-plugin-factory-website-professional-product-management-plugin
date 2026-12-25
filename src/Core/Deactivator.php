<?php
/**
 * 停用流程。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * 插件停用：只清运行态，不删业务数据。
 */
final class Deactivator {

	/**
	 * 停用钩子。
	 */
	public static function deactivate(): void {
		// 清掉插件自己的缓存键，避免启用后读到旧数据。
		delete_option( 'gm_core_frontend_cache_version' );
		delete_option( \GMProductCore\Homepage\HomepageCache::VERSION_OPTION );

		// 删除规则指纹：下次启用时 ensure_rules() 会重新生成一次，
		// 这样即使停用期间规则被别的插件冲掉，启用后也能自愈。
		delete_option( \GMProductCore\Services\URLService::STAMP_OPTION );

		flush_rewrite_rules();

		/**
		 * 插件已停用。
		 *
		 * 注意：这里不清 Capability、不删 Option、不碰任何内容数据。
		 */
		do_action( 'gm_core_deactivated' );
	}
}
