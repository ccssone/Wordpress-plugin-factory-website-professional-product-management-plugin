<?php
/**
 * 产品分组数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * gm_product_group 的读写。
 *
 * 分组是 Taxonomy，因此与 AbstractRepository 的 post meta 模式不同：
 * 这里操作 term 与 term meta。
 */
final class ProductGroupRepository {

	/**
	 * taxonomy。
	 */
	public const TAXONOMY = 'gm_product_group';

	/**
	 * 最多层级。
	 */
	public const MAX_DEPTH = 3;

	/**
	 * 按 ID 取分类项。
	 *
	 * @param int $term_id 分类 ID。
	 */
	public function find( int $term_id ): ?\WP_Term {
		if ( $term_id <= 0 ) {
			return null;
		}

		$term = get_term( $term_id, self::TAXONOMY );

		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * 按 slug 取分类项。
	 *
	 * @param string $slug slug。
	 */
	public function find_by_slug( string $slug ): ?\WP_Term {
		if ( '' === $slug ) {
			return null;
		}

		$term = get_term_by( 'slug', $slug, self::TAXONOMY );

		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * 全部分类项（按排序 Meta + 名称）。
	 *
	 * @return \WP_Term[]
	 */
	public function all(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		usort(
			$terms,
			static function ( $a, $b ) {
				$order_a = (int) get_term_meta( $a->term_id, '_gm_group_sort_order', true );
				$order_b = (int) get_term_meta( $b->term_id, '_gm_group_sort_order', true );

				if ( $order_a === $order_b ) {
					return strcasecmp( $a->name, $b->name );
				}

				return $order_a <=> $order_b;
			}
		);

		return $terms;
	}

	/**
	 * 取某个父级下的直接子级（**不递归**，符合"不自动继承父级"规则）。
	 *
	 * @param int $parent_id 父级 ID，0 表示顶级。
	 * @return \WP_Term[]
	 */
	public function children( int $parent_id = 0 ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
				'parent'     => $parent_id,
			)
		);

		return ( is_wp_error( $terms ) || ! is_array( $terms ) ) ? array() : $terms;
	}

	/**
	 * 计算某个分类的层级深度（顶级 = 1）。
	 *
	 * @param int $term_id 分类 ID。
	 */
	public function depth( int $term_id ): int {
		$depth = 0;
		$guard = 0;

		while ( $term_id > 0 && $guard < 10 ) {
			$term = $this->find( $term_id );

			if ( ! $term ) {
				break;
			}

			++$depth;
			$term_id = (int) $term->parent;
			++$guard;
		}

		return $depth;
	}

	/**
	 * 取某个 term 的全部祖先 ID（含自身）。
	 *
	 * @param int $term_id 分类 ID。
	 * @return int[]
	 */
	public function ancestor_ids( int $term_id ): array {
		$ids   = array();
		$guard = 0;

		while ( $term_id > 0 && $guard < 10 ) {
			$term = $this->find( $term_id );

			if ( ! $term ) {
				break;
			}

			$ids[]   = (int) $term->term_id;
			$term_id = (int) $term->parent;
			++$guard;
		}

		return $ids;
	}

	/**
	 * 该分类是否已关联产品。
	 *
	 * @param int $term_id 分类 ID。
	 */
	public function has_products( int $term_id ): bool {
		$count = get_term( $term_id, self::TAXONOMY );

		if ( ! $count instanceof \WP_Term ) {
			return false;
		}

		return (int) $count->count > 0;
	}

	/**
	 * 某产品关联的分组。
	 *
	 * @param int $product_id 产品 ID。
	 * @return \WP_Term[]
	 */
	public function for_product( int $product_id ): array {
		if ( $product_id <= 0 ) {
			return array();
		}

		$terms = wp_get_object_terms( $product_id, self::TAXONOMY );

		return ( is_wp_error( $terms ) || ! is_array( $terms ) ) ? array() : $terms;
	}

	// ── Term Meta ───────────────────────────────────────

	/**
	 * 读取 Term Meta。
	 *
	 * @param int    $term_id 分类 ID。
	 * @param string $key     Meta Key。
	 * @param mixed  $default 缺省值。
	 * @return mixed
	 */
	public function get_meta( int $term_id, string $key, mixed $default = null ): mixed {
		if ( $term_id <= 0 ) {
			return $default;
		}

		$value = get_term_meta( $term_id, $key, true );

		return ( '' === $value || null === $value ) ? $default : $value;
	}

	/**
	 * 写入 Term Meta。
	 *
	 * @param int    $term_id 分类 ID。
	 * @param string $key     Meta Key。
	 * @param mixed  $value   值。
	 */
	public function save_meta( int $term_id, string $key, mixed $value ): bool {
		if ( $term_id <= 0 ) {
			return false;
		}

		if ( ! str_starts_with( $key, '_gm_' ) ) {
			Logger::error( '拒绝写入非 _gm_ 前缀的 Term Meta', array( 'key' => $key ) );

			return false;
		}

		return false !== update_term_meta( $term_id, $key, $value );
	}
}
