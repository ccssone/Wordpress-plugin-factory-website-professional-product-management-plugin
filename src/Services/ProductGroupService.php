<?php
/**
 * 产品分组业务层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Repositories\ProductGroupRepository;
use GMProductCore\Security\Sanitizer;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Product Group 的全部业务规则。
 *
 * 四条硬规则（《任务拆解》B05）：
 * 1. 最多三级（`ProductGroupValidator`）
 * 2. 禁止循环层级（同上）
 * 3. 已关联产品的分组**不能直接删除**
 * 4. **不自动继承父级** —— 查询层必须 `include_children => false`
 *
 * 第 4 条容易被忽略：WordPress 的 `tax_query` 默认 `include_children = true`，
 * 查父级会连子级的产品一起查出来。那正好是"自动继承"的反向版本，必须显式关掉。
 */
final class ProductGroupService {

	/**
	 * 状态：启用。
	 */
	public const STATUS_ACTIVE = 'active';

	/**
	 * 状态：停用。
	 */
	public const STATUS_INACTIVE = 'inactive';

	/**
	 * 分组仓储。
	 */
	private ProductGroupRepository $groups;

	/**
	 * 层级校验器。
	 */
	private ProductGroupValidator $validator;

	/**
	 * 构造。
	 *
	 * @param ProductGroupRepository|null $groups    分组仓储。
	 * @param ProductGroupValidator|null  $validator 层级校验器。
	 */
	public function __construct( ?ProductGroupRepository $groups = null, ?ProductGroupValidator $validator = null ) {
		$this->groups    = $groups ?? new ProductGroupRepository();
		$this->validator = $validator ?? new ProductGroupValidator( $this->groups );
	}

	/**
	 * 允许的状态。
	 *
	 * @return string[]
	 */
	public static function statuses(): array {
		return array( self::STATUS_ACTIVE, self::STATUS_INACTIVE );
	}

	/**
	 * 新建分组。
	 *
	 * @param array<string,mixed> $data name/slug/parent/description/sort_order/icon_id/status/seo。
	 * @return int|\WP_Error 新分组 ID。
	 */
	public function create( array $data ) {
		$name = trim( (string) ( $data['name'] ?? '' ) );

		if ( '' === $name ) {
			return new \WP_Error( 'empty_name', __( '分组名称不能为空。', 'gm-product-core' ) );
		}

		$parent = (int) ( $data['parent'] ?? 0 );
		$check  = $this->validator->validate_parent( 0, $parent );

		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$args = array(
			'description' => (string) ( $data['description'] ?? '' ),
			'parent'      => $parent,
		);

		if ( ! empty( $data['slug'] ) ) {
			$args['slug'] = sanitize_title( (string) $data['slug'] );
		}

		$result = wp_insert_term( $name, ProductGroupRepository::TAXONOMY, $args );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$term_id = (int) ( $result['term_id'] ?? 0 );

		if ( $term_id <= 0 ) {
			return new \WP_Error( 'insert_failed', __( '分组创建失败。', 'gm-product-core' ) );
		}

		$this->save_meta( $term_id, $data );

		Logger::info( '分组已创建', array( 'term_id' => $term_id, 'parent' => $parent ) );

		do_action( 'gm_core_product_group_created', $term_id, $data );

		return $term_id;
	}

