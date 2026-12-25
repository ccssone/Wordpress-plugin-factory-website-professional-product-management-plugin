<?php
/**
 * 激活流程。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Core;

use GMProductCore\Database\SchemaManager;
use GMProductCore\Security\CapabilityManager;

defined( 'ABSPATH' ) || exit;

/**
 * 插件激活：检查环境 → 授予权限 → 建 Schema → 刷新重写规则。
 */
final class Activator {

	/**
	 * 激活钩子。
	 */
	public static function activate(): void {
		// 环境不达标：不安装、不改数据，直接给出提示后中止。
		if ( ! Environment::satisfied() ) {
			deactivate_plugins( GM_CORE_BASENAME );

			$problems = Environment::problems();

			if ( ! $problems ) {
				$problems = array( __( '运行环境不满足要求，插件未启用。', 'gm-product-core' ) );
			}

			wp_die(
				esc_html( implode( ' ', $problems ) ),
				esc_html__( 'Product Management 无法启用', 'gm-product-core' ),
				array( 'back_link' => true )
			);
		}

		CapabilityManager::grant_to_administrator();
		SchemaManager::install();

		// Homepage 配置与插件 Schema 相互独立：只初始化，不覆盖已有配置。
		\GMProductCore\Homepage\HomepageSettings::install();

		/*
		 * 这里**不能**直接 flush_rewrite_rules()。
		 *
		 * 激活发生在 init 之后，而此刻插件刚被启用，插件的 CPT 还没有注册过，
		 * 直接刷新生成出来的规则里一条 插件规则都没有 —— 结果就是"激活成功、页面全 404"。
		 * 正确做法：只打标记，等下一次请求的 init（CPT 已注册）由 URLService 真正刷新。
		 */
		\GMProductCore\Services\URLService::mark_flush_needed();

		/**
		 * 插件已激活。
		 */
		do_action( 'gm_core_activated' );
	}
}
