<?php
/**
 * 产品分组层级规则校验。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Repositories\ProductGroupRepository;

defined( 'ABSPATH' ) || exit;

/**
 * 层级规则：**最多三级**、**禁止循环**。
 *
 * 单独成类的原因：这几条规则既有后台在用（保存前拦截），
 * 未来 REST / WP-CLI / 批量导入也要用同一份判断，不能各写一遍。
 *
 * 放在 Services 而不是 Admin 下：《代码结构规范》把 Validator 归在 Admin，
 * 但这里是纯领域规则、不依赖任何界面，放 Admin 会让 Service 反向依赖界面层。
 */
final class ProductGroupValidator {

	/**
	 * 最多层级。
	 */
	public const MAX_DEPTH = 3;

	/**
	 * 分组仓储。
	 */
	private ProductGroupRepository $groups;

	/**
	 * 构造。
	 *
	 * @param ProductGroupRepository|null $groups 分组仓储。
	 */
	public function __construct( ?ProductGroupRepository $groups = null ) {
		$this->groups = $groups ?? new ProductGroupRepository();
	}

	/**
	 * 校验"把某个分组挂到某个父级下"是否合法。
	 *
	 * @param int $term_id   分组 ID；0 表示新建。
	 * @param int $parent_id 目标父级 ID；0 表示顶级。
	 * @return true|\WP_Error
	 */
	public function validate_parent( int $term_id, int $parent_id ) {
		if ( 0 === $parent_id ) {
			return true;
		}

		$parent = $this->groups->find( $parent_id );

		if ( null === $parent ) {
			return new \WP_Error(
				'parent_not_found',
				__( '父级分组不存在。', 'gm-product-core' )
			);
		}

		// 新建时不存在自引用问题。
		if ( $term_id > 0 ) {
			$cycle = $this->would_create_cycle( $term_id, $parent_id );

			if ( null !== $cycle ) {
				return $cycle;
			}
		}

		// 父级深度 + 自己这一层，不能超过 MAX_DEPTH。
		$parent_depth = $this->groups->depth( $parent_id ) + 1; // 新分组将处于这一层

		if ( $parent_depth > self::MAX_DEPTH ) {
			return new \WP_Error(
				'depth_exceeded',
				sprintf(
					/* translators: %d: 最大层级 */
					__( '分组最多 %d 级；该父级已经处于最深层，不能再添加子级。', 'gm-product-core' ),
					self::MAX_DEPTH
				)
			);
		}

		return true;
	}

	/**
	 * 判断把 $term_id 挂到 $parent_id 下是否会成环。
	 *
	 * @param int $term_id   分组 ID。
	 * @param int $parent_id 目标父级 ID。
	 * @return \WP_Error|null null 表示不成环。
	 */
	public function would_create_cycle( int $term_id, int $parent_id ): ?\WP_Error {
		if ( $term_id === $parent_id ) {
			return new \WP_Error(
				'cycle_self',
				__( '不能把分组设为自己的父级。', 'gm-product-core' )
			);
		}

		// 目标父级是否在 $term_id 的子树里。
		$descendants = $this->descendant_ids( $term_id );

		if ( in_array( $parent_id, $descendants, true ) ) {
			return new \WP_Error(
				'cycle_descendant',
				__( '不能把分组挂到自己的子级下面，会形成循环层级。', 'gm-product-core' )
			);
		}

		return null;
	}

	/**
	 * 某个分组的全部后代 ID（不含自身）。
	 *
	 * @param int $term_id 分组 ID。
	 * @return int[]
	 */
	public function descendant_ids( int $term_id ): array {
		$out   = array();
		$stack = array( $term_id );
		$guard = 0;

		while ( $stack && $guard < 100 ) {
			++$guard;

			$current = array_shift( $stack );

			foreach ( $this->groups->children( (int) $current ) as $child ) {
				$child_id = (int) $child->term_id;

				if ( in_array( $child_id, $out, true ) ) {
					continue;
				}

				$out[]   = $child_id;
				$stack[] = $child_id;
			}
		}

		return $out;
	}

	/**
	 * 可用于选择的父级列表（排除自己与自己的后代）。
	 *
	 * @param int $term_id 当前分组 ID；0 表示新建。
	 * @return array<int,array{term_id:int,name:string,depth:int}>
	 */
	public function parent_choices( int $term_id = 0 ): array {
		$excluded = $term_id > 0 ? array_merge( array( $term_id ), $this->descendant_ids( $term_id ) ) : array();
		$out      = array(
			// 允许新建/移动到顶级（不挂任何父级）。
			array(
				'term_id' => 0,
				'name'    => __( '— Top level (no parent) —', 'gm-product-core' ),
				'depth'   => 0,
			),
		);

		foreach ( $this->groups->all() as $term ) {
			$id = (int) $term->term_id;

			if ( in_array( $id, $excluded, true ) ) {
				continue;
			}

			$depth = $this->groups->depth( $id );

			// 父级本身已在最深层，挂上去就超过限制了。
			if ( $depth >= self::MAX_DEPTH ) {
				continue;
			}

			$out[] = array(
				'term_id' => $id,
				'name'    => str_repeat( '— ', $depth - 1 ) . (string) $term->name,
				'depth'   => $depth,
			);
		}

		return $out;
	}
}