	/**
	 * 更新分组。
	 *
	 * @param int                 $term_id 分组 ID。
	 * @param array<string,mixed> $data    变更项。
	 * @return true|\WP_Error
	 */
	public function update( int $term_id, array $data ) {
		$term = $this->groups->find( $term_id );

		if ( null === $term ) {
			return new \WP_Error( 'term_not_found', __( '分组不存在。', 'gm-product-core' ) );
		}

		$args = array();

		if ( array_key_exists( 'name', $data ) ) {
			$name = trim( (string) $data['name'] );

			if ( '' === $name ) {
				return new \WP_Error( 'empty_name', __( '分组名称不能为空。', 'gm-product-core' ) );
			}

			$args['name'] = $name;
		}

		if ( array_key_exists( 'slug', $data ) ) {
			$args['slug'] = sanitize_title( (string) $data['slug'] );
		}

		if ( array_key_exists( 'description', $data ) ) {
			$args['description'] = (string) $data['description'];
		}

		if ( array_key_exists( 'parent', $data ) ) {
			$parent = (int) $data['parent'];
			$check  = $this->validator->validate_parent( $term_id, $parent );

			if ( is_wp_error( $check ) ) {
				return $check;
			}

			$args['parent'] = $parent;
		}

		if ( $args ) {
			$result = wp_update_term( $term_id, ProductGroupRepository::TAXONOMY, $args );

			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		$this->save_meta( $term_id, $data );

		Logger::info( '分组已更新', array( 'term_id' => $term_id ) );

		do_action( 'gm_core_product_group_updated', $term_id, $data );

		return true;
	}

	/**
	 * 保存分组扩展 Meta。
	 *
	 * @param int                 $term_id 分组 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	public function save_meta( int $term_id, array $data ): void {
		if ( array_key_exists( 'sort_order', $data ) ) {
			$this->groups->save_meta( $term_id, '_gm_group_sort_order', Sanitizer::int( $data['sort_order'] ) );
		}

		if ( array_key_exists( 'icon_id', $data ) ) {
			$this->groups->save_meta( $term_id, '_gm_group_icon_id', Sanitizer::id( $data['icon_id'] ) );
		}

		if ( array_key_exists( 'status', $data ) ) {
			$status = (string) $data['status'];
			$this->groups->save_meta( $term_id, '_gm_group_status', in_array( $status, self::statuses(), true ) ? $status : self::STATUS_ACTIVE );
		}

		if ( array_key_exists( 'language', $data ) ) {
			$this->groups->save_meta( $term_id, '_gm_language', Sanitizer::language( (string) $data['language'] ) );
		}

		if ( isset( $data['seo'] ) && is_array( $data['seo'] ) ) {
			$seo = $data['seo'];

			$this->groups->save_meta( $term_id, '_gm_seo_title', Sanitizer::text( $seo['title'] ?? '' ) );
			$this->groups->save_meta( $term_id, '_gm_seo_description', Sanitizer::textarea( $seo['description'] ?? '' ) );
			$this->groups->save_meta( $term_id, '_gm_seo_canonical', Sanitizer::url( $seo['canonical'] ?? '' ) );
			$this->groups->save_meta( $term_id, '_gm_seo_robots', Sanitizer::seo_robots( $seo['robots'] ?? array() ) );
		}
	}

	/**
	 * 判断能否删除。
	 *
	 * @param int $term_id 分组 ID。
	 * @return true|\WP_Error
	 */
	public function can_delete( int $term_id ) {
		$term = $this->groups->find( $term_id );

		if ( null === $term ) {
			return new \WP_Error( 'term_not_found', __( '分组不存在。', 'gm-product-core' ) );
		}

		if ( $this->groups->has_products( $term_id ) ) {
			return new \WP_Error(
				'group_has_products',
				__( '该分组下还有产品，不能直接删除。请先把产品移到其他分组，或把分组改为停用。', 'gm-product-core' )
			);
		}

		$children = $this->groups->children( $term_id );

		if ( $children ) {
			return new \WP_Error(
				'group_has_children',
				__( '该分组下还有子分组，不能直接删除。请先处理子分组。', 'gm-product-core' )
			);
		}

		return true;
	}

	/**
	 * 删除分组。
	 *
	 * @param int $term_id 分组 ID。
	 * @return true|\WP_Error
	 */
	public function delete( int $term_id ) {
		$check = $this->can_delete( $term_id );

		if ( is_wp_error( $check ) ) {
			Logger::warning( '分组删除被拒绝', array( 'term_id' => $term_id, 'reason' => $check->get_error_code() ) );

			return $check;
		}

		$result = wp_delete_term( $term_id, ProductGroupRepository::TAXONOMY );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		do_action( 'gm_core_product_group_deleted', $term_id );

		return true;
	}

	/**
	 * 设置状态。
	 *
	 * @param int    $term_id 分组 ID。
	 * @param string $status  active|inactive。
	 */
	public function set_status( int $term_id, string $status ): bool {
		if ( null === $this->groups->find( $term_id ) ) {
			return false;
		}

		$this->save_meta( $term_id, array( 'status' => $status ) );

		do_action( 'gm_core_product_group_status_changed', $term_id, $status );

		return true;
	}

	/**
	 * 读取某个分组的展示用数据。
	 *
	 * @param int $term_id 分组 ID。
	 * @return array<string,mixed>|null
	 */
	public function get( int $term_id ): ?array {
		$term = $this->groups->find( $term_id );

		if ( null === $term ) {
			return null;
		}

		return $this->hydrate( $term );
	}

	/**
	 * 分组树（按 sort_order、名称排序）。
	 *
	 * @return array<int,array<string,mixed>> 顶级节点，子级在 children 里。
	 */
	public function tree(): array {
		$nodes = array();

		foreach ( $this->groups->all() as $term ) {
			$nodes[ (int) $term->term_id ] = $this->hydrate( $term );
		}

		$roots = array();

		foreach ( $nodes as $id => &$node ) {
			$parent = (int) $node['parent'];

			if ( $parent > 0 && isset( $nodes[ $parent ] ) ) {
				$nodes[ $parent ]['children'][] = &$node;
				continue;
			}

			$roots[] = &$node;
		}

		unset( $node );

		return $roots;
	}

	/**
	 * 扁平列表（供后台下拉、表格使用），按树顺序展开。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function flat(): array {
		$out = array();

		$this->flatten( $this->tree(), 1, $out );

		return $out;
	}

	/**
	 * 递归展开树。
	 *
	 * @param array<int,array<string,mixed>> $nodes 节点。
	 * @param int                            $depth 当前层。
	 * @param array<int,array<string,mixed>> $out   结果（引用）。
	 */
	private function flatten( array $nodes, int $depth, array &$out ): void {
		foreach ( $nodes as $node ) {
			$children = $node['children'];
			unset( $node['children'] );

			$node['depth'] = $depth;
			$out[]         = $node;

			if ( $children ) {
				$this->flatten( $children, $depth + 1, $out );
			}
		}
	}

	/**
	 * 某分组下**明确关联**的产品 ID（不含子级产品）。
	 *
	 * `include_children => false` 是"不自动继承父级"的落地点。
	 *
	 * @param int $term_id 分组 ID。
	 * @param int $limit   上限。
	 * @return int[]
	 */
	public function product_ids( int $term_id, int $limit = -1 ): array {
		if ( $term_id <= 0 ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => $limit,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array(
					array(
						'taxonomy'         => ProductGroupRepository::TAXONOMY,
						'field'            => 'term_id',
						'terms'            => array( $term_id ),
						'include_children' => false,
					),
				),
			)
		);

		return array_map( 'intval', (array) $query->posts );
	}

