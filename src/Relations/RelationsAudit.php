<?php
/**
 * 关系一致性巡检与重建。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Relations;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 巡检 D1「双向双写」是否漂移，并提供修复/重建。
 *
 * 为什么需要它：双写的代价就是可能不一致（某次写入失败、直接从数据库改过数据、
 * 旧版本 bug）。没有巡检，双写就是定时炸弹。
 *
 * **以产品侧 `_gm_relations` 为基准**：它是完整记录（有来源、排序、状态），
 * 目标侧的 `_gm_*_product_targets` 只是索引。
 */
final class RelationsAudit {

	/**
	 * 存储层。
	 */
	private RelationRepository $repo;

	/**
	 * 构造。
	 *
	 * @param RelationRepository|null $repo 存储层。
	 */
	public function __construct( ?RelationRepository $repo = null ) {
		$this->repo = $repo ?? new RelationRepository();
	}

	/**
	 * 检查漂移。
	 *
	 * @param string $relation_type 只检查某一类型；空串表示全部有目标侧的类型。
	 * @return array{checked:int,mismatches:array<int,array<string,mixed>>,ok:bool}
	 */
	public function audit( string $relation_type = '' ): array {
		$types      = $this->types_to_check( $relation_type );
		$mismatches = array();
		$checked    = 0;
		$products   = $this->all_product_ids();

		foreach ( $types as $type ) {
			// 1) 产品侧有、目标侧没有。
			foreach ( $products as $product_id ) {
				foreach ( $this->repo->get_product_relations( $product_id ) as $relation ) {
					if ( $type !== $relation['relation_type'] ) {
						continue;
					}

					++$checked;

					$target_id = (int) $relation['target_id'];
					$targets   = $this->repo->get_target_products( $target_id, $type );

					if ( ! in_array( $product_id, $targets, true ) ) {
						$mismatches[] = array(
							'product_id'    => $product_id,
							'target_id'     => $target_id,
							'relation_type' => $type,
							'problem'       => 'missing_target_side',
						);
					}
				}
			}

			// 2) 目标侧有、产品侧没有。
			foreach ( $this->all_target_ids( $type ) as $target_id ) {
				foreach ( $this->repo->get_target_products( $target_id, $type ) as $product_id ) {
					++$checked;

					if ( ! $this->product_has_relation( $product_id, $target_id, $type ) ) {
						$mismatches[] = array(
							'product_id'    => $product_id,
							'target_id'     => $target_id,
							'relation_type' => $type,
							'problem'       => 'missing_product_side',
						);
					}
				}
			}
		}

		return array(
			'checked'    => $checked,
			'mismatches' => $mismatches,
			'ok'         => empty( $mismatches ),
		);
	}

	/**
	 * 修复巡检发现的问题。
	 *
	 * @param string $relation_type 只修某一类型；空串表示全部。
	 * @return array{repaired:int,remaining:int}
	 */
	public function repair( string $relation_type = '' ): array {
		$report   = $this->audit( $relation_type );
		$repaired = 0;

		foreach ( $report['mismatches'] as $mismatch ) {
			$product_id = (int) $mismatch['product_id'];
			$target_id  = (int) $mismatch['target_id'];
			$type       = (string) $mismatch['relation_type'];

			if ( 'missing_target_side' === $mismatch['problem'] ) {
				$this->repo->add_to_target( $target_id, $type, $product_id );
				++$repaired;
				continue;
			}

			// 目标侧多出来的记录：补到产品侧（产品已删除的跳过，由 rebuild 清理）。
			$relations = $this->repo->get_product_relations( $product_id );

			if ( $this->product_has_relation( $product_id, $target_id, $type ) ) {
				continue;
			}

			$relations[] = array(
				'relation_type' => $type,
				'target_id'     => $target_id,
				'source'        => 'manual',
				'sort_order'    => $this->next_order( $relations, $type ),
				'status'        => 'active',
			);

			$this->repo->save_product_relations( $product_id, $relations );
			++$repaired;
		}

		if ( $repaired > 0 ) {
			Logger::warning(
				'关系一致性已修复',
				array(
					'repaired' => $repaired,
					'type'     => '' === $relation_type ? 'all' : $relation_type,
				)
			);
		}

		$after = $this->audit( $relation_type );

		return array(
			'repaired'  => $repaired,
			'remaining' => count( $after['mismatches'] ),
		);
	}

	/**
	 * 以产品侧为基准重建目标侧索引。
	 *
	 * @param string $relation_type 关系类型。
	 * @return array{changed:int}
	 */
	public function rebuild_target_side( string $relation_type ): array {
		if ( '' === RelationTypes::target_meta( $relation_type ) ) {
			return array( 'changed' => 0 );
		}

		$changed  = 0;
		$products = $this->all_product_ids();

		foreach ( $this->all_target_ids( $relation_type ) as $target_id ) {
			$expected = array();

			foreach ( $products as $product_id ) {
				if ( $this->product_has_relation( $product_id, $target_id, $relation_type ) ) {
					$expected[] = $product_id;
				}
			}

			$current = $this->repo->get_target_products( $target_id, $relation_type );

			if ( $current !== $expected ) {
				$this->repo->set_target_products( $target_id, $relation_type, $expected );
				++$changed;
			}
		}

		return array( 'changed' => $changed );
	}

	// ── 内部 ─────────────────────────────────────────────

	/**
	 * 需要检查的类型。
	 *
	 * @param string $relation_type 指定类型。
	 * @return string[]
	 */
	private function types_to_check( string $relation_type ): array {
		if ( '' !== $relation_type ) {
			return RelationTypes::exists( $relation_type ) ? array( $relation_type ) : array();
		}

		$out = array();

		foreach ( RelationTypes::keys() as $type ) {
			if ( '' !== RelationTypes::target_meta( $type ) ) {
				$out[] = $type;
			}
		}

		return $out;
	}

	/**
	 * 全部产品 ID（含草稿）。
	 *
	 * @return int[]
	 */
	private function all_product_ids(): array {
		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		return array_map( 'intval', (array) $query->posts );
	}

	/**
	 * 某类型的全部目标对象 ID（含草稿，避免漏检）。
	 *
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	private function all_target_ids( string $relation_type ): array {
		$spec = RelationTypes::spec( $relation_type );

		if ( null === $spec || '' === $spec['target_meta'] ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'      => $spec['cpt'],
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		return array_map( 'intval', (array) $query->posts );
	}

	/**
	 * 产品侧是否存在这条关系。
	 *
	 * @param int    $product_id 产品 ID。
	 * @param int    $target_id  目标 ID。
	 * @param string $type       关系类型。
	 */
	private function product_has_relation( int $product_id, int $target_id, string $type ): bool {
		foreach ( $this->repo->get_product_relations( $product_id ) as $relation ) {
			if ( $type === $relation['relation_type'] && $target_id === (int) $relation['target_id'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * 下一个排序值。
	 *
	 * @param array<int,array<string,mixed>> $relations 现有关系。
	 * @param string                         $type      关系类型。
	 */
	private function next_order( array $relations, string $type ): int {
		$max = 0;

		foreach ( $relations as $relation ) {
			if ( $type === $relation['relation_type'] ) {
				$max = max( $max, (int) $relation['sort_order'] );
			}
		}

		return $max + 10;
	}
}
