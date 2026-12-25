<?php
/**
 * Homepage 数据服务。
 *
 * 把配置里的 ID 转成模板可直接渲染的数据；模板不再查数据库、不再判断业务状态。
 * 只读取、校验、过滤和整理，不输出 HTML/CSS。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Frontend\TemplateContext;
use GMProductCore\Repositories\ApplicationRepository;
use GMProductCore\Repositories\CertificateRepository;
use GMProductCore\Repositories\ProductGroupRepository;
use GMProductCore\Repositories\ProductRepository;
use GMProductCore\Services\ProductGroupService;
use GMProductCore\Services\URLService;

defined( 'ABSPATH' ) || exit;

/**
 * Homepage 展示数据组装。
 */
final class HomepageData {

	/**
	 * 请求内缓存。
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private static array $memo = array();

	/**
	 * 构建全部首页数据。
	 *
	 * @param bool $use_cache 是否使用 transient 缓存（预览必须关闭）。
	 * @return array<string,mixed>
	 */
	public static function build( bool $use_cache = true ): array {
		$is_preview = HomepagePreview::is_preview();
		$cache_key  = '';

		if ( $use_cache && ! $is_preview ) {
			$cache_key = HomepageCache::key();

			if ( isset( self::$memo[ $cache_key ] ) ) {
				return self::$memo[ $cache_key ];
			}

			$cached = HomepageCache::get( $cache_key );

			if ( is_array( $cached ) ) {
				self::$memo[ $cache_key ] = $cached;

				return $cached;
			}
		}

		$settings = HomepageSettings::all();

		$hero         = self::hero( (array) ( $settings['hero'] ?? array() ) );
		$applications = self::applications( (array) ( $settings['applications'] ?? array() ) );
		$factory      = self::factory( (array) ( $settings['factory'] ?? array() ) );
		$certifications = self::certifications( (array) ( $settings['certifications'] ?? array() ) );

		$data = array(
			'preview'        => $is_preview,
			'hero'           => $hero,
			'advantages'     => self::advantages( (array) ( $settings['advantages'] ?? array() ) ),
			'products'       => self::products( (array) ( $settings['products'] ?? array() ) ),
			'applications'   => $applications,
			'customization'  => self::customization( (array) ( $settings['customization'] ?? array() ) ),
			'factory'        => $factory,
			'certifications' => $certifications,
			'cta'            => self::cta( (array) ( $settings['cta'] ?? array() ) ),
			'seo'            => self::seo_data( $settings ),
			'year'           => (int) current_time( 'Y' ),
		);

		// 用 H1 统一以第一张启用 Banner 为准。
		$data['h1'] = $hero['h1'];

		if ( $use_cache && ! $is_preview ) {
			self::$memo[ $cache_key ] = $data;
			HomepageCache::set( $cache_key, $data );
		} elseif ( $is_preview ) {
			self::$memo['preview'] = $data;
		}

		return $data;
	}

	/**
	 * SEO 需要的轻量数据（不查询产品/应用/证书）。
	 *
	 * @param array<string,mixed>|null $settings 配置；null 表示当前配置。
	 * @return array<string,mixed>
	 */
	public static function seo_data( ?array $settings = null ): array {
		$settings = null !== $settings ? $settings : HomepageSettings::all();
		$defaults = HomepageSettings::defaults();
		$seo      = isset( $settings['seo'] ) && is_array( $settings['seo'] ) ? $settings['seo'] : $defaults['seo'];
		$h1       = self::first_heading( (array) ( $settings['hero']['banners'] ?? array() ) );

		if ( '' === $h1 ) {
			$h1 = self::default_h1();
		}

		$title       = trim( (string) ( $seo['title'] ?? '' ) );
		$description = trim( (string) ( $seo['description'] ?? '' ) );
		$canonical   = HomepageUrl::canonical( (string) ( $seo['canonical_url'] ?? '' ), home_url( '/' ) );

		return array(
			'title'         => '' !== $title ? $title : (string) $defaults['seo']['title'],
			'description'   => '' !== $description ? $description : (string) $defaults['seo']['description'],
			'canonical'     => $canonical,
			'og_image_id'   => (int) ( $seo['og_image_id'] ?? 0 ),
			'og_image_url'  => HomepageMedia::background_url( (int) ( $seo['og_image_id'] ?? 0 ), 'full', HomepageMedia::default_url( 'default-og.jpg' ) ),
			'robots_index'  => ! isset( $seo['robots_index'] ) || ! empty( $seo['robots_index'] ),
			'h1'            => $h1,
		);
	}

