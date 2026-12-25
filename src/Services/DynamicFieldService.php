<?php
/**
 * 动态参数服务。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Fields\FieldDefinitionManager;
use GMProductCore\Fields\FieldValidator;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 动态参数系统的唯一入口：字段模板读取、校验、保存、前端标准化输出。
 *
 * **排序规则（D9）**：字段顺序以 **Product Type 的字段模板顺序为准**；
 * 字段定义里的 `sort_order` 只是字段库中的默认顺序，仅在"字段不在模板里"时使用。
 * 原因：同一个字段在不同类型的产品里可能需要出现在不同位置，只有模板能表达这件事。
 */
final class DynamicFieldService {

	/**
	 * 字段定义 Meta Key。
	 */
	public const VALUES_META = '_gm_product_field_values';

	/**
	 * 全部字段定义。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_field_definitions(): array {
		return FieldDefinitionManager::all();
	}

	/**
	 * 取某个 Product Type 的字段（按模板顺序）。
	 *
	 * @param string $type_key       类型 Key。
	 * @param bool   $include_inactive 是否包含已停用字段（切换类型/保留历史值时需要）。
	 * @return array<string,array<string,mixed>>
	 */
	public function get_fields_by_type( string $type_key, bool $include_inactive = false ): array {
		$template    = ProductTypeRegistry::template( $type_key );
		$definitions = FieldDefinitionManager::all();
		$out         = array();

		foreach ( $template as $field_key ) {
			$definition = $definitions[ $field_key ] ?? null;

			// 模板引用了不存在的字段：跳过但留痕，不静默产生空控件。
			if ( null === $definition ) {
				Logger::warning(
					'字段模板引用了不存在的字段定义',
					array(
						'type'  => $type_key,
						'field' => $field_key,
					)
				);
				continue;
			}

			if ( ! $include_inactive && 'active' !== $definition['status'] ) {
				continue;
			}

			$out[ $field_key ] = $definition;
		}

		return $out;
	}

	/**
	 * 校验一组提交值。
	 *
	 * @param string              $type_key 类型 Key。
	 * @param array<string,mixed> $values   `[field_key => raw_value]`。
	 * @return array<string,string> 错误信息，键为字段 Key；空数组表示通过。
	 */
	public function validate_field_values( string $type_key, array $values ): array {
		$errors = array();

		if ( ! ProductTypeRegistry::exists( $type_key ) ) {
			$errors['_type'] = __( 'Product Type 不存在或已被删除。', 'gm-product-core' );

			return $errors;
		}

		if ( ! ProductTypeRegistry::is_active( $type_key ) ) {
			$errors['_type'] = __( '该 Product Type 已停用，不能再用于新产品。', 'gm-product-core' );
		}

		foreach ( $this->get_fields_by_type( $type_key ) as $field_key => $definition ) {
			$raw    = $values[ $field_key ] ?? '';
			$error  = FieldValidator::validate( $definition, $raw );

			if ( null !== $error ) {
				$errors[ $field_key ] = $error;
			}
		}

		return $errors;
	}

	/**
	 * 保存产品的动态参数值。
	 *
	 * 合并语义（关键）：
	 * - 提交了的模板字段：有值则写入，空值则删除该项；
	 * - 提交了但不在当前模板里的键：**忽略**（不允许产品编辑顺手造字段）；
	 * - 存储里存在、但不在当前模板里的键（旧类型的值）：**原样保留**。
	 *   这是"切换 Product Type 不丢历史值"的落地点。
	 *
	 * @param int                 $product_id 产品 ID。
	 * @param array<string,mixed> $values     `[field_key => raw_value]`。
	 * @param string              $type_key   目标类型；空串表示读产品当前类型的 Meta。
	 *                                        （新建产品首次保存时，类型还没落库，必须显式传入）
	 */
	public function save_field_values( int $product_id, array $values, string $type_key = '' ): bool {
		$product = get_post( $product_id );

		if ( ! $product instanceof \WP_Post || 'gm_product' !== $product->post_type ) {
			Logger::error( '为非产品对象保存动态参数', array( 'id' => $product_id ) );

			return false;
		}

		$type_key = '' !== $type_key ? $type_key : (string) get_post_meta( $product_id, '_gm_product_type', true );

		if ( '' === $type_key ) {
			Logger::warning( '产品没有 Product Type，跳过动态参数保存', array( 'id' => $product_id ) );

			return false;
		}

		$fields   = $this->get_fields_by_type( $type_key );
		$stored   = $this->get_field_values( $product_id );
		$changed  = false;

		foreach ( $values as $field_key => $raw ) {
			$field_key = (string) $field_key;

			if ( ! isset( $fields[ $field_key ] ) ) {
				continue;
			}

			$definition = $fields[ $field_key ];
			$type       = (string) ( $definition['type'] ?? 'text' );

			if ( 'boolean' === $type ) {
				$value = FieldValidator::to_string( $raw );
				$value = in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true ) ? '1' : '0';

				if ( ( $stored[ $field_key ]['value'] ?? null ) !== $value ) {
					$stored[ $field_key ] = array(
						'value' => $value,
						'unit'  => '',
					);
					$changed = true;
				}

				continue;
			}

			$value = FieldValidator::to_string( $raw );

			if ( '' === $value ) {
				if ( isset( $stored[ $field_key ] ) ) {
					unset( $stored[ $field_key ] );
					$changed = true;
				}

				continue;
			}

			$unit = (string) ( $definition['unit'] ?? '' );

			if ( ( $stored[ $field_key ]['value'] ?? null ) !== $value || ( $stored[ $field_key ]['unit'] ?? null ) !== $unit ) {
				$stored[ $field_key ] = array(
					'value' => $value,
					'unit'  => $unit,
				);
				$changed = true;
			}
		}

