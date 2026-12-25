<?php
/**
 * SEO 数据解析。
 *
 * @package GMProductCore
 */

namespace GMProductCore\SEO;

use GMProductCore\Homepage\HomepageData;
use GMProductCore\Homepage\HomepagePreview;
use GMProductCore\Repositories\ProductGroupRepository;

defined( 'ABSPATH' ) || exit;

/**
 * 当前请求对应的 SEO 数据（标题 / 描述 / canonical / robots）。
 *
 * 只负责"读并回退"，不负责输出 —— 输出由 DefaultSEO 或第三方适配器决定，
 * 这样同一份数据可以喂给 Rank Math，也可以自己打印。
 */
final class SEOContext {

	/**
	 * 解析当前请求；非 GM 页面返回 null。
	 *
	 * @return array<string,mixed>|null
	 */
	public static function resolve(): ?array {
		/*
		 * 首页（含 GM Homepage 预览）由 Homepage 模块统一提供 SEO 数据。
		 * 放在最前：静态首页也可能是 page，不能落到 from_post。
		 */
		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			return self::from_homepage();
		}

		// Product Type 自定义路由：Rank Math 不认识这些 URL，必须由插件自己给 SEO 数据。
		$type_key = (string) get_query_var( 'gm_product_type' );

		if ( '' !== $type_key ) {
			return self::from_product_type( $type_key );
		}

		if ( '' !== (string) get_query_var( 'gm_product_types' ) ) {
			return self::from_product_types();
		}

		if ( is_singular( \GMProductCore\Frontend\Frontend::post_types() ) ) {
			$post = get_queried_object();

			if ( ! $post instanceof \WP_Post ) {
				return null;
			}

			return self::from_post( $post );
		}

		if ( is_tax( ProductGroupRepository::TAXONOMY ) ) {
			$term = get_queried_object();

			if ( ! $term instanceof \WP_Term ) {
				return null;
			}

			return self::from_term( $term );
		}

		if ( is_post_type_archive( \GMProductCore\Frontend\Frontend::post_types() ) ) {
			$queried = get_query_var( 'post_type' );

			if ( is_array( $queried ) ) {
				$queried = (string) reset( $queried );
			}

			return self::from_archive( (string) $queried );
		}

