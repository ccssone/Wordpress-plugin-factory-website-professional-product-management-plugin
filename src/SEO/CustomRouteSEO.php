<?php
/**
 * 自定义路由的 SEO 输出（Product Type 列表 / 详情）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Rank Math / Yoast 都不认识 `/product-types/`、`/product-type/{key}/` 这两条路由，
 * 因此这些页面它们**不会输出任何标签**。此时插件必须自己补 title / description / canonical，
 * 否则页面就没有标题与规范链接。
 *
 * 与"抢 Rank Math 的页面"不同：这里只处理它根本不参与的 URL，不存在重复输出的风险。
 */
final class CustomRouteSEO {

	/**
	 * 注册。
	 */
	public static function register(): void {
		add_filter( 'document_title_parts', array( self::class, 'filter_title_parts' ), 20 );
		add_action( 'wp_head', array( self::class, 'render_head' ), 5 );
	}

	/**
	 * 当前请求是否是插件自己的自定义路由。
	 */
	private static function is_custom_route(): bool {
		return '' !== (string) get_query_var( 'gm_product_type' )
			|| '' !== (string) get_query_var( 'gm_product_types' );
	}

	/**
	 * 标题。
	 *
	 * @param array<string,string> $parts 标题分段。
	 * @return array<string,string>
	 */
	public static function filter_title_parts( $parts ) {
		if ( ! self::is_custom_route() ) {
			return $parts;
		}

		$context = SEOContext::resolve();

		if ( null === $context || '' === (string) $context['title'] ) {
			return $parts;
		}

		$parts['title'] = (string) $context['title'];
		unset( $parts['tagline'], $parts['site'] );

		return $parts;
	}

	/**
	 * description 与 canonical。
	 */
	public static function render_head(): void {
		if ( ! self::is_custom_route() ) {
			return;
		}

		$context = SEOContext::resolve();

		if ( null === $context ) {
			return;
		}

		$description = (string) $context['description'];

		if ( '' !== $description ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
		}

		$canonical = (string) $context['canonical'];

		if ( '' !== $canonical ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
		}
	}
}
