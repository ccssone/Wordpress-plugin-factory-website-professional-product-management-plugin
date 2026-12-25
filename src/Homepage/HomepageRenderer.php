<?php
/**
 * Homepage 模板渲染与资源加载。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Frontend\TemplateLoader;

defined( 'ABSPATH' ) || exit;

/**
 * 首页模板入口。
 */
final class HomepageRenderer {

	/**
	 * 请求内数据缓存。
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $data = null;

	/**
	 * 当前请求是否渲染 GM 首页。
	 */
	public static function is_homepage(): bool {
		if ( is_admin() ) {
			return false;
		}

		if ( function_exists( 'is_feed' ) && is_feed() ) {
			return false;
		}

		if ( function_exists( 'is_robots' ) && is_robots() ) {
			return false;
		}

		if ( function_exists( 'is_404' ) && is_404() ) {
			return false;
		}

		$is_homepage = HomepagePreview::is_preview() || ( function_exists( 'is_front_page' ) && is_front_page() );

		/**
		 * 是否由 GM Homepage 接管当前请求。
		 *
		 * @param bool $is_homepage 是否接管。
		 */
		return (bool) apply_filters( 'gm_homepage_should_render', $is_homepage );
	}

	/**
	 * template_include：首页使用独立 PHP 模板。
	 *
	 * @param string $template 主题模板。
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( ! self::is_homepage() ) {
			return $template;
		}

		$located = TemplateLoader::locate( 'homepage/homepage.php' );

		return '' !== $located ? $located : $template;
	}

	/**
	 * 加载首页 CSS/JS（只在首页与预览页）。
	 */
	public static function enqueue(): void {
		if ( ! self::is_homepage() ) {
			return;
		}

		wp_enqueue_style(
			'gm-home-frontend',
			GM_CORE_URL . 'assets/homepage/css/homepage.css',
			array(),
			GM_CORE_VERSION
		);

		wp_enqueue_script(
			'gm-home-frontend',
			GM_CORE_URL . 'assets/homepage/js/homepage.js',
			array(),
			GM_CORE_VERSION,
			true
		);

		wp_localize_script(
			'gm-home-frontend',
			'gmHomepage',
			array(
				'autoPlay' => 6000,
				'i18n'     => array(
					'previous' => __( 'Previous banner', 'gm-product-core' ),
					'next'     => __( 'Next banner', 'gm-product-core' ),
					'banner'   => __( 'Banner', 'gm-product-core' ),
				),
			)
		);
	}

	/**
	 * 首页数据（请求内复用）。
	 *
	 * @return array<string,mixed>
	 */
	public static function data(): array {
		if ( null === self::$data ) {
			self::$data = HomepageData::build();
		}

		return self::$data;
	}

	/**
	 * 输出八个主体模块。
	 */
	public static function render_sections(): void {
		$gm = self::data();

		foreach ( array( 'hero', 'advantages', 'products', 'applications', 'customization', 'factory', 'certifications', 'cta' ) as $section ) {
			TemplateLoader::part( 'homepage/sections/' . $section . '.php', $gm );
		}
	}

	/**
	 * body class。
	 *
	 * @param string[] $classes 现有 class。
	 * @return string[]
	 */
	public static function body_class( $classes ): array {
		$classes = is_array( $classes ) ? $classes : array();

		if ( self::is_homepage() ) {
			$classes[] = 'gm-home-page';
		}

		if ( HomepagePreview::is_preview() ) {
			$classes[] = 'gm-home-preview';
		}

		return $classes;
	}

	/**
	 * 是否块主题（Twenty Twenty-Four / Twenty Twenty-Five 等）。
	 */
	public static function is_block_theme(): bool {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/**
	 * 主内容 ID：块主题的 skip link 需要 `wp--skip-link--target`；
	 * 经典主题（Hello Elementor）的 skip link 指向 `#content`。
	 */
	public static function main_id(): string {
		return self::is_block_theme() ? 'wp--skip-link--target' : 'content';
	}

	/**
	 * 首屏图片预加载。
	 */
	public static function preload_hero(): void {
		if ( ! self::is_homepage() ) {
			return;
		}

		$data    = self::data();
		$banners = (array) ( $data['hero']['banners'] ?? array() );

		if ( ! $banners ) {
			return;
		}

		$first  = $banners[0];
		$desktop = (string) ( $first['image_url'] ?? '' );
		$mobile  = (string) ( $first['mobile_url'] ?? '' );

		if ( '' === $desktop ) {
			return;
		}

		printf(
			'<link rel="preload" as="image" href="%s" fetchpriority="high" />' . "\n",
			esc_url( $desktop )
		);

		if ( '' !== $mobile && $mobile !== $desktop ) {
			printf(
				'<link rel="preload" as="image" href="%s" media="(max-width: 760px)" fetchpriority="high" />' . "\n",
				esc_url( $mobile )
			);
		}
	}

	/**
	 * 预览页顶部提示。
	 */
	public static function preview_badge(): void {
		if ( ! HomepagePreview::is_preview() ) {
			return;
		}

		printf(
			'<div class="gm-home-preview-badge"><strong>%1$s</strong><span>%2$s</span><a href="%3$s">%4$s</a></div>',
			esc_html__( 'Preview', 'gm-product-core' ),
			esc_html__( 'Saved version · noindex', 'gm-product-core' ),
			esc_url( admin_url( 'admin.php?page=' . HomepageAdmin::SLUG ) ),
			esc_html__( 'Back to settings', 'gm-product-core' )
		);
	}
}
