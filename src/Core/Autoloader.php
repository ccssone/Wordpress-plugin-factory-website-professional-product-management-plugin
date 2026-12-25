<?php
/**
 * PSR-4 自动加载器（不依赖 Composer）。
 *
 * GMProductCore\Admin\Menu  ->  src/Admin/Menu.php
 *
 * @package GMProductCore
 */

namespace GMProductCore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * 轻量 PSR-4 加载器。
 *
 * 项目不引入 Composer 依赖，但保持 PSR-4 目录约定，
 * 未来若需要引入第三方库，可直接替换为 Composer autoload。
 */
final class Autoloader {

	/**
	 * 命名空间前缀。
	 */
	private const PREFIX = 'GMProductCore\\';

	/**
	 * 类文件根目录（带尾部斜杠）。
	 */
	private static string $base_dir = '';

	/**
	 * 注册加载器。必须在任何 GMProductCore 类被使用前调用。
	 */
	public static function register(): void {
		self::$base_dir = GM_CORE_PATH . 'src/';

		spl_autoload_register( array( self::class, 'load' ) );
	}

	/**
	 * 按类名加载文件。
	 *
	 * @param string $class_name 完整类名。
	 */
	public static function load( string $class_name ): void {
		if ( ! str_starts_with( $class_name, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( self::PREFIX ) );
		$file     = self::$base_dir . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
