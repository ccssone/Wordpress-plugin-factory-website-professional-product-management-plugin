<?php
/**
 * 关系服务。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Relations\RelationRepository;
use GMProductCore\Relations\RelationTypes;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 全部内容关联的唯一入口（D1：双向双写 + 巡检）。
 *
 * 三类关系行为：
 * 1. **手动关联**（manual）：产品侧 `_gm_relations` + 目标侧 `_gm_*_product_targets` 双写；
 * 2. **动态匹配**（product_type）：只对 certificate / faq 生效，**查询时计算，绝不写进产品侧**；
 * 3. **规格书**（datasheet）：目标是一份附件，只存产品侧。
 *
 * 铁律：任何地方都不许绕过本服务写 `_gm_relations` 或 `_gm_*_product_targets`。
 */
final class RelationsService implements RelationsServiceInterface {

	/**
	 * 存储层。
	 */
	private RelationRepository $repo;

	/**
	 * 生效关联的请求内缓存。
	 *
	 * @var array<string,array<int,array<string,mixed>>>
	 */
	private static array $effective_cache = array();

	/**
	 * 构造。
	 *
	 * @param RelationRepository|null $repo 存储层。
	 */
	public function __construct( ?RelationRepository $repo = null ) {
		$this->repo = $repo ?? new RelationRepository();
	}

	/**
	 * 清空请求内缓存（任何写操作后必须调用）。
	 */
	public function clear_cache(): void {
		self::$effective_cache = array();
	}

	// ── 写入 ─────────────────────────────────────────────

	/**
	 * 建立关联。
	 *
	 * 幂等：已存在时返回 true，并按 $args['sort_order'] 更新顺序（若提供）。
	 *
	 * @param int                 $source_id     产品 ID。
	 * @param int                 $target_id     目标对象 ID。
	 * @param string              $relation_type 关系类型。
	 * @param array<string,mixed> $args          source / sort_order / status。
	 */
	public function add_relation( int $source_id, int $target_id, string $relation_type, array $args = array() ): bool {
		$error = $this->validate( $source_id, $target_id, $relation_type );

		if ( null !== $error ) {
			Logger::warning(
				'关联建立被拒绝',
				array(
					'product' => $source_id,
					'target'  => $target_id,
					'type'    => $relation_type,
					'reason'  => $error->get_error_code(),
				)
			);

			return false;
		}

		$relations = $this->repo->get_product_relations( $source_id );
		$source    = (string) ( $args['source'] ?? 'manual' );
		$status    = (string) ( $args['status'] ?? 'active' );

		$existing_index = null;

		foreach ( $relations as $index => $relation ) {
			if ( $relation_type === $relation['relation_type'] && $target_id === (int) $relation['target_id'] ) {
				$existing_index = $index;
				break;
			}
		}

		if ( null !== $existing_index ) {
			if ( array_key_exists( 'sort_order', $args ) ) {
				$relations[ $existing_index ]['sort_order'] = (int) $args['sort_order'];
				$this->repo->save_product_relations( $source_id, $relations );
			}

			return true;
		}

		$relations[] = array(
			'relation_type' => $relation_type,
			'target_id'     => $target_id,
			'source'        => in_array( $source, array( 'manual', 'product_type', 'system' ), true ) ? $source : 'manual',
			'sort_order'    => (int) ( $args['sort_order'] ?? $this->next_sort_order( $relations, $relation_type ) ),
			'status'        => ( 'archived' === $status ) ? 'archived' : 'active',
		);

		$this->repo->save_product_relations( $source_id, $relations );

		// 目标侧缓存（datasheet 没有目标侧）。
		$this->repo->add_to_target( $target_id, $relation_type, $source_id );

		$this->clear_cache();

		Logger::info(
			'已建立关联',
			array(
				'product' => $source_id,
				'target'  => $target_id,
				'type'    => $relation_type,
			)
		);

		/**
		 * 关联已建立。
		 *
		 * @param int    $source_id     产品 ID。
		 * @param int    $target_id     目标对象 ID。
		 * @param string $relation_type 关系类型。
		 */
		do_action( 'gm_core_relation_added', $source_id, $target_id, $relation_type );

		return true;
	}

