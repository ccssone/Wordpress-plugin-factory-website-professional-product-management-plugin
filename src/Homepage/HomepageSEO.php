<?php
/**
 * Homepage SEO 输出。
 *
 * Meta / canonical / robots 由 SEOContext 统一解析：
 * - 没有 SEO 插件时由 DefaultSEO 输出；
 * - Rank Math 启用时由适配器读取同一份数据。
 *
 * 本类只补首页独有的 Open Graph 图片等标签，并保证 Preview 一定 noindex。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\SEO\DefaultSEO;
use GMProductCore\SEO\SEOManager;

defined( 'ABSPATH' ) || exit;

/**
 * 首页 SEO。
 */
final class HomepageSEO implements ModuleInterface {

	/**
	 * 注册。
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'meta' ), 6 );
		add_filter( 'wp_robots', array( $this, 'robots' ), 20 );
		add_filter( 'rank_math/opengraph/facebook/image', array( $this, 'rank_math_og_image' ) );
		add_filter( 'rank_math/opengraph/twitter/image', array( $this, 'rank_math_og_image' ) );
	}

	/**
	 * 把首页 OG 图喂给 Rank Math（避免 Rank Math 页面没有 og:image）。
	 *
	 * @param string $url Rank Math 当前图片 URL。
	 */
	public function rank_math_og_image( $url ): string {
		if ( ! HomepageRenderer::is_homepage() ) {
			return (string) $url;
		}

		$seo = HomepageData::seo_data();

		return '' !== (string) $seo['og_image_url'] ? (string) $seo['og_image_url'] : (string) $url;
	}

	/**
	 * Open Graph / Twitter 标签。
	 */
	public function meta(): void {
		if ( ! HomepageRenderer::is_homepage() ) {
			return;
		}

		// 第三方 SEO 插件接管时不再输出，避免重复 Meta。
		if ( 'default' !== SEOManager::strategy() || ! DefaultSEO::enabled() ) {
			return;
		}

		$seo = HomepageData::seo_data();

		printf( '<meta property="og:type" content="website" />' . "\n" );
		printf( '<meta property="og:site_name" content="%s" />' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( (string) $seo['title'] ) );
		printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( (string) $seo['description'] ) );
		printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( home_url( '/' ) ) );

		if ( ! empty( $seo['og_image_url'] ) ) {
			printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( (string) $seo['og_image_url'] ) );
		}

		printf( '<meta name="twitter:card" content="summary_large_image" />' . "\n" );
	}

	/**
	 * robots。
	 *
	 * @param array<string,mixed> $robots robots。
	 * @return array<string,mixed>
	 */
	public function robots( $robots ): array {
		$robots = is_array( $robots ) ? $robots : array();

		if ( ! HomepageRenderer::is_homepage() ) {
			return $robots;
		}

		if ( HomepagePreview::is_preview() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;

			unset( $robots['index'], $robots['follow'] );

			return $robots;
		}

		if ( 'default' !== SEOManager::strategy() ) {
			return $robots;
		}

		$seo = HomepageData::seo_data();

		if ( empty( $seo['robots_index'] ) ) {
			$robots['noindex'] = true;

			unset( $robots['index'] );
		}

		return $robots;
	}
}
