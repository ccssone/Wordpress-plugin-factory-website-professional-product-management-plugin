<?php
/**
 * 动态字段定义管理。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Fields;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 字段定义（Field Definition）的增删改查，存在 `gm_core_field_definitions` 一个 Option 里。
 *
 * **字段定义与字段值严格分离**：
 * - 定义在这里（有哪些字段、什么类型、单位、排序、是否上前端）；
 * - 值在产品 Meta `_gm_product_field_values` 里（某个产品填了什么）。
 *
 * 铁律：
 * 1. `field_key` 一旦创建不可修改 —— 值是按 Key 存的，改 Key 等于把历史值全部作废。
 * 2. 已被产品使用的字段**禁止直接删除**，只能停用（停用保留历史值）。
 * 3. 停用字段不再出现在新产品的编辑表单里，但历史值仍在，前端是否展示由
 *    `show_frontend` 与字段状态共同决定（见 DynamicFieldService）。
 */
final class FieldDefinitionManager {

	/**
	 * Option 名。
	 */
	public const OPTION = 'gm_core_field_definitions';

	/**
	 * 支持的字段类型。
	 *
	 * 与《数据库最终设计与字段字典》§4.2 一致。
	 *
	 * @return string[]
	 */
	public static function field_types(): array {
		return array( 'text', 'textarea', 'number', 'select', 'boolean' );
	}

	/**
	 * 请求内缓存。
	 *
	 * @var array<string,array<string,mixed>>|null
	 */
	private static ?array $cache = null;

	/**
	 * 清除请求内缓存。
	 */
	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * 全部字段定义。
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
			$key = strtolower( (string) $key );

			if ( ! self::is_valid_key( $key ) || ! is_array( $item ) ) {
				continue;
			}

