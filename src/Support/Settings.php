<?php
/**
 * 全局设置的读写封装。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * `gm_core_settings` 的结构化访问器。
 *
 * 所有设置读写必须经过本类，不允许直接 get_option 拼数组。
 */
final class Settings {

	/**
	 * Option 名称。
	 */
	public const OPTION = 'gm_core_settings';

	/**
	 * 默认值缓存。
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $defaults = null;

	/**
	 * 首次加载：确保默认配置已写入。
	 */
	public static function init(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * 默认配置。
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		if ( null === self::$defaults ) {
			self::$defaults = require GM_CORE_PATH . 'config/defaults.php';
		}

		return self::$defaults;
	}

	/**
	 * 读取全部设置（已与默认值合并）。
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return self::merge( self::defaults(), $stored );
	}

	/**
	 * 按点号路径读取。
	 *
	 * Settings::get('url.product_base', 'gm-product')
	 *
	 * @param string $path    点号分隔路径。
	 * @param mixed  $default 缺省值。
	 * @return mixed
	 */
	public static function get( string $path, mixed $default = null ): mixed {
		$value = self::all();

		foreach ( explode( '.', $path ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $default;
			}
			$value = $value[ $segment ];
		}

		return $value;
	}

	/**
	 * 按点号路径写入并持久化。
	 *
	 * @param string $path  点号分隔路径。
	 * @param mixed  $value 新值。
	 */
	public static function set( string $path, mixed $value ): bool {
		$settings = self::all();
		$segments = explode( '.', $path );
		$cursor   = &$settings;

		foreach ( $segments as $index => $segment ) {
			if ( $index === count( $segments ) - 1 ) {
				$cursor[ $segment ] = $value;
				break;
			}

			if ( ! isset( $cursor[ $segment ] ) || ! is_array( $cursor[ $segment ] ) ) {
				$cursor[ $segment ] = array();
			}

			$cursor = &$cursor[ $segment ];
		}

		unset( $cursor );

		$updated = update_option( self::OPTION, $settings );

		if ( $updated ) {
			/**
			 * 设置已变更。
			 *
			 * @param array<string,mixed> $settings 变更后的全部设置。
			 */
			do_action( 'gm_core_settings_updated', $settings );
		}

		return $updated;
	}

	/**
	 * 递归合并：$overrides 覆盖 $base。
	 *
	 * @param array<string,mixed> $base      默认值。
	 * @param array<string,mixed> $overrides 已存值。
	 * @return array<string,mixed>
	 */
	private static function merge( array $base, array $overrides ): array {
		foreach ( $overrides as $key => $value ) {
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) ) {
				$base[ $key ] = self::merge( $base[ $key ], $value );
				continue;
			}

			$base[ $key ] = $value;
		}

		return $base;
	}
}
