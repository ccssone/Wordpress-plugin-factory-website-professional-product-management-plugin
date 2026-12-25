<?php
/**
 * 关系服务契约。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

defined( 'ABSPATH' ) || exit;

/**
 * 关系服务的公开契约（见 docs/CONTRACT.md §5）。
 *
 * 其它模块只应依赖这个接口，不依赖具体实现；
 * 未来若把关系迁到专用表（{$wpdb->prefix}gm_relations），只需换实现。
 */
interface RelationsServiceInterface {

	/**
	 * 建立关联。
	 *
	 * @param int                 $source_id     产品 ID。
	 * @param int                 $target_id     目标对象 ID。
	 * @param string              $relation_type 关系类型。
	 * @param array<string,mixed> $args          source / sort_order / status。
	 */
	public function add_relation( int $source_id, int $target_id, string $relation_type, array $args = array() ): bool;

	/**
	 * 解除关联。
	 *
	 * @param int    $source_id     产品 ID。
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 */
	public function remove_relation( int $source_id, int $target_id, string $relation_type ): bool;

	/**
	 * 读取产品侧关联记录（原始，不含动态匹配）。
	 *
	 * @param int                 $source_id     产品 ID。
	 * @param string              $relation_type 关系类型；空串表示全部。
	 * @param array<string,mixed> $args          过滤参数。
	 * @return array<int,array<string,mixed>>
	 */
	public function get_relations( int $source_id, string $relation_type = '', array $args = array() ): array;

	/**
	 * 反向查询：某对象关联了哪些产品。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	public function get_related_products( int $target_id, string $relation_type ): array;

	/**
	 * 生效关联（手动 + Product Type 动态匹配，已去重、已过滤未发布）。
	 *
	 * @param int    $product_id    产品 ID。
	 * @param string $relation_type 关系类型。
	 * @return array<int,array<string,mixed>>
	 */
	public function get_effective_relations( int $product_id, string $relation_type ): array;

	/**
	 * 同步某类型的手动关联顺序。
	 *
	 * @param int    $source_id     产品 ID。
	 * @param string $relation_type 关系类型。
	 * @param int[]  $ordered_ids   目标对象 ID 的新顺序。
	 */
	public function sync_relation_order( int $source_id, string $relation_type, array $ordered_ids ): bool;
}