		return null;
	}

	/**
	 * 首页 SEO。
	 *
	 * 首页字段是唯一来源；Preview 强制 noindex，并把 canonical 指回正式首页，
	 * 避免预览 URL 被索引或分享。
	 *
	 * @return array<string,mixed>
	 */
	public static function from_homepage(): array {
		$seo     = HomepageData::seo_data();
		$preview = HomepagePreview::is_preview();

		return array(
			'kind'                 => 'homepage',
			'object_id'            => 0,
			'post_type'            => 'page',
			'title'                => (string) $seo['title'],
			'description'          => (string) $seo['description'],
			'canonical'            => $preview ? home_url( '/' ) : (string) $seo['canonical'],
			'robots'               => $preview
				? array(
					'index'  => false,
					'follow' => false,
				)
				: array(
					'index'  => ! empty( $seo['robots_index'] ),
					'follow' => true,
				),
			'explicit_title'       => true,
			'explicit_description' => true,
			'explicit_robots'      => $preview || empty( $seo['robots_index'] ),
		);
	}

	/**
	 * 单个 Product Type 详情页的 SEO。
	 *
	 * @param string $type_key 类型 Key。
	 * @return array<string,mixed>|null
	 */
	public static function from_product_type( string $type_key ): ?array {
		$type = \GMProductCore\Fields\ProductTypeRegistry::get( $type_key );

		if ( null === $type ) {
			return null;
		}

		$label = (string) $type['label'];
		$intro = trim( (string) ( $type['intro'] ?? '' ) );

		if ( '' === $intro ) {
			/* translators: %s: 产品类型名称 */
			$intro = sprintf( __( 'Browse our %s batteries with technical specifications, datasheets and certifications.', 'gm-product-core' ), $label );
		}

		$seo_title = trim( (string) ( $type['seo_title'] ?? '' ) );
		$seo_desc  = trim( (string) ( $type['seo_description'] ?? '' ) );
		$seo_can   = trim( (string) ( $type['seo_canonical'] ?? '' ) );
		$seo_index = ! isset( $type['seo_index'] ) || ! empty( $type['seo_index'] );

		return array(
			'kind'                 => 'product_type',
			'object_id'            => 0,
			'post_type'            => 'gm_product',
			'title'                => '' !== $seo_title ? $seo_title : $label,
			'description'          => '' !== $seo_desc ? $seo_desc : $intro,
			'canonical'            => preg_match( '#^https?://#i', $seo_can ) ? $seo_can : \GMProductCore\Services\URLService::product_type_link( $type_key ),
			'robots'               => self::robots( array( 'index' => $seo_index, 'follow' => true ) ),
			'explicit_title'       => true,
			'explicit_description' => true,
			'explicit_robots'      => false,
		);
	}

	/**
	 * Product Type 列表页的 SEO。
	 *
	 * @return array<string,mixed>
	 */
	public static function from_product_types(): array {
		return array(
			'kind'                 => 'product_types',
			'object_id'            => 0,
			'post_type'            => 'gm_product',
			'title'                => __( 'Battery Product Types', 'gm-product-core' ),
			'description'          => __( 'Every product type is a controlled specification template. Pick a type to see its products, datasheets and certifications.', 'gm-product-core' ),
			'canonical'            => \GMProductCore\Services\URLService::product_types_link(),
			'robots'               => self::robots( array( 'index' => true, 'follow' => true ) ),
			'explicit_title'       => true,
			'explicit_description' => true,
			'explicit_robots'      => false,
		);
	}

	/**
	 * 单个内容对象的 SEO。
	 *
	 * @param \WP_Post $post 对象。
	 * @return array<string,mixed>
	 */
	/**
	 * 生成一句够长的描述（摘要过短时使用）。
	 *
	 * @param \WP_Post $post 文章。
	 * @param string   $seed 现有摘要。
	 */
	private static function build_description( \WP_Post $post, string $seed ): string {
		$brand = (string) \GMProductCore\Support\Settings::get( 'frontend.brand_name', '' );

		if ( '' === $brand ) {
			$brand = (string) get_bloginfo( 'name' );
		}

		$seed  = trim( preg_replace( '/\s+/', ' ', $seed ) );
		$parts = array();

		if ( 'gm_product' === $post->post_type ) {
			$type  = (string) get_post_meta( (int) $post->ID, '_gm_product_type', true );
			$label = (string) ( \GMProductCore\Fields\ProductTypeRegistry::get( $type )['label'] ?? '' );
			$model = (string) get_post_meta( (int) $post->ID, '_gm_product_model', true );

			// 摘要里已经带型号时不再重复。
			if ( '' === $seed || false === stripos( $seed, $model ) ) {
				$head = trim( $brand . ' ' . $label . ' ' . $model );

				if ( '' !== $head ) {
					$parts[] = $head;
				}
			}

			if ( '' !== $seed ) {
				$parts[] = rtrim( $seed, '.。' );
			}

			$parts[] = __( 'View technical specifications, datasheet and certifications.', 'gm-product-core' );
		} else {
			if ( '' !== $seed ) {
				$parts[] = rtrim( $seed, '.。' );
			} else {
				$parts[] = (string) $post->post_title;
			}
		}

		$text = trim( preg_replace( '/\s+/', ' ', implode( ' ', array_filter( $parts ) ) ) );

		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 155 ) : substr( $text, 0, 155 );
	}

	public static function from_post( \WP_Post $post ): array {
		$post_id = (int) $post->ID;

		$title = trim( (string) get_post_meta( $post_id, '_gm_seo_title', true ) );
		$title = '' !== $title ? $title : (string) $post->post_title;

		$description = (string) get_post_meta( $post_id, '_gm_seo_description', true );
		$from_meta   = '' !== trim( $description );

		if ( '' === $description ) {
			$description = trim( wp_strip_all_tags( (string) $post->post_excerpt ) );
		}

		/*
		 * 只有「自动取自摘要」且过短时才补写（Google 建议 120–155 字符）。
		 * 运营在 SEO 字段里明确填了的值，即使是短的，也原样尊重。
		 */
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $description ) : strlen( $description );

		if ( ! $from_meta && $length < 70 ) {
			$description = self::build_description( $post, $description );
		}

		$canonical = trim( (string) get_post_meta( $post_id, '_gm_seo_canonical', true ) );

		// 只接受绝对 URL；后台误填的型号/关键词一律忽略，改用真实链接。
		if ( '' === $canonical || ! preg_match( '#^https?://#i', $canonical ) ) {
			$canonical = \GMProductCore\Services\URLService::link( $post );
		}

		/*
		 * robots 存的是数组（index / follow 两个开关），不能直接 (string) 强转：
		 * PHP 会报 "Array to string conversion"，且结果恒为 "Array"。
		 * 这里先取一次，按数组判断是否存过值，再交给 self::robots() 归一化。
		 */
		$robots_meta = get_post_meta( $post_id, '_gm_seo_robots', true );
		$has_robots  = is_array( $robots_meta ) ? ! empty( $robots_meta ) : '' !== (string) $robots_meta;

		return array(
			'kind'        => 'post',
			'object_id'   => $post_id,
			'post_type'   => (string) $post->post_type,
			'title'       => $title,
			'description' => $description,
			'canonical'   => $canonical,
			/*
			 * 「显式」标记：后台 SEO 面板里真正填过值的字段。
			 * 有 SEO 插件时，只有显式值才覆盖它 —— 否则用户在 Rank Math 里
			 * 设置的标题/描述模板永远不生效。
			 */
			'explicit_title'       => '' !== trim( (string) get_post_meta( $post_id, '_gm_seo_title', true ) ),
			'explicit_description' => $from_meta,
			'explicit_robots'      => $has_robots,
			'robots'      => self::robots( (array) $robots_meta ),
		);
	}

	/**
	 * 分组归档的 SEO。
	 *
	 * @param \WP_Term $term 分类项。
	 * @return array<string,mixed>
	 */
	public static function from_term( \WP_Term $term ): array {
		$term_id = (int) $term->term_id;

		$title = (string) get_term_meta( $term_id, '_gm_seo_title', true );

		if ( '' === $title ) {
			$title = (string) $term->name;
		}

		$description = (string) get_term_meta( $term_id, '_gm_seo_description', true );

		if ( '' === $description ) {
			$description = trim( wp_strip_all_tags( (string) $term->description ) );
		}

		$canonical = trim( (string) get_term_meta( $term_id, '_gm_seo_canonical', true ) );

		if ( '' === $canonical || ! preg_match( '#^https?://#i', $canonical ) ) {
			$canonical = \GMProductCore\Services\URLService::term_link( $term );
		}

		return array(
			'kind'        => 'term',
			'object_id'   => $term_id,
			'taxonomy'    => (string) $term->taxonomy,
			'title'       => $title,
			'description' => $description,
			'canonical'   => $canonical,
			'robots'      => self::robots( (array) get_term_meta( $term_id, '_gm_seo_robots', true ) ),
		);
	}

	/**
	 * 内容类型归档的 SEO。
	 *
	 * @param string $post_type post type。
	 * @return array<string,mixed>|null
	 */
	public static function from_archive( string $post_type ): ?array {
		$specs = \GMProductCore\Content\ContentSchema::post_types();

		if ( ! isset( $specs[ $post_type ] ) ) {
			return null;
		}

		$map = array(
			'gm_product'     => 'product',
			'gm_application' => 'application',
			'gm_certificate' => 'certificate',
			'gm_service'     => 'service',
			'gm_faq'         => 'faq',
		);
		$key = isset( $map[ $post_type ] ) ? $map[ $post_type ] : '';

		if ( '' === $key ) {
			$label  = (string) $specs[ $post_type ]['plural'];
			$object = get_post_type_object( $post_type );

			if ( $object && isset( $object->labels->name ) ) {
				$label = (string) $object->labels->name;
			}

			return array(
				'kind'        => 'archive',
				'object_id'   => 0,
				'post_type'   => $post_type,
				'title'       => $label,
				'description' => '',
				'canonical'   => \GMProductCore\Services\URLService::archive_link( $post_type ),
				'robots'      => array(
					'index'  => true,
					'follow' => true,
				),
			);
		}

		$seo = HomepageData::archive_seo( $key );

		return array(
			'kind'                 => 'archive',
			'object_id'            => 0,
			'post_type'            => $post_type,
			'title'                => (string) $seo['title'],
			'description'          => (string) $seo['description'],
			'canonical'            => (string) $seo['canonical'],
			'robots'               => (array) $seo['robots'],
			'explicit_title'       => ! empty( $seo['explicit_title'] ),
			'explicit_description' => ! empty( $seo['explicit_description'] ),
			'explicit_robots'      => ! empty( $seo['explicit_robots'] ),
		);
	}

	/**
	 * 归一化 robots。
	 *
	 * @param array<string,mixed> $raw 原始值。
	 * @return array{index:bool,follow:bool}
	 */
	public static function robots( array $raw ): array {
		return array(
			'index'  => array_key_exists( 'index', $raw ) ? (bool) $raw['index'] : true,
			'follow' => array_key_exists( 'follow', $raw ) ? (bool) $raw['follow'] : true,
		);
	}
}