	/**
	 * 列表页（归档）SEO 的键与说明。
	 *
	 * @return array<string,array{label:string,post_type:string}>
	 */
	public static function archive_seo_keys(): array {
		return array(
			'product'     => array(
				'label'     => __( 'Product List Page', 'gm-product-core' ),
				'post_type' => 'gm_product',
			),
			'application' => array(
				'label'     => __( 'Application List Page', 'gm-product-core' ),
				'post_type' => 'gm_application',
			),
			'faq'         => array(
				'label'     => __( 'FAQ List Page', 'gm-product-core' ),
				'post_type' => 'gm_faq',
			),
			'certificate' => array(
				'label'     => __( 'Certificate List Page', 'gm-product-core' ),
				'post_type' => 'gm_certificate',
			),
			'service'     => array(
				'label'     => __( 'Service List Page', 'gm-product-core' ),
				'post_type' => 'gm_service',
			),
		);
	}

	/**
	 * 读取单个列表页的 SEO 设置，并解析回退值。
	 *
	 * @param string $key product / application / faq / certificate / service。
	 * @return array<string,mixed>
	 */
	public static function archive_seo( string $key ): array {
		$keys     = self::archive_seo_keys();
		$settings = HomepageSettings::all();
		$conf     = isset( $settings['seo']['archives'][ $key ] ) && is_array( $settings['seo']['archives'][ $key ] )
			? $settings['seo']['archives'][ $key ]
			: array();

		$post_type = isset( $keys[ $key ]['post_type'] ) ? (string) $keys[ $key ]['post_type'] : '';
		$label     = isset( $keys[ $key ]['label'] ) ? (string) $keys[ $key ]['label'] : $key;

		$fallback_title = $label;

		if ( '' !== $post_type ) {
			$specs = \GMProductCore\Content\ContentSchema::post_types();

			if ( isset( $specs[ $post_type ]['plural'] ) ) {
				$fallback_title = (string) $specs[ $post_type ]['plural'];
			}

			$object = get_post_type_object( $post_type );

			if ( $object && isset( $object->labels->name ) ) {
				$fallback_title = (string) $object->labels->name;
			}

			$fallback_link = URLService::archive_link( $post_type );
		} else {
			$fallback_link = '';
		}

		$title       = trim( (string) ( $conf['title'] ?? '' ) );
		$description = trim( (string) ( $conf['description'] ?? '' ) );
		$canonical   = HomepageUrl::canonical( (string) ( $conf['canonical_url'] ?? '' ), $fallback_link );
		$index       = ! isset( $conf['robots_index'] ) || ! empty( $conf['robots_index'] );
		$follow      = ! isset( $conf['robots_follow'] ) || ! empty( $conf['robots_follow'] );

		return array(
			'key'                  => $key,
			'post_type'            => $post_type,
			'title'                => '' !== $title ? $title : $fallback_title,
			'description'          => $description,
			'canonical'            => $canonical,
			'robots'               => array(
				'index'  => $index,
				'follow' => $follow,
			),
			'explicit_title'       => '' !== $title,
			'explicit_description' => '' !== $description,
			'explicit_robots'      => ! $index || ! $follow,
			'fallback_link'        => $fallback_link,
		);
	}

	/**
	 * 默认 H1（无有效 Banner 时兜底）。
	 */
	public static function default_h1(): string {
		return __( 'Battery Factory for Wholesale & OEM Battery Solutions', 'gm-product-core' );
	}

	/**
	 * 第一张启用 Banner 的 Heading。
	 *
	 * @param array<int,mixed> $banners Banner 列表。
	 */
	private static function first_heading( array $banners ): string {
		foreach ( self::sort_items( $banners ) as $banner ) {
			if ( ! is_array( $banner ) || empty( $banner['status'] ) ) {
				continue;
			}

			$heading = trim( (string) ( $banner['heading'] ?? '' ) );

			if ( '' !== $heading ) {
				return $heading;
			}
		}

		return '';
	}

