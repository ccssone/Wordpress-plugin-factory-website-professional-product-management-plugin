<?php
/**
 * 数据结构版本管理。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database;

use GMProductCore\Support\Logger;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Schema Version 与插件版本分离管理。
 *
 * - 插件版本升级不一定改数据结构；
 * - 只有数据结构变化时才新增 Migration 并提升 GM_CORE_SCHEMA_VERSION。
 */
final class SchemaManager {

	/**
	 * Schema 版本 Option。
	 */
	public const OPTION = 'gm_core_schema_version';

	/**
	 * 最近一次升级失败的信息（成功后自动删除）。
	 */
	public const ERROR_OPTION = 'gm_core_upgrade_error';

	/**
	 * 取已安装的 Schema 版本；空字符串表示尚未安装。
	 */
	public static function installed_version(): string {
		return (string) get_option( self::OPTION, '' );
	}

	/**
	 * 全新安装。
	 */
	public static function install(): void {
		Settings::init();

		$runner = new MigrationRunner();
		$runner->run( '' );

		update_option( self::OPTION, GM_CORE_SCHEMA_VERSION, false );
		update_option( 'gm_core_installed_at', current_time( 'mysql' ), false );
		update_option( 'gm_core_installed_version', GM_CORE_VERSION, false );

		Logger::info(
			'插件已安装',
			array(
				'plugin_version' => GM_CORE_VERSION,
				'schema_version' => GM_CORE_SCHEMA_VERSION,
			)
		);
	}

	/**
	 * 后台请求时检查并执行升级。
	 */
	public static function maybe_upgrade(): void {
		$installed = self::installed_version();

		if ( '' === $installed ) {
			self::install();
			return;
		}

		if ( version_compare( $installed, GM_CORE_SCHEMA_VERSION, '>=' ) ) {
			return;
		}

		$runner = new MigrationRunner();

		try {
			$runner->run( $installed );
		} catch ( \Throwable $e ) {
			/*
			 * 迁移失败时**不要**把版本号写上去，也不要让后台白屏。
			 * 记录错误、保持旧版本号，下次进后台会重试；管理员能在系统状态页看到原因。
			 */
			update_option(
				self::ERROR_OPTION,
				array(
					'time'    => time(),
					'from'    => $installed,
					'to'      => GM_CORE_SCHEMA_VERSION,
					'message' => $e->getMessage(),
				),
				false
			);

			Logger::error(
				'Schema 升级失败',
				array(
					'from' => $installed,
					'to'   => GM_CORE_SCHEMA_VERSION,
					'error' => $e->getMessage(),
				)
			);

			return;
		}

		delete_option( self::ERROR_OPTION );

		update_option( self::OPTION, GM_CORE_SCHEMA_VERSION, false );

		Logger::info(
			'Schema 升级完成',
			array(
				'from' => $installed,
				'to'   => GM_CORE_SCHEMA_VERSION,
			)
		);
	}

	/**
	 * 系统状态信息。
	 *
	 * @return array<string,mixed>
	 */
	public static function status(): array {
		return array(
			'plugin_version'     => GM_CORE_VERSION,
			'schema_version'     => GM_CORE_SCHEMA_VERSION,
			'installed_schema'   => self::installed_version(),
			'installed_at'       => get_option( 'gm_core_installed_at', '' ),
			'installed_version'  => get_option( 'gm_core_installed_version', '' ),
			'needs_upgrade'      => version_compare( self::installed_version(), GM_CORE_SCHEMA_VERSION, '<' ),
			'upgrade_error'      => (array) get_option( self::ERROR_OPTION, array() ),
		);
	}
}
