<?php
/**
 * 关系统一存储层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Relations;

use GMProductCore\Security\Sanitizer;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 关系的**唯一**读写点。
 *
 * 布局（D1 双向双写）：
 * - 产品侧 `_gm_relations`：完整记录（relation_type / target_id / source / sort_order / status），
 *   这是"有哪些关联"的主数据；
 * - 目标侧 `_gm_{type}_product_targets`：只存产品 ID 列表，用于**反向编辑与反向查询**。
 *
 * 任何模块都不许直接写这两个 Meta；包括后台 Metabox 与 REST。
 */
final class RelationRepository {

	/**
	 * 产品侧关系 Meta。
	 */
	public const PRODUCT_META = '_gm_relations';

	/**
	 * 读取产品侧关系记录（已清洗）。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function get_product_relations( int $product_id ): array {
		if ( $product_id <= 0 ) {
			return array();
		}

		$raw = get_post_meta( $product_id, self::PRODUCT_META, true );

		if ( ! is_array( $raw ) ) {
			return array();
		}

		return Sanitizer::relations( $raw );
	}

	/**
	 * 写入产品侧关系记录。
	 *
	 * @param int                              $product_id 产品 ID。
	 * @param array<int,array<string,mixed>>   $relations  关系列表。
	 */
	public function save_product_relations( int $product_id, array $relations ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		$clean = Sanitizer::relations( $relations );

		update_post_meta( $product_id, self::PRODUCT_META, $clean );

		return true;
	}

	/**
	 * 目标侧：把产品加入某对象的关联产品列表。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @param int    $product_id    产品 ID。
	 */
	public function add_to_target( int $target_id, string $relation_type, int $product_id ): bool {
		$meta_key = RelationTypes::target_meta( $relation_type );

		if ( '' === $meta_key || $target_id <= 0 || $product_id <= 0 ) {
			return false;
		}

		$current = $this->get_target_products( $target_id, $relation_type );

		if ( in_array( $product_id, $current, true ) ) {
			return true;
		}

		$current[] = $product_id;

		return $this->set_target_products( $target_id, $relation_type, $current );
	}

	/**
	 * 目标侧：把产品从关联产品列表移除。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @param int    $product_id    产品 ID。
	 */
	public function remove_from_target( int $target_id, string $relation_type, int $product_id ): bool {
		$meta_key = RelationTypes::target_meta( $relation_type );

		if ( '' === $meta_key || $target_id <= 0 || $product_id <= 0 ) {
			return false;
		}

		$current = $this->get_target_products( $target_id, $relation_type );
		$next    = array_values( array_diff( $current, array( $product_id ) ) );

		if ( $next === $current ) {
			return true;
		}

		return $this->set_target_products( $target_id, $relation_type, $next );
	}

	/**
	 * 目标侧：整体写入关联产品列表。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @param int[]  $product_ids   产品 ID 列表。
	 */
	public function set_target_products( int $target_id, string $relation_type, array $product_ids ): bool {
		$meta_key = RelationTypes::target_meta( $relation_type );

		if ( '' === $meta_key || $target_id <= 0 ) {
			return false;
		}

		update_post_meta( $target_id, $meta_key, Sanitizer::id_list( $product_ids ) );

		return true;
	}

	/**
	 * 目标侧：读取关联产品 ID。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	public function get_target_products( int $target_id, string $relation_type ): array {
		$meta_key = RelationTypes::target_meta( $relation_type );

		if ( '' === $meta_key || $target_id <= 0 ) {
			return array();
		}

		$raw = get_post_meta( $target_id, $meta_key, true );

		return Sanitizer::id_list( is_array( $raw ) ? $raw : array() );
	}

	/**
	 * 按 Product Type 找出目标对象（动态匹配用）。
	 *
	 * @param string $relation_type 关系类型。
	 * @param string $type_key      Product Type Key。
	 * @param string $status        post_status，默认只取已发布。
	 * @return int[]
	 */
	public function find_targets_by_type_key( string $relation_type, string $type_key, string $status = 'publish' ): array {
		$spec = RelationTypes::spec( $relation_type );

		if ( null === $spec || '' === $type_key || '' === $spec['type_targets_meta'] ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'      => $spec['cpt'],
				'post_status'    => $status,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => $spec['type_targets_meta'],
						'value'   => '"' . $type_key . '"',
						'compare' => 'LIKE',
					),
				),
			)
		);

		return array_map( 'intval', (array) $query->posts );
	}

	/**
	 * 反向查询：哪些产品手动关联了某个目标对象。
	 *
	 * 用于目标侧没有缓存列表（datasheet）或缓存需要校验时的兜底。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	public function find_products_by_target( int $target_id, string $relation_type ): array {
		if ( $target_id <= 0 || '' === $relation_type ) {
			return array();
		}

		// 序列化后形如：s:9:"target_id";i:123;
		// 注意 LIKE 里的 `_` 是单字符通配符，必须转义，否则 target_id 会匹配 targetXid。
		$needle = function_exists( 'esc_like' )
			? esc_like( '"target_id";i:' . $target_id . ';' )
			: str_replace( '_', '\\_', '"target_id";i:' . $target_id . ';' );

		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => self::PRODUCT_META,
						'value'   => $needle,
						'compare' => 'LIKE',
					),
				),
			)
		);

		$ids = array_map( 'intval', (array) $query->posts );

		// 二次精确过滤：LIKE 只是粗筛，最终以真实数组内容为准。
		$out = array();

		foreach ( $ids as $product_id ) {
			foreach ( $this->get_product_relations( $product_id ) as $relation ) {
				if ( $relation_type !== $relation['relation_type'] ) {
					continue;
				}

				if ( $target_id === (int) $relation['target_id'] ) {
					$out[] = $product_id;
					break;
				}
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * 全站某类型的关系数量（巡检用）。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public function count_relations( string $relation_type ): int {
		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => self::PRODUCT_META,
						'value'   => '"relation_type";s:' . strlen( $relation_type ) . ':"' . $relation_type . '"',
						'compare' => 'LIKE',
					),
				),
			)
		);

		Logger::debug( '关系计数', array( 'type' => $relation_type, 'posts' => (int) $query->post_count ) );

		return (int) $query->post_count;
	}
}
