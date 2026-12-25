<?php
/**
 * GM 专属权限。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Capability 注册与授予。
 *
 * 原则：激活时授予 administrator 全部 GM 权限；停用不回收（避免误伤已分配的自定义角色）。
 */
final class CapabilityManager {

	/**
	 * 读取配置中的权限清单。
	 *
	 * @return string[]
	 */
	public static function all(): array {
		$config = require GM_CORE_PATH . 'config/capabilities.php';

		return array_merge(
			array_values( $config['global'] ?? array() ),
			...array_map( 'array_values', array_values( $config['content'] ?? array() ) )
		);
	}

	/**
	 * 授予 administrator 全部 GM 权限。
	 */
	public static function grant_to_administrator(): void {
		$role = get_role( 'administrator' );

		if ( ! $role ) {
			return;
		}

		foreach ( self::all() as $cap ) {
			if ( ! $role->has_cap( $cap ) ) {
				$role->add_cap( $cap );
			}
		}

		do_action( 'gm_core_capabilities_granted', $role );
	}

	/**
	 * 兜底补齐权限（每个插件版本只跑一次）。
	 *
	 * 场景：插件被上传覆盖、或激活钩子未执行时，administrator 可能缺 GM 权限，
	 * 导致后台菜单整个消失。这里在后台请求时补一次，避免"装上了却看不见"。
	 */
	public static function maybe_grant(): void {
		$granted_for = (string) get_option( 'gm_core_caps_version', '' );

		if ( GM_CORE_VERSION === $granted_for ) {
			return;
		}

		self::grant_to_administrator();
		update_option( 'gm_core_caps_version', GM_CORE_VERSION, false );
	}

	/**
	 * 判断当前用户是否可以管理 GM 设置。
	 */
	public static function can_manage(): bool {
		return current_user_can( 'manage_gm_settings' ) || current_user_can( 'manage_options' );
	}

	/**
	 * 判断当前用户是否可以管理企业官网首页。
	 */
	public static function can_manage_homepage(): bool {
		return current_user_can( 'manage_gm_homepage' ) || current_user_can( 'manage_options' );
	}
}
