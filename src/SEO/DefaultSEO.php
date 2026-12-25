<?php
/**
 * 默认 SEO 输出。
 *
 * @package GMProductCore
 */

namespace GMProductCore\SEO;

use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 没有第三方 SEO 插件接管时，由本类输出标签。
 *
 * 必须在**任何**第三方 SEO 插件存在时完全静默 —— 由 SEOManager 负责决定是否注册本类。
 */
final class DefaultSEO {

	/**
	 * 注册输出 hook。
	 */
	public static function register(): void {
		/*
		 * 接管 canonical 的唯一输出权：先摘掉核心的 rel_canonical，
		 * 再由 render_head() 统一打印一条。否则核心和我们各打一条，页面会有两个 canonical。
		 */
		remove_action( 'wp_head', 'rel_canonical' );

		add_filter( 'document_title_parts', array( self::class, 'filter_title_parts' ), 20 );
		add_action( 'wp_head', array( self::class, 'render_head' ), 5 );
		add_filter( 'get_canonical_url', array( self::class, 'filter_canonical' ), 20, 2 );
		add_filter( 'wp_robots', array( self::class, 'filter_robots' ), 20 );
	}

	/**
	 * 覆盖标题。
	 *
	 * @param array<string,string> $parts 标题分段。
	 * @return array<string,string>
	 */
	public static function filter_title_parts( $parts ) {
		$context = SEOContext::resolve();

		if ( null === $context || '' === (string) $context['title'] ) {
			return $parts;
		}

		$parts['title'] = (string) $context['title'];

		return $parts;
	}

	/**
	 * 输出 description 与 canonical。
	 */
	public static function render_head(): void {
		$context = SEOContext::resolve();

		if ( null === $context ) {
			return;
		}

		$description = (string) $context['description'];

		if ( '' !== $description ) {
			printf(
				'<meta name="description" content="%s" />' . "\n",
				esc_attr( $description )
			);
		}

		$canonical = (string) $context['canonical'];

		// 核心的 rel_canonical 已在 register() 里摘掉，这里统一输出一条。
		if ( '' !== $canonical ) {
			printf(
				'<link rel="canonical" href="%s" />' . "\n",
				esc_url( $canonical )
			);
		}
	}

	/**
	 * 覆盖 WordPress 的 canonical。
	 *
	 * @param string        $canonical 原值。
	 * @param \WP_Post|null $post      当前文章。
	 * @return string
	 */
	public static function filter_canonical( $canonical, $post = null ) {
		unset( $post );

		$context = SEOContext::resolve();

		if ( null === $context || '' === (string) $context['canonical'] ) {
			return $canonical;
		}

		return (string) $context['canonical'];
	}

	/**
	 * 覆盖 robots。
	 *
	 * @param array<string,mixed> $robots 现有 robots。
	 * @return array<string,mixed>
	 */
	public static function filter_robots( $robots ) {
		$context = SEOContext::resolve();

		if ( null === $context ) {
			return $robots;
		}

		if ( empty( $context['robots']['index'] ) ) {
			$robots['noindex'] = true;
			unset( $robots['index'] );
		}

		if ( empty( $context['robots']['follow'] ) ) {
			$robots['nofollow'] = true;
			unset( $robots['follow'] );
		}

		return $robots;
	}

	/**
	 * 当前是否启用默认输出。
	 */
	public static function enabled(): bool {
		return (bool) Settings::get( 'seo.enable_default_output', true );
	}
}