	/**
	 * Hero。
	 *
	 * @param array<string,mixed> $section Hero 配置。
	 * @return array<string,mixed>
	 */
	private static function hero( array $section ): array {
		$banners = array();
		$rows    = (array) ( $section['banners'] ?? array() );

		foreach ( self::sort_items( $rows ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['status'] ) ) {
				continue;
			}

			$heading = trim( (string) ( $row['heading'] ?? '' ) );

			if ( '' === $heading ) {
				continue;
			}

			$desktop_id  = (int) ( $row['desktop_image_id'] ?? 0 );
			$mobile_id   = (int) ( $row['mobile_image_id'] ?? 0 );
			$desktop_url = HomepageMedia::background_url( $desktop_id, 'full', HomepageMedia::default_url( 'default-hero.jpg' ) );
			$mobile_url  = $mobile_id > 0
				? HomepageMedia::background_url( $mobile_id, 'full', $desktop_url )
				: $desktop_url;

			$banners[] = array(
				'id'          => (string) ( $row['id'] ?? '' ),
				'name'        => (string) ( $row['name'] ?? '' ),
				'heading'     => $heading,
				'subheading'  => (string) ( $row['subheading'] ?? '' ),
				'image_url'   => $desktop_url,
				'mobile_url'  => $mobile_url,
				'image_alt'   => self::image_alt( $desktop_id, (string) ( $row['image_alt'] ?? '' ), $heading ),
				'button_text' => (string) ( $row['button_text'] ?? '' ),
				'button_url'  => HomepageUrl::resolve( (string) ( $row['button_url'] ?? '' ), '' ),
			);

			if ( count( $banners ) >= 6 ) {
				break;
			}
		}

