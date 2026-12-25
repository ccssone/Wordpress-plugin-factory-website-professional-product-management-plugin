<?php
/**
 * Product Type 业务规则：切换、可用性、使用情况。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Fields\FieldDefinitionManager;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Repositories\ProductRepository;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Product Type 的**业务层**（注册表只管存取，这里管规则）。
 *
 * 核心规则：**切换类型不得静默丢数据**。
 * - 新旧类型共有的字段：值继续显示；
 * - 新类型新增的字段：等待填写；
 * - 旧类型独有的字段：值**保留在 Meta 里**，只是不再出现在该产品的参数模板中；
 * - 存在"将要隐藏但有值"的字段时，必须由管理员确认后才允许切换。
 */
final class ProductTypeService {

	/**
	 * 产品仓储。
	 */
	private ProductRepository $products;

	/**
	 * 动态参数服务。
	 */
	private DynamicFieldService $fields;

	/**
	 * 构造。
	 *
	 * @param ProductRepository|null   $products 产品仓储。
	 * @param DynamicFieldService|null $fields   动态参数服务。
	 */
	public function __construct( ?ProductRepository $products = null, ?DynamicFieldService $fields = null ) {
		$this->products = $products ?? new ProductRepository();
		$this->fields   = $fields ?? new DynamicFieldService();
	}

	/**
	 * 可用于新产品选择的类型。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function selectable_types(): array {
		return ProductTypeRegistry::active();
	}

	/**
	 * 取产品当前类型 Key。
	 *
	 * @param int $product_id 产品 ID。
	 */
	public function current_type( int $product_id ): string {
		return (string) $this->products->get_meta( $product_id, '_gm_product_type', '' );
	}

	/**
	 * 切换类型的**预演**：不写任何数据，只告诉管理员会发生什么。
	 *
	 * @param int    $product_id 产品 ID。
	 * @param string $new_type   目标类型 Key。
	 * @return array<string,mixed>|\WP_Error
	 */
	public function preview_switch( int $product_id, string $new_type ) {
		$product = $this->products->find( $product_id );

		if ( null === $product ) {
			return new \WP_Error( 'product_not_found', __( '产品不存在或类型不匹配。', 'gm-product-core' ) );
		}

		if ( ! ProductTypeRegistry::exists( $new_type ) ) {
			return new \WP_Error( 'type_not_found', __( '目标 Product Type 不存在。', 'gm-product-core' ) );
		}

		if ( ! ProductTypeRegistry::is_active( $new_type ) ) {
			return new \WP_Error( 'type_inactive', __( '目标 Product Type 已停用。', 'gm-product-core' ) );
		}

		$from_type = $this->current_type( $product_id );

		if ( $from_type === $new_type ) {
			return array(
				'product_id'            => $product_id,
				'from'                  => $from_type,
				'to'                    => $new_type,
				'shared'                => array(),
				'added'                 => array(),
				'removed'               => array(),
				'removed_with_values'   => array(),
				'requires_confirmation' => false,
				'warnings'              => array(),
				'noop'                  => true,
			);
		}

		// 产品还没有类型（首次赋值）：没有任何"将要隐藏"的字段。
		$diff = '' === $from_type
			? array(
				'shared'  => array(),
				'added'   => ProductTypeRegistry::template( $new_type ),
				'removed' => array(),
			)
			: $this->fields->compare_templates( $from_type, $new_type );

		$definitions = FieldDefinitionManager::all();
		$values      = $this->fields->get_field_values( $product_id );

		$removed_with_values = array();

		foreach ( $diff['removed'] as $field_key ) {
			if ( ! isset( $values[ $field_key ] ) ) {
				continue;
			}

			$removed_with_values[ $field_key ] = array(
				'label' => (string) ( $definitions[ $field_key ]['label'] ?? $field_key ),
				'value' => $values[ $field_key ]['value'],
				'unit'  => $values[ $field_key ]['unit'],
			);
		}

		$warnings = array();

		if ( $removed_with_values ) {
			$warnings[] = sprintf(
				/* translators: %d: 字段数量 */
				__( '有 %d 个字段的值将继续保留在数据库中，但不再显示在该产品的参数模板里。', 'gm-product-core' ),
				count( $removed_with_values )
			);
		}

		$from_label = '' === $from_type
			? __( '（未设置）', 'gm-product-core' )
			: (string) ( ProductTypeRegistry::get( $from_type )['label'] ?? $from_type );

		$to_label = (string) ( ProductTypeRegistry::get( $new_type )['label'] ?? $new_type );

		/**
		 * 过滤类型切换预演结果。
		 *
		 * @param array  $preview    预演结果。
		 * @param int    $product_id 产品 ID。
		 * @param string $new_type   目标类型。
		 */
		return apply_filters(
			'gm_core_product_type_switch_preview',
			array(
				'product_id'            => $product_id,
				'from'                  => $from_type,
				'from_label'            => $from_label,
				'to'                    => $new_type,
				'to_label'              => $to_label,
				'shared'                => $diff['shared'],
				'added'                 => $diff['added'],
				'removed'               => $diff['removed'],
				'removed_with_values'   => $removed_with_values,
				'requires_confirmation' => ! empty( $removed_with_values ),
				'warnings'              => $warnings,
				'noop'                  => false,
			),
			$product_id,
			$new_type
		);
	}

