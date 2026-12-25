<?php
/**
 * Homepage 展示数据缓存。
 *
 * 用“配置内容 + 缓存版本 + 语言”做 key。保存配置、业务对象变化时只提升版本号，
 * 旧 transient 自然过期；不做全站缓存清理。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 轻量 transient 缓存。
 */
final class HomepageCache {

	/**
	 * 缓存版本 Option。
	 */
	public const VERSION_OPTION = 'gm_homepage_cache_version';

	/**
	 * transient 前缀。
	 */
	private const PREFIX = 'gm_homepage_data_';

	/**
	 * 缓存寿命（秒）。
	 */
	private const TTL = 21600; // 6 小时。

	/**
	 * 当前缓存版本。
	 */
	public static function version(): int {
		$version = (int) get_option( self::VERSION_OPTION, 0 );

		if ( $version <= 0 ) {
			$version = time();
			update_option( self::VERSION_OPTION, $version, false );
		}

		return $version;
	}

	/**
	 * 失效：提升版本号，旧 transient 不再被读取。
	 */
	public static function flush(): void {
		update_option( self::VERSION_OPTION, time(), false );
	}

	/**
	 * 生成缓存 key。
	 *
	 * @param string $suffix 额外区分（例如 preview）。
	 */
	public static function key( string $suffix = '' ): string {
		$settings = HomepageSettings::all();
		$locale   = function_exists( 'get_locale' ) ? get_locale() : '';
		$payload  = wp_json_encode( $settings ) . '|' . self::version() . '|' . $locale . '|' . $suffix;

		return self::PREFIX . md5( (string) $payload );
	}

	/**
	 * 读取。
	 *
	 * @param string $key 缓存 key。
	 * @return array<string,mixed>|null
	 */
	public static function get( string $key ): ?array {
		$value = get_transient( $key );

		return is_array( $value ) ? $value : null;
	}

	/**
	 * 写入。
	 *
	 * @param string              $key  缓存 key。
	 * @param array<string,mixed> $data 数据。
	 * @param int                 $ttl  寿命；0 使用默认值。
	 */
	public static function set( string $key, array $data, int $ttl = 0 ): void {
		set_transient( $key, $data, $ttl > 0 ? $ttl : self::TTL );
	}

	/**
	 * 删除。
	 *
	 * @param string $key 缓存 key。
	 */
	public static function delete( string $key ): void {
		delete_transient( $key );
	}
}