		if ( ! $changed ) {
			return true;
		}

		update_post_meta( $product_id, self::VALUES_META, $stored );

		/**
		 * 产品动态参数已保存。
		 *
		 * @param int   $product_id 产品 ID。
		 * @param array $stored     保存后的完整参数值。
		 * @param array $values     本次提交的原始值。
		 */
		do_action( 'gm_core_product_fields_saved', $product_id, $stored, $values );

		return true;
	}

	/**
	 * 读取产品的全部动态参数值（含旧类型留下的）。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<string,array{value:string,unit:string}>
	 */
	public function get_field_values( int $product_id ): array {
		$raw = get_post_meta( $product_id, self::VALUES_META, true );

		if ( ! is_array( $raw ) ) {
			return array();
		}

		$out = array();

		foreach ( $raw as $field_key => $item ) {
			$field_key = (string) $field_key;

			if ( ! is_array( $item ) ) {
				continue;
			}

			$value = FieldValidator::to_string( $item['value'] ?? '' );

			if ( '' === $value ) {
				continue;
			}

			$out[ $field_key ] = array(
				'value' => $value,
				'unit'  => (string) ( $item['unit'] ?? '' ),
			);
		}

		return $out;
	}

	/**
	 * 前端展示用的标准化参数列表。
	 *
	 * 输出规则（与《任务拆解》B03 验收一致）：
	 * - 字段停用 → 不显示；
	 * - show_frontend 关闭 → 不显示；
	 * - 值为空 → 不显示；
	 * - 其余按模板顺序输出 Label / Value / Unit。
	 *
	 * 模板只读这个结果，**不直接解析原始 Meta**。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<int,array{key:string,label:string,value:string,unit:string,sort_order:int}>
	 */
	public function get_frontend_specs( int $product_id ): array {
		$type_key = (string) get_post_meta( $product_id, '_gm_product_type', true );

		if ( '' === $type_key ) {
			return array();
		}

		$fields = $this->get_fields_by_type( $type_key );
		$values = $this->get_field_values( $product_id );
		$specs  = array();
		$order  = 0;

		foreach ( $fields as $field_key => $definition ) {
			if ( empty( $definition['show_frontend'] ) ) {
				continue;
			}

			if ( ! isset( $values[ $field_key ] ) ) {
				continue;
			}

			$order += 10;

			$specs[] = array(
				'key'        => $field_key,
				'label'      => (string) $definition['label'],
				'value'      => $values[ $field_key ]['value'],
				'unit'       => $values[ $field_key ]['unit'],
				'sort_order' => $order,
			);
		}

		/**
		 * 过滤前端参数列表。
		 *
		 * @param array $specs      参数列表。
		 * @param int   $product_id 产品 ID。
		 */
		return apply_filters( 'gm_product_frontend_specs', $specs, $product_id );
	}

	/**
	 * 对比两个类型的字段模板。
	 *
	 * @param string $from_type 原类型 Key。
	 * @param string $to_type   目标类型 Key。
	 * @return array{shared:string[],added:string[],removed:string[]}
	 */
	public function compare_templates( string $from_type, string $to_type ): array {
		$from = ProductTypeRegistry::template( $from_type );
		$to   = ProductTypeRegistry::template( $to_type );

		return array(
			'shared'  => array_values( array_intersect( $to, $from ) ),
			'added'   => array_values( array_diff( $to, $from ) ),
			'removed' => array_values( array_diff( $from, $to ) ),
		);
	}
}
