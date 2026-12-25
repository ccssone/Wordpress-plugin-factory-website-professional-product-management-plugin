<?php
/**
 * Product Type 注册表。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Fields;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 受控的 Product Type 体系，存在 `gm_core_product_types` 一个 Option 里。
 *
 * 为什么用 Option 而不是 CPT：
 * - Product Type 不是内容，是**配置**，不需要 URL、不需要单页、不需要版本历史；
 * - 数量极少（个位数），一次读取全局可用；
 * - 用 CPT 会污染内容列表、搜索与站点地图。
 *
 * 铁律：
 * 1. `type_key` 一旦创建**不可修改**（改了等于把已有产品全部变成孤儿数据）。
 *    需要改类型归属时，用迁移把产品搬到新类型，而不是改键。
 * 2. 停用类型不删除定义，已有产品数据保留，只是不让新产品再选它。
 */
final class ProductTypeRegistry {

	/**
	 * Option 名。
	 */
	public const OPTION = 'gm_core_product_types';

	/**
	 * 状态取值。
	 */
	public const STATUS_ACTIVE   = 'active';
	public const STATUS_INACTIVE = 'inactive';

	/**
	 * 请求内缓存。
	 *
	 * @var array<string,array<string,mixed>>|null
	 */
	private static ?array $cache = null;

	/**
	 * 清除请求内缓存（写完必须调用）。
	 */
	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * 全部类型。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$raw = get_option( self::OPTION, array() );

		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		$normalized = array();

		foreach ( $raw as $key => $item ) {
			$normalized[ (string) $key ] = self::normalize( (string) $key, is_array( $item ) ? $item : array() );
		}

		self::$cache = $normalized;