	/**
	 * 解除关联。
	 *
	 * @param int    $source_id     产品 ID。
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 */
	public function remove_relation( int $source_id, int $target_id, string $relation_type ): bool {
		if ( $source_id <= 0 || $target_id <= 0 || ! RelationTypes::exists( $relation_type ) ) {
			return false;
		}

		$relations = $this->repo->get_product_relations( $source_id );
		$kept      = array();
		$found     = false;

		foreach ( $relations as $relation ) {
			if ( $relation_type === $relation['relation_type'] && $target_id === (int) $relation['target_id'] ) {
				$found = true;
				continue;
			}

			$kept[] = $relation;
		}

		if ( ! $found ) {
			return false;
		}

		$this->repo->save_product_relations( $source_id, $kept );
		$this->repo->remove_from_target( $target_id, $relation_type, $source_id );

		$this->clear_cache();

		Logger::info(
			'已解除关联',
			array(
				'product' => $source_id,
				'target'  => $target_id,
				'type'    => $relation_type,
			)
		);

		do_action( 'gm_core_relation_removed', $source_id, $target_id, $relation_type );

		return true;
	}

	/**
	 * 同步某类型手动关联的顺序。
	 *
	 * 未出现在 $ordered_ids 里的关联保存到末尾，保持其原有相对顺序。
	 *
	 * @param int    $source_id     产品 ID。
	 * @param string $relation_type 关系类型。
	 * @param int[]  $ordered_ids   目标对象 ID 新顺序。
	 */
	public function sync_relation_order( int $source_id, string $relation_type, array $ordered_ids ): bool {
		if ( $source_id <= 0 || ! RelationTypes::exists( $relation_type ) ) {
			return false;
		}

		$relations = $this->repo->get_product_relations( $source_id );
		$positions = array();

		foreach ( array_values( $ordered_ids ) as $position => $target_id ) {
			$positions[ (int) $target_id ] = $position;
		}

		// 先收集本类型的下标，按给定位置排序。
		$indexes = array();

		foreach ( $relations as $index => $relation ) {
			if ( $relation_type === $relation['relation_type'] ) {
				$indexes[] = $index;
			}
		}

		usort(
			$indexes,
			static function ( $a, $b ) use ( $relations, $positions ) {
				$pos_a = $positions[ (int) $relations[ $a ]['target_id'] ] ?? PHP_INT_MAX;
				$pos_b = $positions[ (int) $relations[ $b ]['target_id'] ] ?? PHP_INT_MAX;

				return $pos_a <=> $pos_b;
			}
		);

		$order = 0;

		foreach ( $indexes as $index ) {
			$order                                  += 10;
			$relations[ $index ]['sort_order']       = $order;
		}

		$this->repo->save_product_relations( $source_id, $relations );
		$this->clear_cache();

		do_action( 'gm_core_relation_order_synced', $source_id, $relation_type, $ordered_ids );

		return true;
	}

	// ── 读取 ─────────────────────────────────────────────

	/**
	 * 读取产品侧关联记录。
	 *
	 * @param int                 $source_id     产品 ID。
	 * @param string              $relation_type 关系类型；空串表示全部。
	 * @param array<string,mixed> $args          include_archived / status。
	 * @return array<int,array<string,mixed>>
	 */
	public function get_relations( int $source_id, string $relation_type = '', array $args = array() ): array {
		$relations = $this->repo->get_product_relations( $source_id );
		$include_archived = ! empty( $args['include_archived'] );
		$only_archived    = isset( $args['status'] ) && 'archived' === $args['status'];

		$out = array();

		foreach ( $relations as $relation ) {
			if ( '' !== $relation_type && $relation_type !== $relation['relation_type'] ) {
				continue;
			}

			if ( ! $include_archived ) {
				if ( $only_archived ) {
					if ( 'archived' !== $relation['status'] ) {
						continue;
					}
				} elseif ( 'active' !== $relation['status'] ) {
					continue;
				}
			}

			$out[] = $relation;
		}

		usort(
			$out,
			static fn( $a, $b ) => (int) $a['sort_order'] <=> (int) $b['sort_order']
		);

		return $out;
	}