		return array(
			'eyebrow' => (string) ( $section['eyebrow'] ?? '' ),
			'banners' => $banners,
			'h1'      => $banners ? (string) $banners[0]['heading'] : self::default_h1(),
			'count'   => count( $banners ),
		);
	}

	/**
	 * Advantages。
	 *
	 * @param array<int,mixed> $rows 优势项。
	 * @return array<int,array<string,mixed>>
	 */
	private static function advantages( array $rows ): array {
		$out = array();

		foreach ( self::sort_items( $rows ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['status'] ) ) {
				continue;
			}

			$title = trim( (string) ( $row['title'] ?? '' ) );

			if ( '' === $title ) {
				continue;
			}

			$out[] = array(
				'icon'        => (string) ( $row['icon'] ?? '' ),
				'title'       => $title,
				'description' => (string) ( $row['description'] ?? '' ),
				'link_url'    => HomepageUrl::resolve( (string) ( $row['link_url'] ?? '' ), '' ),
			);
		}

		return $out;
	}

	/**
	 * Products。
	 *
	 * @param array<string,mixed> $section Products 配置。
	 * @return array<string,mixed>
	 */
	private static function products( array $section ): array {
		$groups       = (array) ( $section['groups'] ?? array() );
		$group_repo   = new ProductGroupRepository();
		$product_repo = new ProductRepository();
		$out          = array();

		foreach ( self::sort_items( $groups ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['status'] ) ) {
				continue;
			}

			$group_id = (int) ( $row['group_id'] ?? 0 );
			$term     = $group_repo->find( $group_id );

			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			if ( 'inactive' === (string) $group_repo->get_meta( $group_id, '_gm_group_status', 'active' ) ) {
				continue;
			}

			$selected = array_values( array_unique( array_map( 'intval', (array) ( $row['product_ids'] ?? array() ) ) ) );
			$products = array();

			foreach ( array_slice( $selected, 0, 4 ) as $product_id ) {
				$post = get_post( (int) $product_id );

				if ( ! $post instanceof \WP_Post || 'gm_product' !== $post->post_type || 'publish' !== $post->post_status ) {
					continue;
				}

				if ( ! function_exists( 'has_term' ) || ! has_term( $group_id, 'gm_product_group', (int) $product_id ) ) {
					continue;
				}

				$products[] = self::product_card( $post, $product_repo );
			}

			if ( ! $products ) {
				continue;
			}

			$label         = trim( (string) ( $row['tab_label'] ?? '' ) );
			$view_all_text = trim( (string) ( $row['view_all_text'] ?? '' ) );
			$view_all_url  = HomepageUrl::resolve( (string) ( $row['view_all_url'] ?? '' ), '' );

			if ( '' === $view_all_url ) {
				$view_all_url = URLService::term_link( $term );
			}

			$out[] = array(
				'id'            => (string) ( $row['id'] ?? '' ),
				'group_id'      => $group_id,
				'label'         => '' !== $label ? $label : (string) $term->name,
				'view_all_text' => '' !== $view_all_text ? $view_all_text : __( 'View All Products', 'gm-product-core' ),
				'view_all_url'  => $view_all_url,
				'products'      => $products,
			);
		}

		$first = $out[0] ?? null;

		$eyebrow     = trim( (string) ( $section['section_eyebrow'] ?? '' ) );
		$heading     = trim( (string) ( $section['section_heading'] ?? '' ) );
		$description = trim( (string) ( $section['section_description'] ?? '' ) );

		return array(
			'groups'              => $out,
			'section_eyebrow'     => '' !== $eyebrow ? $eyebrow : __( 'OUR PRODUCT RANGE', 'gm-product-core' ),
			'section_heading'     => '' !== $heading ? $heading : __( 'Wholesale Battery Products', 'gm-product-core' ),
			'section_description' => '' !== $description ? $description : __( 'Explore our battery product groups for distributors, wholesalers and OEM projects. Select a category to view its featured products.', 'gm-product-core' ),
			'view_all_url'        => $first ? (string) $first['view_all_url'] : URLService::archive_link( 'gm_product' ),
			'view_all_text'       => $first ? (string) $first['view_all_text'] : __( 'View All Products', 'gm-product-core' ),
			'archive_url'         => URLService::archive_link( 'gm_product' ),
		);
	}

	/**
	 * 单张产品卡。
	 *
	 * @param \WP_Post        $post    产品。
	 * @param ProductRepository $repo  产品仓储。
	 * @return array<string,mixed>
	 */
	private static function product_card( \WP_Post $post, ProductRepository $repo ): array {
		$post_id    = (int) $post->ID;
		$type_key   = $repo->type_key( $post_id );
		$type       = ProductTypeRegistry::get( $type_key );
		$type_label = (string) ( $type['label'] ?? '' );
		$model      = $repo->model( $post_id );
		$thumb_id   = (int) get_post_thumbnail_id( $post_id );

		if ( $thumb_id <= 0 ) {
			$gallery = $repo->gallery_ids( $post_id );
			$thumb_id = (int) ( $gallery[0] ?? 0 );
		}

		$excerpt = trim( (string) $post->post_excerpt );

		if ( '' === $excerpt ) {
			$excerpt = wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 20, '…' );
		}

		$tag_parts = array_filter( array( $type_label, $model ) );

		return array(
			'id'         => $post_id,
			'title'      => (string) $post->post_title,
			'model'      => $model,
			'type_label' => $type_label,
			'tag'        => $tag_parts ? implode( ' · ', $tag_parts ) : __( 'Battery Product', 'gm-product-core' ),
			'excerpt'    => $excerpt,
			'permalink'  => URLService::link( $post ),
			'image_id'   => $thumb_id,
			'image_url'  => $thumb_id > 0
				? HomepageMedia::background_url( $thumb_id, 'medium', HomepageMedia::default_url( 'default-product.jpg' ) )
				: HomepageMedia::default_url( 'default-product.jpg' ),
			'image_alt'  => self::image_alt( $thumb_id, '', (string) $post->post_title ),
		);
	}

	/**
	 * Applications。
	 *
	 * @param array<string,mixed> $section 配置。
	 * @return array<string,mixed>
	 */
	private static function applications( array $section ): array {
		$status = ! isset( $section['status'] ) || ! empty( $section['status'] );
		$ids    = array_values( array_unique( array_map( 'intval', (array) ( $section['featured_ids'] ?? array() ) ) ) );
		$repo   = new ApplicationRepository();
		$items  = array();

		foreach ( $repo->find_many( $ids ) as $post ) {
			if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
				continue;
			}

			$icon_id = (int) $repo->get_meta( (int) $post->ID, '_gm_application_icon_id', 0 );
			$summary = trim( (string) $repo->get_meta( (int) $post->ID, '_gm_application_summary', '' ) );
			$excerpt = self::limit_text( $summary, 120 );

			if ( '' === $excerpt ) {
				$excerpt = self::limit_text( trim( (string) $post->post_excerpt ), 120 );
			}

			if ( '' === $excerpt ) {
				$excerpt = self::limit_text( wp_strip_all_tags( (string) $post->post_content ), 120 );
			}

			$items[] = array(
				'id'        => (int) $post->ID,
				'title'     => (string) $post->post_title,
				'excerpt'   => $excerpt,
				'permalink' => URLService::link( $post ),
				'icon_id'   => $icon_id,
				'icon_url'  => HomepageMedia::url( $icon_id, 'medium' ),
				'icon_alt'  => self::image_alt( $icon_id, '', (string) $post->post_title ),
				'icon_key'  => HomepageIcons::for_application( (string) $post->post_title ),
			);

			if ( count( $items ) >= 8 ) {
				break;
			}
		}

		$eyebrow = trim( (string) ( $section['section_eyebrow'] ?? '' ) );

		return array(
			'status'      => $status,
			'eyebrow'     => '' !== $eyebrow ? $eyebrow : __( 'POWERING MANY INDUSTRIES', 'gm-product-core' ),
			'heading'     => (string) ( $section['section_heading'] ?? '' ),
			'description' => (string) ( $section['section_description'] ?? '' ),
			'items'       => $items,
			'count'       => count( $items ),
		);
	}

	/**
	 * Customization。
	 *
	 * @param array<string,mixed> $section Customization 配置。
	 * @return array<string,mixed>
	 */
	private static function customization( array $section ): array {
		$rows  = (array) ( $section['items'] ?? array() );
		$items = array();
		$index = 0;

		foreach ( self::sort_items( $rows ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['status'] ) ) {
				continue;
			}

			$heading = trim( (string) ( $row['heading'] ?? '' ) );

			if ( '' === $heading ) {
				continue;
			}

			++$index;
			$image_id   = (int) ( $row['image_id'] ?? 0 );
			$fallback   = HomepageMedia::default_url( 'default-customization-' . ( ( ( $index - 1 ) % 4 ) + 1 ) . '.jpg' );
			$button_url = HomepageUrl::resolve( (string) ( $row['button_url'] ?? '' ), '' );

			$items[] = array(
				'id'             => (string) ( $row['id'] ?? '' ),
				'image_id'       => $image_id,
				'image_url'      => HomepageMedia::background_url( $image_id, 'large', $fallback ),
				'image_alt'      => self::image_alt( $image_id, (string) ( $row['image_alt'] ?? '' ), $heading ),
				'category_label' => (string) ( $row['category_label'] ?? '' ),
				'heading'        => $heading,
				'description'    => (string) ( $row['description'] ?? '' ),
				'button_text'    => (string) ( $row['button_text'] ?? '' ),
				'button_url'     => $button_url,
			);
		}

		$eyebrow     = trim( (string) ( $section['section_eyebrow'] ?? '' ) );
		$heading     = trim( (string) ( $section['section_heading'] ?? '' ) );
		$description = trim( (string) ( $section['section_description'] ?? '' ) );

		return array(
			'eyebrow'     => '' !== $eyebrow ? $eyebrow : __( 'OEM & ODM SERVICES', 'gm-product-core' ),
			'heading'     => '' !== $heading ? $heading : __( 'OEM Battery Customization', 'gm-product-core' ),
			'description' => '' !== $description ? $description : __( 'Flexible customization support to help bring your battery product requirements and brand vision to market.', 'gm-product-core' ),
			'items'       => $items,
			'count'       => count( $items ),
		);
	}

	/**
	 * Factory。
	 *
	 * @param array<string,mixed> $factory 配置。
	 * @return array<string,mixed>
	 */
	private static function factory( array $factory ): array {
		$image_id   = (int) ( $factory['image_id'] ?? 0 );
		$heading    = (string) ( $factory['section_heading'] ?? '' );
		$page_url   = HomepageUrl::resolve( (string) ( $factory['factory_page_url'] ?? '' ), '' );
		$caps       = array();

		foreach ( self::sort_items( (array) ( $factory['capabilities'] ?? array() ) ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['status'] ) ) {
				continue;
			}

			$title = trim( (string) ( $row['title'] ?? '' ) );

			if ( '' === $title ) {
				continue;
			}

			$caps[] = array(
				'icon'        => (string) ( $row['icon'] ?? '' ),
				'title'       => $title,
				'description' => (string) ( $row['description'] ?? '' ),
				'link_url'    => HomepageUrl::resolve( (string) ( $row['link_url'] ?? '' ), '' ),
			);
		}

		return array(
			'image_id'      => $image_id,
			'image_url'     => HomepageMedia::background_url( $image_id, 'large', HomepageMedia::default_url( 'default-factory.jpg' ) ),
			'image_alt'     => self::image_alt( $image_id, (string) ( $factory['image_alt'] ?? '' ), $heading ),
			'image_caption' => (string) ( $factory['image_caption'] ?? '' ),
			'eyebrow'       => (string) ( $factory['section_eyebrow'] ?? '' ),
			'heading'       => $heading,
			'description'   => (string) ( $factory['section_description'] ?? '' ),
			'page_url'      => $page_url,
			'capabilities'  => $caps,
		);
	}

	/**
	 * Certifications。
	 *
	 * @param array<string,mixed> $section 配置。
	 * @return array<string,mixed>
	 */
	private static function certifications( array $section ): array {
		$status = ! isset( $section['status'] ) || ! empty( $section['status'] );
		$ids    = array_values( array_unique( array_map( 'intval', (array) ( $section['featured_ids'] ?? array() ) ) ) );
		$repo   = new CertificateRepository();
		$items  = array();

		foreach ( $repo->find_many( $ids ) as $post ) {
			if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
				continue;
			}

			$icon_id = (int) $repo->get_meta( (int) $post->ID, '_gm_certificate_icon_id', 0 );
			$title   = (string) $post->post_title;

			$items[] = array(
				'id'       => (int) $post->ID,
				'title'    => $title,
				'permalink'=> URLService::link( $post ),
				'icon_id'  => $icon_id,
				'icon_url' => HomepageMedia::url( $icon_id, 'medium' ),
				'icon_alt' => self::image_alt( $icon_id, '', $title ),
				'seal'     => HomepageIcons::abbreviation( $title ),
			);

			if ( count( $items ) >= 8 ) {
				break;
			}
		}

		$view_all_text = trim( (string) ( $section['view_all_text'] ?? '' ) );
		$eyebrow       = trim( (string) ( $section['section_eyebrow'] ?? '' ) );

		return array(
			'status'        => $status,
			'eyebrow'       => '' !== $eyebrow ? $eyebrow : __( 'COMPLIANCE & QUALITY', 'gm-product-core' ),
			'heading'       => (string) ( $section['section_heading'] ?? '' ),
			'description'   => (string) ( $section['section_description'] ?? '' ),
			'view_all_text' => '' !== $view_all_text ? $view_all_text : __( 'View All Certifications', 'gm-product-core' ),
			'view_all_url'  => URLService::archive_link( 'gm_certificate' ),
			'items'         => $items,
			'count'         => count( $items ),
		);
	}

	/**
	 * CTA。
	 *
	 * @param array<string,mixed> $cta 配置。
	 * @return array<string,mixed>
	 */
	private static function cta( array $cta ): array {
		return array(
			'status'      => ! isset( $cta['status'] ) || ! empty( $cta['status'] ),
			'heading'     => (string) ( $cta['heading'] ?? '' ),
			'description' => (string) ( $cta['description'] ?? '' ),
			'button_text' => (string) ( $cta['button_text'] ?? '' ),
			'button_url'  => HomepageUrl::resolve( (string) ( $cta['button_url'] ?? '' ), '' ),
		);
	}

	/**
	 * 按字符截断纯文本，超出加省略号。
	 *
	 * @param string $text  文本。
	 * @param int    $limit 最大字符数。
	 */
	private static function limit_text( string $text, int $limit ): string {
		$text = trim( $text );

		if ( '' === $text ) {
			return '';
		}

		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );

		if ( ! is_array( $chars ) ) {
			$chars = str_split( $text );
		}

		if ( count( $chars ) <= $limit ) {
			return $text;
		}

		return rtrim( implode( '', array_slice( $chars, 0, $limit ) ) ) . '…';
	}

	/**
	 * 按 sort_order 排序，稳定保留原顺序。
	 *
	 * @param array<int,mixed> $items 列表。
	 * @return array<int,mixed>
	 */
	private static function sort_items( array $items ): array {
		$keyed = array();

		foreach ( array_values( $items ) as $index => $item ) {
			$keyed[] = array(
				'item'  => $item,
				'index' => $index,
				'sort'  => is_array( $item ) ? (int) ( $item['sort_order'] ?? 0 ) : 0,
			);
		}

		usort(
			$keyed,
			static function ( $a, $b ) {
				if ( $a['sort'] === $b['sort'] ) {
					return $a['index'] <=> $b['index'];
				}

				return $a['sort'] <=> $b['sort'];
			}
		);

		return array_column( $keyed, 'item' );
	}

	/**
	 * 图片 alt：配置值 > 附件 alt > 兜底。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $configured    配置值。
	 * @param string $fallback      兜底。
	 */
	private static function image_alt( int $attachment_id, string $configured, string $fallback ): string {
		$configured = trim( $configured );

		if ( '' !== $configured ) {
			return $configured;
		}

		$alt = HomepageMedia::alt( $attachment_id, '' );

		return '' !== $alt ? $alt : $fallback;
	}
}
