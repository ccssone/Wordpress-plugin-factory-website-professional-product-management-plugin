<?php
/**
 * 前端模板解析。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * 模板查找：子主题 → 父主题 → 插件默认模板。
 *
 * 主题覆盖目录固定为 `{theme}/gm-product-core/`，与插件 `templates/` 结构一致。
 * 插件更新永远不覆盖主题里的副本（因为根本不在同一目录）。
 */
final class TemplateLoader {

	/**
	 * 主题内的覆盖目录。
	 */
	public const THEME_DIR = 'gm-product-core';

	/**
	 * 解析模板相对路径到绝对路径；找不到返回空串。
	 *
	 * @param string $relative 相对路径，如 `single-gm_product.php`。
	 */
	public static function locate( string $relative ): string {
		$relative = ltrim( str_replace( '\\', '/', $relative ), '/' );

		if ( '' === $relative ) {
			return '';
		}

		// 1) 子主题 / 父主题覆盖。
		$theme_path = locate_template( array( self::THEME_DIR . '/' . $relative ) );

		if ( $theme_path ) {
			return $theme_path;
		}

		// 2) 插件默认模板。
		$plugin_path = GM_CORE_PATH . 'templates/' . $relative;

		return is_readable( $plugin_path ) ? $plugin_path : '';
	}

	/**
	 * 渲染一个模板部件，并把 `$gm` 上下文注入其作用域。
	 *
	 * 用独立方法而不是 get_template_part()：后者面向主题，
	 * 在插件模板目录里反而更难控制查找顺序。
	 *
	 * @param string              $relative 相对路径。
	 * @param array<string,mixed> $gm       模板上下文。
	 */
	public static function part( string $relative, array $gm ): void {
		$path = self::locate( $relative );

		if ( '' === $path ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- 模板只需 $gm 一个变量。
		include $path;
	}

	/**
	 * 是否由主题提供了自定义模板。
	 *
	 * @param string $relative 相对路径。
	 */
	public static function is_theme_override( string $relative ): bool {
		return (bool) locate_template( array( self::THEME_DIR . '/' . ltrim( $relative, '/' ) ) );
	}
}
