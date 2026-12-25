<?php
/**
 * Homepage 链接解析。
 *
 * 配置里允许站内相对路径、绝对 URL、mailto / tel 与锚点。
 * 这里把“后台允许存储的四种形式”解析成可直接输出的链接。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 链接工具。
 */
final class HomepageUrl {

	/**
	 * 解析配置链接。
	 *
	 * @param string $url      配置值。
	 * @param string $fallback 留空时的兜底路径（相对站点根）。
	 */
	public static function resolve( string $url, string $fallback = '/' ): string {
		$url = trim( $url );

		if ( '' === $url ) {
			return '' !== $fallback ? home_url( $fallback ) : '';
		}

		if ( preg_match( '#^(https?://|mailto:|tel:)#i', $url ) ) {
			return $url;
		}

		if ( str_starts_with( $url, '//' ) ) {
			return ( function_exists( 'is_ssl' ) && is_ssl() ? 'https:' : 'http:' ) . $url;
		}

		if ( str_starts_with( $url, '#' ) ) {
			return $url;
		}

		return home_url( '/' . ltrim( $url, '/' ) );
	}

	/**
	 * 解析 canonical：只接受绝对 URL，否则回退首页。
	 *
	 * @param string $url      配置值。
	 * @param string $fallback 兜底绝对 URL。
	 */
	public static function canonical( string $url, string $fallback ): string {
		$url = trim( $url );

		if ( '' !== $url && preg_match( '#^https?://#i', $url ) ) {
			return $url;
		}

		return $fallback;
	}
}