			$normalized[ $key ] = self::normalize( $key, $item );
		}

		self::$cache = $normalized;

		return self::$cache;
	}

	/**
	 * 取单个定义。
	 *
	 * @param string $key 字段 Key。
	 * @return array<string,mixed>|null
	 */
	public static function get( string $key ): ?array {
		$all = self::all();

		return $all[ $key ] ?? null;
	}

	/**
	 * 字段 Key 是否合法。
	 *
	 * 与 Sanitizer::type_key 的严格语义一致：不接受空格，不做静默转换。
	 *
	 * @param string $key 候选 Key。
	 */
	public static function is_valid_key( string $key ): bool {
		return 1 === preg_match( '/^[a-z0-9_]{1,64}$/', $key );
	}

	/**
	 * 清洗字段模板：丢弃非法 Key、去重、保持顺序。
	 *
	 * @param array<int,mixed> $keys 候选 Key 列表。
	 * @return string[]
	 */
	public static function sanitize_template( array $keys ): array {
		$out = array();

		foreach ( $keys as $key ) {
			if ( ! is_scalar( $key ) ) {
				continue;
			}

			$key = strtolower( trim( (string) $key ) );

			if ( ! self::is_valid_key( $key ) || in_array( $key, $out, true ) ) {
				continue;
			}

			$out[] = $key;
		}

		return $out;
	}

	/**
	 * 新建字段定义。
	 *
	 * @param array<string,mixed> $data key/label/type/unit/status/show_frontend/sort_order/required/allowed_types/options/description。
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function create( array $data ) {
		$key = strtolower( trim( (string) ( $data['key'] ?? '' ) ) );

		if ( ! self::is_valid_key( $key ) ) {
			return new \WP_Error(
				'invalid_field_key',
				__( '字段 Key 只能包含小写字母、数字与下划线，长度不超过 64。', 'gm-product-core' )
			);
		}

		if ( null !== self::get( $key ) ) {
			return new \WP_Error(
				'field_exists',
				sprintf(
					/* translators: %s: 字段 Key */
					__( '字段「%s」已存在。', 'gm-product-core' ),
					$key
				)
			);
		}

		$type = (string) ( $data['type'] ?? 'text' );

		if ( ! in_array( $type, self::field_types(), true ) ) {
			return new \WP_Error(
				'invalid_field_type',
				__( '不支持的字段类型。', 'gm-product-core' )
			);
		}

		$label = trim( (string) ( $data['label'] ?? '' ) );

		if ( '' === $label ) {
			return new \WP_Error( 'empty_label', __( '字段名称不能为空。', 'gm-product-core' ) );
		}

		$definitions = self::all();

		$definitions[ $key ] = self::normalize(
			$key,
			array(
				'label'         => $label,
				'type'          => $type,
				'unit'          => $data['unit'] ?? '',
				'description'   => $data['description'] ?? '',
				'status'        => $data['status'] ?? 'active',
				'show_frontend' => $data['show_frontend'] ?? true,
				'sort_order'    => $data['sort_order'] ?? self::next_sort_order(),
				'required'      => $data['required'] ?? false,
				'allowed_types' => $data['allowed_types'] ?? array(),
				'options'       => $data['options'] ?? array(),
			)
		);

		update_option( self::OPTION, $definitions );
		self::flush();

		Logger::info( '字段定义已创建', array( 'key' => $key, 'type' => $type ) );

		do_action( 'gm_core_field_created', $key, $definitions[ $key ] );

		return self::get( $key ) ?? array();
	}

	/**
	 * 更新字段定义（**不允许改 Key**）。
	 *
	 * @param string              $key     字段 Key。
	 * @param array<string,mixed> $changes 变更项。
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function update( string $key, array $changes ) {
		$definition = self::get( $key );

		if ( null === $definition ) {
			return new \WP_Error( 'field_not_found', __( '字段不存在。', 'gm-product-core' ) );
		}

		if ( isset( $changes['key'] ) && strtolower( (string) $changes['key'] ) !== $key ) {
			return new \WP_Error(
				'field_key_immutable',
				__( '字段 Key 一经创建不可修改，值是按 Key 存储的；确需改 Key 必须走数据迁移。', 'gm-product-core' )
			);
		}

		if ( array_key_exists( 'label', $changes ) ) {
			$label = trim( (string) $changes['label'] );

			if ( '' === $label ) {
				return new \WP_Error( 'empty_label', __( '字段名称不能为空。', 'gm-product-core' ) );
			}

			$definition['label'] = $label;
		}

		if ( array_key_exists( 'type', $changes ) ) {
			$new_type = (string) $changes['type'];

			if ( ! in_array( $new_type, self::field_types(), true ) ) {
				return new \WP_Error( 'invalid_field_type', __( '不支持的字段类型。', 'gm-product-core' ) );
			}

			if ( $new_type !== $definition['type'] ) {
				// 不禁止，但要留痕：历史值可能不再符合新类型的校验规则。
				Logger::warning(
					'字段类型发生变更，历史值可能需要人工确认',
					array(
						'key'  => $key,
						'from' => $definition['type'],
						'to'   => $new_type,
					)
				);
			}

			$definition['type'] = $new_type;
		}

		if ( array_key_exists( 'unit', $changes ) ) {
			$definition['unit'] = sanitize_text_field( (string) $changes['unit'] );
		}

		if ( array_key_exists( 'description', $changes ) ) {
			$definition['description'] = sanitize_text_field( (string) $changes['description'] );
		}

		if ( array_key_exists( 'show_frontend', $changes ) ) {
			$definition['show_frontend'] = (bool) $changes['show_frontend'];
		}

		if ( array_key_exists( 'required', $changes ) ) {
			$definition['required'] = (bool) $changes['required'];
		}

		if ( array_key_exists( 'sort_order', $changes ) ) {
			$definition['sort_order'] = (int) $changes['sort_order'];
		}

		if ( array_key_exists( 'allowed_types', $changes ) ) {
			$definition['allowed_types'] = self::sanitize_template( (array) $changes['allowed_types'] );
		}

		if ( array_key_exists( 'options', $changes ) ) {
			$definition['options'] = self::sanitize_options( (array) $changes['options'] );
		}

		$definitions         = self::all();
		$definitions[ $key ] = $definition;

		update_option( self::OPTION, $definitions );
		self::flush();

		do_action( 'gm_core_field_updated', $key, $definition );

		return $definition;
	}

	/**
	 * 停用字段（保留定义与历史值）。
	 *
	 * @param string $key 字段 Key。
	 */
	public static function deactivate( string $key ): bool {
		return self::set_status( $key, 'inactive' );
	}

	/**
	 * 重新启用字段。
	 *
	 * @param string $key 字段 Key。
	 */
	public static function activate( string $key ): bool {
		return self::set_status( $key, 'active' );
	}

	/**
	 * 设置字段状态。
	 *
	 * @param string $key    字段 Key。
	 * @param string $status active|inactive。
	 */
	public static function set_status( string $key, string $status ): bool {
		$definition = self::get( $key );

		if ( null === $definition ) {
			return false;
		}

		$status = ( 'inactive' === $status ) ? 'inactive' : 'active';

		$definitions                   = self::all();
		$definitions[ $key ]['status'] = $status;

		update_option( self::OPTION, $definitions );
		self::flush();

		if ( 'inactive' === $status ) {
			Logger::info(
				'字段已停用（历史值保留）',
				array(
					'key'  => $key,
					'used' => self::usage_count( $key ),
				)
			);

			do_action( 'gm_core_field_deactivated', $key );

			return true;
		}

		do_action( 'gm_core_field_activated', $key );

		return true;
	}

	/**
	 * 删除字段定义。
	 *
	 * 被任何 Product Type 模板引用、或已有产品填过值，都拒绝删除。
	 *
	 * @param string $key 字段 Key。
	 * @return true|\WP_Error
	 */
	public static function delete( string $key ) {
		if ( null === self::get( $key ) ) {
			return new \WP_Error( 'field_not_found', __( '字段不存在。', 'gm-product-core' ) );
		}

		$types_using = self::types_using( $key );

		if ( $types_using ) {
			return new \WP_Error(
				'field_in_use',
				sprintf(
					/* translators: %s: 类型 Key 列表 */
					__( '该字段已被这些 Product Type 的模板引用：%s。请先从模板中移除，或改为停用。', 'gm-product-core' ),
					implode( ', ', $types_using )
				)
			);
		}

		$usage = self::usage_count( $key );

		if ( $usage > 0 ) {
			return new \WP_Error(
				'field_has_values',
				sprintf(
					/* translators: %d: 产品数量 */
					__( '已有 %d 个产品填写过该字段，禁止删除，请改为停用。', 'gm-product-core' ),
					$usage
				)
			);
		}

		$definitions = self::all();
		unset( $definitions[ $key ] );

		update_option( self::OPTION, $definitions );
		self::flush();

		Logger::info( '字段定义已删除', array( 'key' => $key ) );

		do_action( 'gm_core_field_deleted', $key );

		return true;
	}

	/**
	 * 引用了该字段的 Product Type。
	 *
	 * @param string $key 字段 Key。
	 * @return string[]
	 */
	public static function types_using( string $key ): array {
		$out = array();

		foreach ( ProductTypeRegistry::all() as $type_key => $type ) {
			if ( in_array( $key, $type['field_template'], true ) ) {
				$out[] = $type_key;
			}
		}

		return $out;
	}

	/**
	 * 有多少产品真的填过这个字段的值。
	 *
	 * @param string $key 字段 Key。
	 */
	public static function usage_count( string $key ): int {
		if ( '' === $key ) {
			return 0;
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
						'key'     => '_gm_product_field_values',
						'value'   => '"' . $key . '"',
						'compare' => 'LIKE',
					),
				),
			)
		);

		return (int) $query->post_count;
	}

	/**
	 * 下一个排序值。
	 */
	public static function next_sort_order(): int {
		$max = 0;

		foreach ( self::all() as $definition ) {
			$max = max( $max, (int) $definition['sort_order'] );
		}

		return $max + 10;
	}

	/**
	 * 清洗选项列表（用于 select）。
	 *
	 * @param array<int,mixed> $options 选项。
	 * @return string[]
	 */
	private static function sanitize_options( array $options ): array {
		$out = array();

		foreach ( $options as $option ) {
			if ( ! is_scalar( $option ) ) {
				continue;
			}

			$option = sanitize_text_field( (string) $option );

			if ( '' !== $option && ! in_array( $option, $out, true ) ) {
				$out[] = $option;
			}
		}

		return $out;
	}

	/**
	 * 规范化一条定义。
	 *
	 * @param string              $key  字段 Key。
	 * @param array<string,mixed> $item 原始记录。
	 * @return array<string,mixed>
	 */
	private static function normalize( string $key, array $item ): array {
		$type = (string) ( $item['type'] ?? 'text' );

		if ( ! in_array( $type, self::field_types(), true ) ) {
			$type = 'text';
		}

		return array(
			'key'           => $key,
			'label'         => (string) ( $item['label'] ?? $key ),
			'type'          => $type,
			'unit'          => (string) ( $item['unit'] ?? '' ),
			'description'   => (string) ( $item['description'] ?? '' ),
			'status'        => ( 'inactive' === ( $item['status'] ?? '' ) ) ? 'inactive' : 'active',
			'show_frontend' => (bool) ( $item['show_frontend'] ?? true ),
			'sort_order'    => (int) ( $item['sort_order'] ?? 0 ),
			'required'      => (bool) ( $item['required'] ?? false ),
			'allowed_types' => self::sanitize_template( (array) ( $item['allowed_types'] ?? array() ) ),
			'options'       => self::sanitize_options( (array) ( $item['options'] ?? array() ) ),
		);
	}
}
