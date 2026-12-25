<?php
/**
 * Rank Math 适配器。
 *
 * @package GMProductCore
 */

namespace GMProductCore\SEO\Adapters;

use GMProductCore\SEO\SEOContext;

defined( 'ABSPATH' ) || exit;

/**
 * 把 插件的 SEO 字段喂给 Rank Math，而**不是自己再输出一遍**。
 *
 * 这是本站最关键的一条：Rank Math 已启用，若 GM 也打印 title/description/canonical，
 * 页面就会出现两套标签，Google 会按出现顺序取，结果完全不可控。
 *
 * 前提：Rank Math 设置里需要把 插件的 post type 打开
 * （SEO → Titles & Meta → Post Types → Products / Certificates / …）。
 * 未打开时 Rank Math 不会为这些页面调用过滤器，此时应改用 default 策略。
 */
final class RankMathAdapter {

	/**
	 * 是否已安装并启用。
	 */
	public static function is_active(): bool {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	/**
	 * 注册 filter。
	 */
	public static function register(): void {
		add_filter( 'rank_math/frontend/title', array( self::class, 'filter_title' ) );
		add_filter( 'rank_math/frontend/description', array( self::class, 'filter_description' ) );
		add_filter( 'rank_math/frontend/canonical', array( self::class, 'filter_canonical' ) );
		add_filter( 'rank_math/frontend/robots', array( self::class, 'filter_robots' ) );
		add_filter( 'rank_math/opengraph/type', array( self::class, 'filter_og_type' ) );
	}

	/**
	 * 标题。
	 *
	 * @param string $title 原值。
	 * @return string
	 */
	public static function filter_title( $title ) {
		$context = SEOContext::resolve();

		// 只有后台 SEO 面板**显式填过标题**才覆盖；否则让 Rank Math 的模板生效。
		if ( null === $context || empty( $context['explicit_title'] ) || '' === (string) $context['title'] ) {
			return $title;
		}

		return (string) $context['title'];
	}

	/**
	 * 描述。
	 *
	 * @param string $description 原值。
	 * @return string
	 */
	public static function filter_description( $description ) {
		$context = SEOContext::resolve();

		// 同上：没显式填过描述就交给 Rank Math（模板 / 自动生成）。
		if ( null === $context || empty( $context['explicit_description'] ) || '' === (string) $context['description'] ) {
			return $description;
		}

		return (string) $context['description'];
	}

	/**
	 * canonical。
	 *
	 * @param string $canonical 原值。
	 * @return string
	 */
	public static function filter_canonical( $canonical ) {
		$context = SEOContext::resolve();

		if ( null === $context ) {
			return $canonical;
		}

		$value = trim( (string) $context['canonical'] );

		/*
		 * 只有拿到**合法的绝对 URL** 才覆盖。
		 * 后台若误把型号/关键词填进 canonical（例如 "er14250"），
		 * 直接覆盖会让 Rank Math 输出 `http://er14250` 这种废 URL —— 比没有 canonical 更糟。
		 */
		if ( '' === $value || ! preg_match( '#^https?://#i', $value ) ) {
			return $canonical;
		}

		return $value;
	}

	/**
	 * robots。
	 *
	 * @param array<string,mixed> $robots 原值。
	 * @return array<string,mixed>
	 */
	public static function filter_robots( $robots ) {
		$context = SEOContext::resolve();

		if ( null === $context ) {
			return $robots;
		}

		$robots = is_array( $robots ) ? $robots : array();

		// 只有显式设置过 robots 才改；否则沿用 Rank Math 的全局规则。
		if ( empty( $context['explicit_robots'] ) ) {
			return $robots;
		}

		/*
		 * Rank Math 期望的是**字符串值**（'index' / 'noindex'、'follow' / 'nofollow'），
		 * 直接塞布尔值会让它输出 `<meta name="robots" content="1, 1, ...">` 这种畸形结果。
		 */
		$robots['index']  = ! empty( $context['robots']['index'] ) ? 'index' : 'noindex';
		$robots['follow'] = ! empty( $context['robots']['follow'] ) ? 'follow' : 'nofollow';

		return $robots;
	}

	/**
	 * OG 类型：产品用 product，内容用 article，归档用 website。
	 *
	 * @param string $type 原值。
	 * @return string
	 */
	public static function filter_og_type( $type ) {
		if ( is_singular( 'gm_product' ) ) {
			return 'product';
		}

		if ( is_singular( array( 'gm_certificate', 'gm_application', 'gm_service' ) ) ) {
			return 'article';
		}

		if ( is_post_type_archive( array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ) )
			|| is_tax( 'gm_product_group' )
			|| '' !== (string) get_query_var( 'gm_product_type' )
			|| '' !== (string) get_query_var( 'gm_product_types' ) ) {
			return 'website';
		}

		return $type;
	}
}
