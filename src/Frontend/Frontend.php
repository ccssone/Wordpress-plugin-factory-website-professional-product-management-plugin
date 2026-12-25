<?php
/**
 * 前端入口。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Frontend;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 接管 插件内容的前端模板与样式。
 *
 * 关键约束（CONTRACT §0.1）：
 * - **不改主题**：全部通过 `template_include` 接管，主题文件一个字节都不动；
 * - **不依赖 Elementor**：即使它被停用，页面照样能看；
 * - 只影响 插件自己的页面，WordPress 文章、页面、WooCommerce 一律不碰。
 */
final class Frontend implements ModuleInterface {

	/**
	 * 本插件接管的内容类型。
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' );
	}

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_filter( 'template_include', array( $this, 'template_include' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'template_redirect', array( $this, 'redirect_faq_single' ), 1 );
		add_action( 'pre_get_posts', array( $this, 'order_archives' ) );
		add_filter( 'the_posts', array( $this, 'sort_archives_by_order' ), 10, 2 );
	}

	/**
	 * GM 归档页取全量 + 统一排序。
	 *
	 * 为什么取全量（posts_per_page = -1）：
	 * - 楼层是按「分组 / 类型」切的，先拿到全部产品才能在 PHP 里正确切楼层；
	 *   站点「博客页最多显示」默认 10 条，会把后面分组/类型的产品整段吞掉
	 *   （线上曾出现「9 个产品只显示 1 个」）。
	 * - 分页由模板按「每页 10 个楼层」重新切，不依赖 WP 的 posts_per_page。
	 *
	 * @param \WP_Query $query 查询。
	 */
	public function order_archives( $query ): void {
		if ( is_admin() || ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}

		$is_gm_archive = $query->is_post_type_archive( self::post_types() ) || $query->is_tax( 'gm_product_group' );

		if ( ! $is_gm_archive ) {
			return;
		}

		$query->set( 'posts_per_page', -1 );
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	}

	/**
	 * 内容归档（证书 / 应用 / 服务 / FAQ）按插件的排序字段再排一次。
	 *
	 * 为什么不在 SQL 里按 meta 排：`meta_key` + `orderby=meta_value_num` 是 INNER JOIN，
	 * 会把**没有该 meta 的旧文章整篇排除**。这里取全量后在 PHP 里排，缺失值排最后。
	 *
	 * @param \WP_Post[] $posts 文章列表。
	 * @param \WP_Query  $query 查询。
	 * @return \WP_Post[]
	 */
	public function sort_archives_by_order( $posts, $query ) {
		if ( is_admin() || ! $query instanceof \WP_Query || ! $query->is_main_query() || ! is_array( $posts ) || ! $posts ) {
			return $posts;
		}

		$post_type = '';

		foreach ( array( 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ) as $type ) {
			if ( $query->is_post_type_archive( $type ) ) {
				$post_type = $type;
				break;
			}
		}

		if ( '' === $post_type ) {
			return $posts;
		}

		$sort_key = '_gm_' . substr( $post_type, 3 ) . '_sort_order';

		usort(
			$posts,
			static function ( $a, $b ) use ( $sort_key ) {
				$va = (int) get_post_meta( (int) $a->ID, $sort_key, true );
				$vb = (int) get_post_meta( (int) $b->ID, $sort_key, true );

				// 没设置（0 / 空）的排在有明确排序值的后面。
				$sa = $va > 0 ? $va : PHP_INT_MAX;
				$sb = $vb > 0 ? $vb : PHP_INT_MAX;

				if ( $sa !== $sb ) {
					return $sa <=> $sb;
				}

				$ma = (int) $a->menu_order;
				$mb = (int) $b->menu_order;

				if ( $ma !== $mb ) {
					return $ma <=> $mb;
				}

				return strcmp( (string) $b->post_date, (string) $a->post_date );
			}
		);

		return $posts;
	}

	/**
	 * FAQ 没有详情页：301 到 FAQ 归档，避免单页被索引成重复内容。
	 */
	public function redirect_faq_single(): void {
		if ( ! is_singular( 'gm_faq' ) ) {
			return;
		}

		wp_safe_redirect( \GMProductCore\Services\URLService::archive_link( 'gm_faq' ), 301 );
		exit;
	}

	/**
	 * 选择模板。
	 *
	 * @param string $template 主题给出的模板路径。
	 * @return string
	 */
	public function template_include( $template ) {
		$relative = $this->resolve_relative_template();

		if ( '' === $relative ) {
			return $template;
		}

		$located = TemplateLoader::locate( $relative );

		// 插件模板缺失时退回主题模板，避免白屏。
		return '' !== $located ? $located : $template;
	}

	/**
	 * 判断当前请求对应哪个 GM 模板。
	 */
	private function resolve_relative_template(): string {
		// Product Type 是注册表驱动的自定义路由，先于 CPT 判断。
		$type_key = (string) get_query_var( 'gm_product_type' );

		if ( '' !== $type_key ) {
			return 'product-type.php';
		}

		if ( '' !== (string) get_query_var( 'gm_product_types' ) ) {
			return 'product-types.php';
		}

		if ( is_singular( self::post_types() ) ) {
			$post = get_queried_object();

			if ( $post instanceof \WP_Post && in_array( $post->post_type, self::post_types(), true ) ) {
				return 'single-' . $post->post_type . '.php';
			}

			return '';
		}

		if ( is_tax( 'gm_product_group' ) ) {
			return 'taxonomy-gm_product_group.php';
		}

		if ( is_post_type_archive( self::post_types() ) ) {
			$queried = get_query_var( 'post_type' );

			if ( is_array( $queried ) ) {
				$queried = (string) reset( $queried );
			}

			if ( in_array( (string) $queried, self::post_types(), true ) ) {
				return 'archive-' . $queried . '.php';
			}
		}

		return '';
	}

	/**
	 * 加载前端样式（只在 GM 页面）。
	 */
	public function enqueue(): void {
		if ( ! $this->is_gm_page() ) {
			return;
		}

		wp_enqueue_style(
			'gm-core-frontend',
			GM_CORE_URL . 'assets/css/frontend.css',
			array(),
			GM_CORE_VERSION
		);

		// 所有 GM 页面都需要：吸顶/浮动导航高亮、楼层展开。
		wp_enqueue_script(
			'gm-core-frontend',
			GM_CORE_URL . 'assets/js/frontend.js',
			array(),
			GM_CORE_VERSION,
			true
		);
	}

	/**
	 * 当前是否 GM 前端页面。
	 */
	private function is_gm_page(): bool {
		return is_singular( self::post_types() )
			|| is_post_type_archive( self::post_types() )
			|| is_tax( 'gm_product_group' )
			|| '' !== (string) get_query_var( 'gm_product_type' )
			|| '' !== (string) get_query_var( 'gm_product_types' );
	}
}
