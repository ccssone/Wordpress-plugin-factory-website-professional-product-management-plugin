<?php
/**
 * 结构化数据（JSON-LD）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\SEO;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepageMedia;
use GMProductCore\Services\URLService;
use GMProductCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 输出 Product / BreadcrumbList 结构化数据。
 *
 * 规则（与 SEO 输出同一条原则）：**绝不重复**。
 * - Rank Math 在用时，只往它的 `rank_math/json_ld` 里注入，自己不打印；
 * - 没有 SEO 插件时，才由这里直接输出。
 *
 * 不编造数据：没有真实报价就不输出 Offer，没有评价就不输出 aggregateRating。
 */
final class Schema implements ModuleInterface {

	/**
	 * Rank Math 是否调用了 JSON-LD 过滤器（说明它正在生成本页 Schema）。
	 */
	private static bool $rank_math_filtered = false;

	/**
	 * 注册。
	 */
	public function register(): void {
		add_filter( 'rank_math/json_ld', array( $this, 'inject_into_rank_math' ), 99, 2 );
		add_action( 'wp_head', array( $this, 'output' ), 30 );
	}

	/**
	 * 是否有 SEO 插件接管。
	 */
	private function delegated(): bool {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	/**
	 * Rank Math 是否已为本页配置了 Schema。
	 *
	 * Rank Math 的 Titles & Meta 里，每个 post type 可以指定 schema 类型；
	 * 选了类型就由它输出，我们不再重复注入。没选（None）时才补 Product。
	 */
	private function rank_math_schema_configured(): bool {
		if ( ! $this->delegated() ) {
			return false;
		}

		$options = (array) get_option( 'rank-math-options-titles', array() );

		if ( is_singular( 'gm_product' ) ) {
			$key = 'pt_gm_product_schema_type';

			return ! empty( $options[ $key ] ) && 'none' !== strtolower( (string) $options[ $key ] );
		}

		return false;
	}

	/**
	 * 注入 Rank Math。
	 *
	 * @param array<string,mixed> $data   已有数据。
	 * @param mixed               $jsonld Rank Math 的 JsonLD 对象。
	 * @return array<string,mixed>
	 */
	public function inject_into_rank_math( $data, $jsonld = null ) {
		unset( $jsonld );

		self::$rank_math_filtered = true;

		// Rank Math 已配置 schema 时由它输出，注入会造成两套 Product。
		if ( $this->rank_math_schema_configured() ) {
			return $data;
		}

		$data = is_array( $data ) ? $data : array();

		foreach ( $this->graph() as $entity ) {
			// 已经有同类型实体就不加，避免两套 Product。
			$exists = false;

			foreach ( $data as $item ) {
				if ( is_array( $item ) && ( $item['@type'] ?? '' ) === ( $entity['@type'] ?? '' ) ) {
					$exists = true;
					break;
				}
			}

			if ( ! $exists ) {
				$data[] = $entity;
			}
		}

		return $data;
	}

	/**
	 * 直接输出（仅在无 SEO 插件时）。
	 */
	public function output(): void {
		if ( $this->delegated() ) {
			/*
			 * 首页：优先让 Rank Math 输出（我们通过 rank_math/json_ld 补缺失实体）。
			 * 但如果 Rank Math 根本没有调用 JSON-LD 过滤器（例如 Schema 模块关闭 /
			 * 首页 schema 被禁用），页面会完全没有结构化数据 —— 此时由我们兜底输出。
			 */
			if ( function_exists( 'is_front_page' ) && is_front_page() ) {
				if ( self::$rank_math_filtered ) {
					return;
				}
			} elseif ( $this->rank_math_schema_configured() ) {
				/*
				 * Rank Math 在用时一般不打印。
				 * 但如果它没有为本页配置 schema（Titles & Meta 里 Schema Type = None），
				 * `rank_math/json_ld` 不会产出 Product —— 这时由我们补，避免完全没有结构化数据。
				 */
				return;
			}
		}

		$graph = $this->graph();

		if ( ! $graph ) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		echo "\n<script type=\"application/ld+json\">";
		echo wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		echo "</script>\n";
	}

	/**
	 * 当前页面要输出的实体列表。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function graph(): array {
		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			return $this->homepage_graph();
		}

		$entities = array();
		$crumbs   = $this->breadcrumbs();

		if ( $crumbs ) {
			$entities[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $crumbs,
			);
		}

		if ( is_singular( 'gm_product' ) ) {
			$product = get_queried_object();

			if ( $product instanceof \WP_Post ) {
				$entities[] = $this->product_entity( $product );
			}
		}

		return array_values( array_filter( $entities ) );
	}

	/**
	 * 首页结构化数据：Organization + WebSite + WebPage。
	 *
	 * 不虚构 Offer、价格、库存、评分或认证。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function homepage_graph(): array {
		$seo      = HomepageData::seo_data();
		$home     = home_url( '/' );
		$language = (string) get_bloginfo( 'language' );
		$brand    = (string) Settings::get( 'frontend.brand_name', '' );

		if ( '' === $brand ) {
			$brand = (string) get_bloginfo( 'name' );
		}

		if ( '' === $brand ) {
			$brand = (string) get_bloginfo( 'name' );
		}

		$organization = array(
			'@type' => 'Organization',
			'@id'   => $home . '#organization',
			'name'  => $brand,
			'url'   => $home,
		);

		$logo_id = (int) get_theme_mod( 'custom_logo' );

		if ( $logo_id > 0 ) {
			$logo_url = HomepageMedia::url( $logo_id, 'full' );

			if ( '' !== $logo_url ) {
				$organization['logo'] = array(
					'@type' => 'ImageObject',
					'url'   => $logo_url,
				);
			}
		}

		$website = array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => $brand,
			'inLanguage' => $language,
			'publisher'  => array( '@id' => $home . '#organization' ),
		);

		$webpage = array(
			'@type'       => 'WebPage',
			'@id'         => $home . '#webpage',
			'url'         => $home,
			'name'        => (string) $seo['title'],
			'description' => (string) $seo['description'],
			'inLanguage'  => $language,
			'isPartOf'    => array( '@id' => $home . '#website' ),
			'about'       => array( '@id' => $home . '#organization' ),
		);

		if ( ! empty( $seo['og_image_url'] ) ) {
			$webpage['primaryImageOfPage'] = array(
				'@type' => 'ImageObject',
				'url'   => (string) $seo['og_image_url'],
			);
		}

		return array( $organization, $website, $webpage );
	}

	/**
	 * 产品实体。
	 *
	 * @param \WP_Post $product 产品。
	 * @return array<string,mixed>
	 */
	private function product_entity( \WP_Post $product ): array {
		$model = (string) get_post_meta( (int) $product->ID, '_gm_product_model', true );
		$type  = (string) get_post_meta( (int) $product->ID, '_gm_product_type', true );
		$label = (string) ( ProductTypeRegistry::get( $type )['label'] ?? '' );

		$entity = array(
			'@type'       => 'Product',
			'@id'         => URLService::link( $product ) . '#product',
			'name'        => (string) $product->post_title,
			'url'         => URLService::link( $product ),
			'description' => (string) ( $product->post_excerpt ?: wp_trim_words( wp_strip_all_tags( (string) $product->post_content ), 40 ) ),
		);

		if ( '' !== $model ) {
			$entity['sku']  = $model;
			$entity['model'] = $model;
		}

		if ( '' !== $label ) {
			$entity['category'] = $label;
		}

		$brand = (string) \GMProductCore\Support\Settings::get( 'frontend.brand_name', '' );

		if ( '' === $brand ) {
			$brand = (string) get_bloginfo( 'name' );
		}

		if ( '' !== $brand ) {
			$entity['brand'] = array(
				'@type' => 'Brand',
				'name'  => $brand,
			);
		}

		$images = array();
		$thumb  = (int) get_post_thumbnail_id( $product->ID );

		if ( $thumb > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
			$url = wp_get_attachment_image_url( $thumb, 'full' );

			if ( is_string( $url ) && '' !== $url ) {
				$images[] = $url;
			}
		}

		$gallery = (array) get_post_meta( (int) $product->ID, '_gm_product_gallery_ids', true );

		foreach ( array_slice( array_filter( array_map( 'absint', $gallery ) ), 0, 4 ) as $id ) {
			$url = wp_get_attachment_image_url( (int) $id, 'full' );

			if ( is_string( $url ) && '' !== $url && ! in_array( $url, $images, true ) ) {
				$images[] = $url;
			}
		}

		if ( $images ) {
			$entity['image'] = $images;
		}

		return $entity;
	}

	/**
	 * 面包屑。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function breadcrumbs(): array {
		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			return array();
		}

		$items = array();

		$push = static function ( string $name, string $url ) use ( &$items ): void {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => count( $items ) + 1,
				'name'     => $name,
				'item'     => $url,
			);
		};

		$push( __( 'Home', 'gm-product-core' ), home_url( '/' ) );

		if ( is_singular( 'gm_product' ) ) {
			$product = get_queried_object();
			$push( __( 'Products', 'gm-product-core' ), URLService::archive_link( 'gm_product' ) );

			$terms = get_the_terms( (int) $product->ID, 'gm_product_group' );

			if ( is_array( $terms ) && $terms ) {
				$push( (string) $terms[0]->name, (string) get_term_link( $terms[0] ) );
			}

			$push( (string) $product->post_title, URLService::link( $product ) );

			return $items;
		}

		if ( is_singular( array( 'gm_certificate', 'gm_application', 'gm_service' ) ) ) {
			$post = get_queried_object();

			if ( $post instanceof \WP_Post ) {
				$archives = array(
					'gm_certificate' => array( __( 'Certifications', 'gm-product-core' ) ),
					'gm_application' => array( __( 'Applications', 'gm-product-core' ) ),
					'gm_service'     => array( __( 'Customization', 'gm-product-core' ) ),
				);

				if ( isset( $archives[ $post->post_type ] ) ) {
					$push( (string) $archives[ $post->post_type ][0], URLService::archive_link( $post->post_type ) );
				}

				$push( (string) $post->post_title, URLService::link( $post ) );
			}
		}

		return $items;
	}
}
