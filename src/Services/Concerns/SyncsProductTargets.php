<?php
/**
 * 目标侧同步产品关联的公共逻辑。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services\Concerns;

use GMProductCore\Security\Sanitizer;
use GMProductCore\Services\RelationsService;

defined( 'ABSPATH' ) || exit;

/**
 * 让"从目标对象页面编辑关联产品"与"从产品页面编辑关联"落到同一份数据上。
 *
 * 双向双写（D1）的关键就在这：目标页面的勾选**不是**另存一份列表，
 * 而是调用 RelationsService 在产品侧建立/解除关系，目标侧索引由服务维护。
 *
 * 这样无论从哪一侧操作，`_gm_relations` 永远是唯一基准。
 */
trait SyncsProductTargets {

	/**
	 * 提交为准同步关联产品。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @param int[]  $product_ids   提交的产品 ID。
	 */
	protected function sync_product_targets( int $target_id, string $relation_type, array $product_ids ): void {
		$relations = new RelationsService();
		$submitted = Sanitizer::id_list( $product_ids );
		$current   = $relations->get_related_products( $target_id, $relation_type );

		foreach ( array_diff( $current, $submitted ) as $product_id ) {
			$relations->remove_relation( (int) $product_id, $target_id, $relation_type );
		}

		foreach ( array_diff( $submitted, $current ) as $product_id ) {
			$relations->add_relation( (int) $product_id, $target_id, $relation_type );
		}
	}

	/**
	 * 当前手动关联的产品 ID。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	protected function get_product_targets( int $target_id, string $relation_type ): array {
		return ( new RelationsService() )->get_related_products( $target_id, $relation_type );
	}
}
