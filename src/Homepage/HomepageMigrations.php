<?php
/**
 * Homepage Schema 迁移。
 *
 * Homepage Schema 与插件版本完全独立：插件升级不会自动改 Homepage 版本，
 * 只有这里明确升级时才更新。迁移失败不更新版本，下一次后台请求会重试。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 迁移执行器。
 */
final class HomepageMigrations {

	/**
	 * 按版本顺序执行迁移。
	 */
	public static function maybe_migrate(): void {
		$installed = HomepageSettings::get_schema_version();

		if ( '' === $installed ) {
			// 全新安装，或从没有 Homepage 模块的旧版本升级。
			HomepageSettings::init();

			$stored = get_option( HomepageSettings::OPTION, null );

			if ( ! is_array( $stored ) ) {
				Logger::error( 'Homepage 配置初始化失败：Option 不是数组。' );

				return;
			}

			update_option( HomepageSettings::SCHEMA_OPTION, HomepageSettings::SCHEMA_VERSION, false );

			return;
		}

		if ( version_compare( $installed, HomepageSettings::SCHEMA_VERSION, '>=' ) ) {
			return;
		}

		$stored = get_option( HomepageSettings::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		// 1.0.0 是初始版本：新增字段通过“默认值合并”补齐，无需单独迁移函数。
		$merged = HomepageSettings::merge_with_defaults( $stored );

		if ( $merged !== $stored ) {
			$updated = update_option( HomepageSettings::OPTION, $merged, false );

			if ( ! $updated && get_option( HomepageSettings::OPTION ) !== $merged ) {
				Logger::error(
					'Homepage Schema 迁移写入失败',
					array(
						'from' => $installed,
						'to'   => HomepageSettings::SCHEMA_VERSION,
					)
				);

				return;
			}
		}

		update_option( HomepageSettings::SCHEMA_OPTION, HomepageSettings::SCHEMA_VERSION, false );

		Logger::info(
			'Homepage Schema 已升级',
			array(
				'from' => $installed,
				'to'   => HomepageSettings::SCHEMA_VERSION,
			)
		);
	}
}