	/**
	 * 产品是否已有关联。
	 *
	 * @param int    $source_id     产品 ID。
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 */
	public function has_relation( int $source_id, int $target_id, string $relation_type ): bool {
		foreach ( $this->repo->get_product_relations( $source_id ) as $relation ) {
			if ( $relation_type === $relation['relation_type'] && $target_id === (int) $relation['target_id'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * 反向查询：某对象关联了哪些产品。
	 *
	 * 优先读目标侧缓存；没有缓存（datasheet）或缓存为空时回退到产品侧反查。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	public function get_related_products( int $target_id, string $relation_type ): array {
		if ( $target_id <= 0 || ! RelationTypes::exists( $relation_type ) ) {
			return array();
		}

		$cached = $this->repo->get_target_products( $target_id, $relation_type );
		$ids    = $cached ?: $this->repo->find_products_by_target( $target_id, $relation_type );

		// 过滤掉已删除或已不是产品的 ID。
		$valid = array();

		foreach ( $ids as $product_id ) {
			$post = get_post( $product_id );

			if ( $post instanceof \WP_Post && 'gm_product' === $post->post_type ) {
				$valid[] = (int) $product_id;
			}
		}

		return array_values( array_unique( $valid ) );
	}

	/**
	 * 生效关联：手动 + 动态匹配，去重、过滤未发布、排序。
	 *
	 * @param int    $product_id    产品 ID。
	 * @param string $relation_type 关系类型。
	 * @return array<int,array<string,mixed>> 每项含 target_id / relation_type / source / sort_order / post。
	 */
	public function get_effective_relations( int $product_id, string $relation_type ): array {
		$cache_key = $product_id . ':' . $relation_type;

		if ( isset( self::$effective_cache[ $cache_key ] ) ) {
			return self::$effective_cache[ $cache_key ];
		}

		$spec = RelationTypes::spec( $relation_type );

		if ( null === $spec || $product_id <= 0 ) {
			return array();
		}

		$manual      = $this->get_relations( $product_id, $relation_type );
		$manual_ids  = array_map( static fn( $relation ) => (int) $relation['target_id'], $manual );
		$dynamic_ids = array();

		if ( $spec['dynamic'] ) {
			$type_key = (string) get_post_meta( $product_id, '_gm_product_type', true );

			if ( '' !== $type_key ) {
				$candidates  = $this->repo->find_targets_by_type_key( $relation_type, $type_key );
				$dynamic_ids = array_values( array_diff( $candidates, $manual_ids ) );
			}
		}

		$all_ids = array_values( array_unique( array_merge( $manual_ids, $dynamic_ids ) ) );

		if ( ! $all_ids ) {
			self::$effective_cache[ $cache_key ] = array();

			return array();
		}

		// 一次批量取回，避免每个关联各查一次（防 N+1）。
		$posts = get_posts(
			array(
				'post_type'      => $spec['cpt'],
				'post_status'    => 'publish',
				'post__in'       => $all_ids,
				'posts_per_page' => count( $all_ids ),
				'orderby'        => 'post__in',
				'no_found_rows'  => true,
			)
		);

		$by_id = array();

		foreach ( (array) $posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$by_id[ (int) $post->ID ] = $post;
			}
		}

		$out = array();

		// 1) 手动关联：保持后台顺序。
		foreach ( $manual as $relation ) {
			$target_id = (int) $relation['target_id'];

			if ( ! isset( $by_id[ $target_id ] ) ) {
				continue;
			}

			$out[] = array(
				'target_id'     => $target_id,
				'relation_type' => $relation_type,
				'source'        => (string) $relation['source'],
				'sort_order'    => (int) $relation['sort_order'],
				'post'          => $by_id[ $target_id ],
			);
		}

		// 2) 动态匹配：按目标自身的排序值、再按标题。
		$dynamic = array();

		foreach ( $dynamic_ids as $target_id ) {
			if ( ! isset( $by_id[ $target_id ] ) ) {
				continue;
			}

			$sort = 0;

			if ( 'gm_faq' === $spec['cpt'] ) {
				$sort = (int) get_post_meta( $target_id, '_gm_faq_sort_order', true );
			}

			$dynamic[] = array(
				'target_id'     => (int) $target_id,
				'relation_type' => $relation_type,
				'source'        => 'product_type',
				'sort_order'    => $sort,
				'post'          => $by_id[ $target_id ],
			);
		}

		usort(
			$dynamic,
			static function ( $a, $b ) {
				if ( $a['sort_order'] === $b['sort_order'] ) {
					return strcasecmp( (string) $a['post']->post_title, (string) $b['post']->post_title );
				}

				return $a['sort_order'] <=> $b['sort_order'];
			}
		);

		$out = array_merge( $out, $dynamic );

		/**
		 * 过滤生效关联结果。
		 *
		 * @param array  $out           结果。
		 * @param int    $product_id    产品 ID。
		 * @param string $relation_type 关系类型。
		 */
		$out = apply_filters( 'gm_core_effective_relations', $out, $product_id, $relation_type );

		self::$effective_cache[ $cache_key ] = $out;

		return $out;
	}

	/**
	 * 只取生效关联的目标 ID。
	 *
	 * @param int    $product_id    产品 ID。
	 * @param string $relation_type 关系类型。
	 * @return int[]
	 */
	public function get_effective_ids( int $product_id, string $relation_type ): array {
		return array_map(
			static fn( $relation ) => (int) $relation['target_id'],
			$this->get_effective_relations( $product_id, $relation_type )
		);
	}

	/**
	 * 从**目标对象**一侧看：它影响/关联了哪些产品，以及各自来自哪种来源。
	 *
	 * 用于 Certificate / FAQ 的后台：管理员要能看出"这条证书是通过 Product Type
	 * 自动匹配到这些产品的，删不掉；而这几个是我手动挂的，可以删"。
	 *
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 * @return array<int,array{product_id:int,sources:string[],type_key:string}>
	 */
	public function get_affected_products( int $target_id, string $relation_type ): array {
		$spec = RelationTypes::spec( $relation_type );

		if ( null === $spec || $target_id <= 0 ) {
			return array();
		}

		$map = array();

		foreach ( $this->get_related_products( $target_id, $relation_type ) as $product_id ) {
			$map[ $product_id ] = array(
				'product_id' => (int) $product_id,
				'sources'    => array( 'manual' ),
				'type_key'   => (string) get_post_meta( (int) $product_id, '_gm_product_type', true ),
			);
		}

		if ( $spec['dynamic'] && '' !== $spec['type_targets_meta'] ) {
			$type_keys = array_values(
				array_filter(
					array_map( 'strval', (array) get_post_meta( $target_id, $spec['type_targets_meta'], true ) )
				)
			);

			if ( $type_keys ) {
				$query = new \WP_Query(
					array(
						'post_type'      => 'gm_product',
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'meta_query'     => array(
							array(
								'key'     => '_gm_product_type',
								'value'   => $type_keys,
								'compare' => 'IN',
							),
						),
					)
				);

				foreach ( array_map( 'intval', (array) $query->posts ) as $product_id ) {
					if ( isset( $map[ $product_id ] ) ) {
						$map[ $product_id ]['sources'][] = 'product_type';
						continue;
					}

					$map[ $product_id ] = array(
						'product_id' => $product_id,
						'sources'    => array( 'product_type' ),
						'type_key'   => (string) get_post_meta( $product_id, '_gm_product_type', true ),
					);
				}
			}
		}

		return array_values( $map );
	}

	// ── 内部 ─────────────────────────────────────────────

	/**
	 * 建立关联前的校验。
	 *
	 * @param int    $source_id     产品 ID。
	 * @param int    $target_id     目标对象 ID。
	 * @param string $relation_type 关系类型。
	 */
	private function validate( int $source_id, int $target_id, string $relation_type ): ?\WP_Error {
		if ( ! RelationTypes::exists( $relation_type ) ) {
			return new \WP_Error( 'invalid_relation_type', __( '未知的关系类型。', 'gm-product-core' ) );
		}

		$product = get_post( $source_id );

		if ( ! $product instanceof \WP_Post || 'gm_product' !== $product->post_type ) {
			return new \WP_Error( 'invalid_source', __( '关联来源必须是产品。', 'gm-product-core' ) );
		}

		$target = get_post( $target_id );

		if ( ! $target instanceof \WP_Post ) {
			return new \WP_Error( 'target_not_found', __( '目标对象不存在。', 'gm-product-core' ) );
		}

		$expected = RelationTypes::cpt( $relation_type );

		if ( '' !== $expected && $target->post_type !== $expected ) {
			return new \WP_Error(
				'invalid_target_type',
				sprintf(
					/* translators: 1: 期望的类型 2: 实际类型 */
					__( '目标对象类型不匹配：期望 %1$s，实际 %2$s。', 'gm-product-core' ),
					$expected,
					$target->post_type
				)
			);
		}

		return null;
	}

	/**
	 * 计算下一个排序值。
	 *
	 * @param array<int,array<string,mixed>> $relations     现有关系。
	 * @param string                         $relation_type 关系类型。
	 */
	private function next_sort_order( array $relations, string $relation_type ): int {
		$max = 0;

		foreach ( $relations as $relation ) {
			if ( $relation_type === $relation['relation_type'] ) {
				$max = max( $max, (int) $relation['sort_order'] );
			}
		}

		return $max + 10;
	}
}