	/**
	 * 执行切换。
	 *
	 * @param int    $product_id 产品 ID。
	 * @param string $new_type   目标类型 Key。
	 * @param bool   $confirmed  管理员是否已确认（有值字段将被隐藏时必须为 true）。
	 * @return true|\WP_Error
	 */
	public function switch_type( int $product_id, string $new_type, bool $confirmed = false ) {
		$preview = $this->preview_switch( $product_id, $new_type );

		if ( is_wp_error( $preview ) ) {
			return $preview;
		}

		if ( ! empty( $preview['noop'] ) ) {
			return true;
		}

		if ( ! empty( $preview['requires_confirmation'] ) && ! $confirmed ) {
			return new \WP_Error(
				'confirmation_required',
				__( '切换到该 Product Type 会使部分已填参数不再显示，需要管理员确认后才能继续。', 'gm-product-core' ),
				$preview
			);
		}

		update_post_meta( $product_id, '_gm_product_type', $new_type );

		// 产品类型变了，它命中哪些证书/FAQ 也随之变化。
		( new RelationsService() )->clear_cache();

		Logger::info(
			'产品 Product Type 已切换',
			array(
				'product_id' => $product_id,
				'from'       => $preview['from'],
				'to'         => $new_type,
				'hidden'     => array_keys( $preview['removed_with_values'] ),
			)
		);

		/**
		 * 产品类型切换完成。
		 *
		 * @param int    $product_id 产品 ID。
		 * @param string $from_type  原类型。
		 * @param string $to_type    新类型。
		 * @param array  $preview    预演结果。
		 */
		do_action( 'gm_core_product_type_switched', $product_id, $preview['from'], $new_type, $preview );

		return true;
	}

	/**
	 * 某类型的字段使用情况摘要（供类型管理页展示）。
	 *
	 * @param string $type_key 类型 Key。
	 * @return array{products:int,fields:int,missing_fields:string[]}
	 */
	public function usage_summary( string $type_key ): array {
		$definitions = FieldDefinitionManager::all();
		$template    = ProductTypeRegistry::template( $type_key );
		$missing     = array();

		foreach ( $template as $field_key ) {
			if ( ! isset( $definitions[ $field_key ] ) ) {
				$missing[] = $field_key;
			}
		}

		return array(
			'products'       => ProductTypeRegistry::product_count( $type_key ),
			'fields'         => count( $template ),
			'missing_fields' => $missing,
		);
	}
}