	/**
	 * 把 term 转成界面用的数组。
	 *
	 * @param \WP_Term $term 分类项。
	 * @return array<string,mixed>
	 */
	private function hydrate( \WP_Term $term ): array {
		$term_id = (int) $term->term_id;
		$status  = (string) $this->groups->get_meta( $term_id, '_gm_group_status', self::STATUS_ACTIVE );

		return array(
			'term_id'       => $term_id,
			'name'          => (string) $term->name,
			'slug'          => (string) $term->slug,
			'description'   => (string) $term->description,
			'parent'        => (int) $term->parent,
			'depth'         => $this->groups->depth( $term_id ),
			'status'        => in_array( $status, self::statuses(), true ) ? $status : self::STATUS_ACTIVE,
			'sort_order'    => (int) $this->groups->get_meta( $term_id, '_gm_group_sort_order', 0 ),
			'icon_id'       => (int) $this->groups->get_meta( $term_id, '_gm_group_icon_id', 0 ),
			'language'      => (string) $this->groups->get_meta( $term_id, '_gm_language', '' ),
			'product_count' => (int) $term->count,
			'seo'           => array(
				'title'       => (string) $this->groups->get_meta( $term_id, '_gm_seo_title', '' ),
				'description' => (string) $this->groups->get_meta( $term_id, '_gm_seo_description', '' ),
				'canonical'   => (string) $this->groups->get_meta( $term_id, '_gm_seo_canonical', '' ),
				'robots'      => Sanitizer::seo_robots( (array) $this->groups->get_meta( $term_id, '_gm_seo_robots', array() ) ),
			),
			'children'      => array(),
		);
	}
}
