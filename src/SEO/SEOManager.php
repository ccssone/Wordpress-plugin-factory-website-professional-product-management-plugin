<?php
/**
 * SEO 策略管理。
 *
 * @package GMProductCore
 */

namespace GMProductCore\SEO;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\SEO\Adapters\RankMathAdapter;
use GMProductCore\Support\Logger;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 决定"由谁输出 SEO 标签"，并且保证**同一页面只有一个输出者**。
 *
 * 三种策略：
 * - `default`：没有 SEO 插件，自己输出；
 * - `rankmath` / 未来的 yoast / aioseo：交给插件，GM 只喂数据；
 * - `defer`：检测到**未适配**的 SEO 插件（如 Yoast），GM 完全不输出。
 *
 * 为什么 `defer` 而不是"没适配就自己上"：两个插件同时输出 title / canonical 是
 * 比"什么都没输出"严重得多的问题 —— 后者只是缺，前者是错。
 */
final class SEOManager implements ModuleInterface {

	/**
	 * noindex 对象 ID 索引（sitemap 用）。
	 */
	public const NOINDEX_OPTION = 'gm_core_noindex_ids';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		$strategy = self::strategy();

		match ( $strategy ) {
			'default'  => $this->register_default(),
			'rankmath' => $this->register_rankmath(),
			default    => $this->log_defer( $strategy ),
		};

		/*
		 * 自定义路由（/product-types/、/product-type/{key}/）任何策略下都要自己输出：
		 * 第三方 SEO 插件不认识这两条 URL，不会给它们任何标签。
		 */
		CustomRouteSEO::register();

		// 下面两项与"谁输出标签"无关，任何策略下都要维护。
		add_action( 'save_post', array( $this, 'track_noindex_post' ), 20, 3 );
		add_action( 'edited_term', array( $this, 'track_noindex_term' ), 20, 3 );

		add_filter( 'wp_sitemaps_posts_query_args', array( $this, 'filter_sitemap_query' ), 20, 2 );

		/**
		 * SEO 策略已确定。
		 *
		 * @param string $strategy 策略名。
		 */
		do_action( 'gm_core_seo_strategy', $strategy );
	}

	/**
	 * 当前策略。
	 */
	public static function strategy(): string {
		$configured = (string) Settings::get( 'seo.adapter', 'auto' );

		if ( 'auto' !== $configured ) {
			return in_array( $configured, array( 'default', 'rankmath', 'yoast', 'aioseo', 'defer' ), true )
				? $configured
				: 'auto';
		}

		$detected = self::detect();

		if ( in_array( 'rankmath', $detected, true ) ) {
			return 'rankmath';
		}

		// Yoast / AIOSEO 已有检测，但 V1.0 没写适配器 —— 一律让位，绝不自作主张输出。
		if ( $detected ) {
			return 'defer';
		}

		return 'default';
	}

	/**
	 * 检测已启用的第三方 SEO 插件。
	 *
	 * @return string[]
	 */
	public static function detect(): array {
		$found = array();

		if ( RankMathAdapter::is_active() ) {
			$found[] = 'rankmath';
		}

		if ( defined( 'WPSEO_VERSION' ) ) {
			$found[] = 'yoast';
		}

		if ( defined( 'AIOSEO_VERSION' ) ) {
			$found[] = 'aioseo';
		}

		if ( defined( 'SEOPRESS_VERSION' ) ) {
			$found[] = 'seopress';
		}

		/**
		 * 过滤检测结果，便于后续新增适配器。
		 *
		 * @param string[] $found 已检测到的 SEO 插件。
		 */
		return (array) apply_filters( 'gm_core_detected_seo_plugins', $found );
	}

	/**
	 * 默认输出。
	 */
	private function register_default(): void {
		if ( DefaultSEO::enabled() ) {
			DefaultSEO::register();
		}
	}

	/**
	 * Rank Math 适配。
	 */
	private function register_rankmath(): void {
		RankMathAdapter::register();
	}

	/**
	 * 让位给未适配的插件。
	 *
	 * @param string $strategy 策略名。
	 */
	private function log_defer( string $strategy ): void {
		if ( 'defer' !== $strategy ) {
			return;
		}

		Logger::warning(
			'检测到未适配的 SEO 插件，GM 不输出任何 SEO 标签以避免重复',
			array( 'detected' => self::detect() )
		);
	}

	/**
	 * 维护 noindex 索引（文章）。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 * @param bool     $update  是否更新。
	 */
	public function track_noindex_post( int $post_id, \WP_Post $post, bool $update ): void {
		unset( $update );

		if ( ! in_array( $post->post_type, array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ), true ) ) {
			return;
		}

		$robots = SEOContext::robots( (array) get_post_meta( $post_id, '_gm_seo_robots', true ) );

		self::set_noindex( $post_id, ! $robots['index'] );
	}

	/**
	 * 维护 noindex 索引（分类）。
	 *
	 * @param int    $term_id  分类 ID。
	 * @param int    $tt_id    term_taxonomy_id。
	 * @param string $taxonomy taxonomy。
	 */
	public function track_noindex_term( int $term_id, int $tt_id, string $taxonomy ): void {
		unset( $tt_id );

		if ( 'gm_product_group' !== $taxonomy ) {
			return;
		}

		$robots = SEOContext::robots( (array) get_term_meta( $term_id, '_gm_seo_robots', true ) );

		self::set_noindex( $term_id, ! $robots['index'] );
	}

	/**
	 * 写入 / 移除 noindex 标记。
	 *
	 * @param int  $object_id 对象 ID。
	 * @param bool $noindex   是否 noindex。
	 */
	public static function set_noindex( int $object_id, bool $noindex ): void {
		$ids = self::noindex_ids();
		$has = in_array( $object_id, $ids, true );

		if ( $noindex && ! $has ) {
			$ids[] = $object_id;
		} elseif ( ! $noindex && $has ) {
			$ids = array_values( array_diff( $ids, array( $object_id ) ) );
		} else {
			return;
		}

		update_option( self::NOINDEX_OPTION, array_values( array_unique( $ids ) ), false );
	}

	/**
	 * 读取 noindex 索引。
	 *
	 * @return int[]
	 */
	public static function noindex_ids(): array {
		$ids = get_option( self::NOINDEX_OPTION, array() );

		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/**
	 * 从核心 sitemap 中排除 noindex 内容。
	 *
	 * @param array<string,mixed> $args 查询参数。
	 * @param string              $post_type post type。
	 * @return array<string,mixed>
	 */
	public function filter_sitemap_query( $args, $post_type = '' ) {
		unset( $post_type );

		$noindex = self::noindex_ids();

		if ( ! $noindex || ! is_array( $args ) ) {
			return $args;
		}

		$existing = isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array();

		$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $noindex ) ) );

		return $args;
	}

	/**
	 * 面向后台展示的状态。
	 *
	 * @return array{strategy:string,detected:string[],default_output:bool}
	 */
	public static function status(): array {
		return array(
			'strategy'       => self::strategy(),
			'detected'       => self::detect(),
			'default_output' => DefaultSEO::enabled(),
		);
	}
}