		return self::$cache;
	}

	/**
	 * 取单个类型。
	 *
	 * @param string $key 类型 Key。
	 * @return array<string,mixed>|null
	 */
	public static function get( string $key ): ?array {
		$all = self::all();

		return $all[ $key ] ?? null;
	}

	/**
	 * 类型是否存在。
	 *
	 * @param string $key 类型 Key。
	 */
	public static function exists( string $key ): bool {
		return null !== self::get( $key );
	}

	/**
	 * 类型是否可用（存在且启用）。
	 *
	 * @param string $key 类型 Key。
	 */
	public static function is_active( string $key ): bool {
		$type = self::get( $key );

		return null !== $type && self::STATUS_ACTIVE === $type['status'];
	}

	/**
	 * 全部启用类型，按 sort_order、label 排序。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function active(): array {
		$types = array_filter(
			self::all(),
			static fn( $type ) => self::STATUS_ACTIVE === $type['status']
		);

		return self::sort( $types );
	}

	/**
	 * 按 sort_order 排序。
	 *
	 * @param array<string,array<string,mixed>> $types 类型集合。
	 * @return array<string,array<string,mixed>>
	 */
	public static function sort( array $types ): array {
		uasort(
			$types,
			static function ( $a, $b ) {
				$order = (int) ( $a['sort_order'] ?? 0 ) <=> (int) ( $b['sort_order'] ?? 0 );

				return 0 !== $order ? $order : strcasecmp( (string) $a['label'], (string) $b['label'] );
			}
		);

		return $types;
	}

	/**
	 * 新建类型。
	 *
	 * @param string   $key          类型 Key（小写字母/数字/下划线）。
	 * @param string   $label        显示名。
	 * @param string   $description  描述。
	 * @param string[] $field_template 字段模板。
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function create( string $key, string $label, string $description = '', array $field_template = array() ) {
		$key   = strtolower( trim( $key ) );
		$label = trim( $label );

		if ( ! FieldDefinitionManager::is_valid_key( $key ) ) {
			return new \WP_Error(
				'invalid_type_key',
				__( 'Product Type Key 只能包含小写字母、数字与下划线。', 'gm-product-core' )
			);
		}

		if ( '' === $label ) {
			return new \WP_Error( 'empty_label', __( '类型名称不能为空。', 'gm-product-core' ) );
		}

		if ( self::exists( $key ) ) {
			return new \WP_Error(
				'type_exists',
				sprintf(
					/* translators: %s: 类型 Key */
					__( 'Product Type「%s」已存在，Key 不可重复。', 'gm-product-core' ),
					$key
				)
			);
		}

		$template = FieldDefinitionManager::sanitize_template( $field_template );

		$types = self::all();

		$types[ $key ] = self::normalize(
			$key,
			array(
				'label'          => $label,
				'description'    => wp_kses_post( $description ),
				'status'         => self::STATUS_ACTIVE,
				'sort_order'     => self::next_sort_order(),
				'field_template' => $template,
			)
		);

		update_option( self::OPTION, $types );
		self::flush();

		Logger::info( 'Product Type 已创建', array( 'key' => $key ) );

		/**
		 * Product Type 创建完成。
		 *
		 * @param string $key   类型 Key。
		 * @param array  $types 全部类型。
		 */
		// FAQ 分类跟随类型自动创建（同名），这样类型页能按分类聚合该类型的 FAQ。
		if (
			function_exists( 'taxonomy_exists' )
			&& taxonomy_exists( 'gm_faq_category' )
			&& function_exists( 'term_exists' )
			&& ! term_exists( $label, 'gm_faq_category' )
		) {
			wp_insert_term( $label, 'gm_faq_category' );
		}

		do_action( 'gm_core_product_type_created', $key, $types );

		return self::get( $key ) ?? array();
	}

	/**
	 * 更新类型（**不允许改 Key**）。
	 *
	 * @param string              $key     类型 Key。
	 * @param array<string,mixed> $changes label / description / sort_order。
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function update( string $key, array $changes ) {
		$type = self::get( $key );

		if ( null === $type ) {
			return new \WP_Error( 'type_not_found', __( 'Product Type 不存在。', 'gm-product-core' ) );
		}

		if ( isset( $changes['key'] ) && $changes['key'] !== $key ) {
			return new \WP_Error(
				'type_key_immutable',
				__( 'Product Type Key 一经创建不可修改，否则已有产品会全部失去类型归属。', 'gm-product-core' )
			);
		}

		if ( array_key_exists( 'label', $changes ) ) {
			$label = trim( (string) $changes['label'] );

			if ( '' === $label ) {
				return new \WP_Error( 'empty_label', __( '类型名称不能为空。', 'gm-product-core' ) );
			}

			$type['label'] = $label;
		}

		if ( array_key_exists( 'description', $changes ) ) {
			$type['description'] = wp_kses_post( (string) $changes['description'] );
		}

		if ( array_key_exists( 'sort_order', $changes ) ) {
			$type['sort_order'] = (int) $changes['sort_order'];
		}

		// 头图与简介：类型页顶部通栏图 + 一段说明文字。
		if ( array_key_exists( 'hero_image_id', $changes ) ) {
			$type['hero_image_id'] = max( 0, (int) $changes['hero_image_id'] );
		}

		// 详情页通栏 Banner（宽屏图），与列表缩略图分开。
		if ( array_key_exists( 'banner_image_id', $changes ) ) {
			$type['banner_image_id'] = max( 0, (int) $changes['banner_image_id'] );
		}

		if ( array_key_exists( 'intro', $changes ) ) {
			$type['intro'] = sanitize_textarea_field( (string) $changes['intro'] );
		}

		// SEO 字段（类型详情页 / 类型列表页由插件自己输出，需要可编辑）。
		foreach ( array( 'seo_title', 'seo_description', 'seo_canonical' ) as $seo_key ) {
			if ( array_key_exists( $seo_key, $changes ) ) {
				$type[ $seo_key ] = in_array( $seo_key, array( 'seo_title', 'seo_description' ), true )
					? sanitize_text_field( (string) $changes[ $seo_key ] )
					: esc_url_raw( (string) $changes[ $seo_key ] );
			}
		}

		if ( array_key_exists( 'seo_index', $changes ) ) {
			$type['seo_index'] = ! empty( $changes['seo_index'] );
		}

		$types         = self::all();
		$types[ $key ] = $type;

		update_option( self::OPTION, $types );
		self::flush();

		do_action( 'gm_core_product_type_updated', $key, $type );

		return $type;
	}

	/**
	 * 启用 / 停用。
	 *
	 * 停用不会删除定义，也不会动已有产品数据。
	 *
	 * @param string $key    类型 Key。
	 * @param string $status active|inactive。
	 */
	public static function set_status( string $key, string $status ): bool {
		$status = self::STATUS_INACTIVE === $status ? self::STATUS_INACTIVE : self::STATUS_ACTIVE;
		$type   = self::get( $key );

		if ( null === $type ) {
			return false;
		}

		$types         = self::all();
		$types[ $key ]['status'] = $status;

		update_option( self::OPTION, $types );
		self::flush();

		Logger::info( 'Product Type 状态变更', array( 'key' => $key, 'status' => $status ) );

		do_action( 'gm_core_product_type_status_changed', $key, $status );

		return true;
	}

	/**
	 * 设置某类型的字段模板。
	 *
	 * @param string   $key        类型 Key。
	 * @param string[] $field_keys 有序字段 Key 列表。
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function set_template( string $key, array $field_keys ) {
		if ( ! self::exists( $key ) ) {
			return new \WP_Error( 'type_not_found', __( 'Product Type 不存在。', 'gm-product-core' ) );
		}

		$template = FieldDefinitionManager::sanitize_template( $field_keys );

		$types                    = self::all();
		$types[ $key ]['field_template'] = $template;

		update_option( self::OPTION, $types );
		self::flush();

		do_action( 'gm_core_product_type_template_updated', $key, $template );

		return self::get( $key ) ?? array();
	}

	/**
	 * 取某类型的字段模板。
	 *
	 * @param string $key 类型 Key。
	 * @return string[]
	 */
	public static function template( string $key ): array {
		$type = self::get( $key );

		return null === $type ? array() : $type['field_template'];
	}

	/**
	 * 按「字段名称」列表设置模板。
	 *
	 * 产品需求：字段只需要一个名称，不设类型/单位/必填等属性。
	 * 这里把名称自动转成稳定的 field key（小写 + 下划线），
	 * 并保证同一个类型内不重名；字段一律按单行文本处理。
	 *
	 * @param string   $key    类型 Key。
	 * @param string[] $labels 字段名称（有序，一行一个）。
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function set_fields( string $key, array $labels ) {
		if ( ! self::exists( $key ) ) {
			return new \WP_Error( 'type_not_found', __( 'Product Type 不存在。', 'gm-product-core' ) );
		}

		$field_keys = array();
		$used       = array();
		$seen_names = array();

		foreach ( $labels as $label ) {
			$label = trim( (string) $label );

			if ( '' === $label ) {
				continue;
			}

			// 完全同名的字段只保留第一个（大小写不敏感）。
			$name_key = strtolower( $label );

			if ( isset( $seen_names[ $name_key ] ) ) {
				continue;
			}

			$seen_names[ $name_key ] = true;

			$base = str_replace( '-', '_', sanitize_title( $label ) );
			$base = (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( $base ) );

			if ( '' === $base ) {
				continue;
			}

			$field_key = $base;
			$suffix    = 1;

			while ( isset( $used[ $field_key ] ) ) {
				++$suffix;
				$field_key = $base . '_' . $suffix;
			}

			$used[ $field_key ] = true;

			$existing = FieldDefinitionManager::get( $field_key );

			if ( null === $existing ) {
				$created = FieldDefinitionManager::create(
					array(
						'key'   => $field_key,
						'label' => $label,
						'type'  => 'text',
					)
				);

				if ( is_wp_error( $created ) ) {
					continue;
				}
			} elseif ( $existing['label'] !== $label ) {
				// 只改显示名，Key 保持不变（值是按 Key 存的）。
				FieldDefinitionManager::update( $field_key, array( 'label' => $label ) );
			}

			$field_keys[] = $field_key;
		}

		return self::set_template( $key, $field_keys );
	}

	/**
	 * 取某类型的字段名称列表（按模板顺序）。
	 *
	 * @param string $key 类型 Key。
	 * @return array<int,array{key:string,label:string}>
	 */
	public static function fields( string $key ): array {
		$definitions = FieldDefinitionManager::all();
		$out         = array();

		foreach ( self::template( $key ) as $field_key ) {
			$out[] = array(
				'key'   => $field_key,
				'label' => (string) ( $definitions[ $field_key ]['label'] ?? $field_key ),
			);
		}

		return $out;
	}

	/**
	 * 删除类型。
	 *
	 * 只在**没有任何产品使用**时允许删除；否则只能停用。
	 * 删除类型不会删除字段定义（字段可能被其他类型共用）。
	 *
	 * @param string $key 类型 Key。
	 * @return true|\WP_Error
	 */
	public static function delete( string $key ) {
		if ( ! self::exists( $key ) ) {
			return new \WP_Error( 'type_not_found', __( 'Product Type 不存在。', 'gm-product-core' ) );
		}

		$used = self::product_count( $key );

		if ( $used > 0 ) {
			return new \WP_Error(
				'type_in_use',
				sprintf(
					/* translators: %d: 产品数量 */
					__( '该类型仍被 %d 个产品使用，不能删除；可以改为停用。', 'gm-product-core' ),
					$used
				)
			);
		}

		$types = self::all();
		unset( $types[ $key ] );

		update_option( self::OPTION, $types );
		self::flush();

		Logger::info( 'Product Type 已删除', array( 'key' => $key ) );

		do_action( 'gm_core_product_type_deleted', $key );

		return true;
	}

	/**
	 * 产品类型是否存在（兼容旧调用）。
	 *
	 * @param string $key 类型 Key。
	 */
	public static function has( string $key ): bool {
		return self::exists( $key );
	}

	/**
	 * 下一个排序值。
	 */
	public static function next_sort_order(): int {
		$max = 0;

		foreach ( self::all() as $type ) {
			$max = max( $max, (int) $type['sort_order'] );
		}

		return $max + 10;
	}

	/**
	 * 使用该类型的产品数量。
	 *
	 * @param string $key 类型 Key。
	 */
	public static function product_count( string $key ): int {
		static $cache = array();

		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}

		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => '_gm_product_type',
						'value' => $key,
					),
				),
			)
		);

		$cache[ $key ] = (int) $query->post_count;

		return $cache[ $key ];
	}

	/**
	 * 规范化一条类型记录。
	 *
	 * @param string              $key  类型 Key。
	 * @param array<string,mixed> $item 原始记录。
	 * @return array<string,mixed>
	 */
	private static function normalize( string $key, array $item ): array {
		return array(
			'key'            => $key,
			'label'          => (string) ( $item['label'] ?? $key ),
			'description'    => (string) ( $item['description'] ?? '' ),
			'intro'          => (string) ( $item['intro'] ?? '' ),
			'seo_title'      => (string) ( $item['seo_title'] ?? '' ),
			'seo_description' => (string) ( $item['seo_description'] ?? '' ),
			'seo_canonical'  => (string) ( $item['seo_canonical'] ?? '' ),
			'seo_index'      => ! empty( $item['seo_index'] ),
			'hero_image_id'  => max( 0, (int) ( $item['hero_image_id'] ?? 0 ) ),
			'banner_image_id' => max( 0, (int) ( $item['banner_image_id'] ?? 0 ) ),
			'status'         => ( self::STATUS_INACTIVE === ( $item['status'] ?? '' ) ) ? self::STATUS_INACTIVE : self::STATUS_ACTIVE,
			'sort_order'     => (int) ( $item['sort_order'] ?? 0 ),
			'field_template' => FieldDefinitionManager::sanitize_template( (array) ( $item['field_template'] ?? array() ) ),
		);
	}
}
