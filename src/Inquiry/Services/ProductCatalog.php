<?php
/**
 * 产品 / 产品类型只读目录。
 *
 * 所有数据都经 Product Management 的公开接口读取，不直接查内部表。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Repositories\ProductRepository;
use GMProductCore\Services\URLService;

defined( 'ABSPATH' ) || exit;

/**
 * 供询盘表单使用的产品目录。
 */
final class ProductCatalog {

	/**
	 * 有效产品类型。
	 *
	 * @return array<string,string> key => label
	 */
	public static function types(): array {
		$out = array();

		foreach ( ProductTypeRegistry::all() as $key => $type ) {
			if ( empty( $type['status'] ) || 'active' !== (string) $type['status'] ) {
				continue;
			}

			$out[ (string) $key ] = (string) ( $type['label'] ?? $key );
		}

		return $out;
	}

	/**
	 * 类型名。
	 *
	 * @param string $type_key 类型 Key。
	 */
	public static function type_label( string $type_key ): string {
		$type = ProductTypeRegistry::get( $type_key );

		return $type ? (string) ( $type['label'] ?? $type_key ) : $type_key;
	}

	/**
	 * 某类型下的已发布产品。
	 *
	 * @param string $type_key 类型 Key。
	 * @return array<int,array<string,mixed>>
	 */
	public static function products_for_type( string $type_key ): array {
		if ( '' === $type_key ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_gm_product_type',
						'value' => $type_key,
					),
				),
			)
		);

		$out = array();

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$out[] = self::present( $post );
		}

		return $out;
	}

	/**
	 * 已发布产品（不按类型过滤，最多 500 条）。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all_products(): array {
		$query = new \WP_Query(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$out = array();

		foreach ( $query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$out[] = self::present( $post );
			}
		}

		return $out;
	}

	/**
	 * 单个产品展示数据。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<string,mixed>|null
	 */
	public static function product( int $product_id ): ?array {
		$post = get_post( $product_id );

		if ( ! $post instanceof \WP_Post || 'gm_product' !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}

		return self::present( $post );
	}

	/**
	 * 批量产品快照（提交时写入，历史询盘不受产品改名/停用影响）。
	 *
	 * @param int[] $ids 产品 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public static function snapshot( array $ids ): array {
		$repo = new ProductRepository();
		$out  = array();

		foreach ( array_values( array_unique( array_map( 'absint', $ids ) ) ) as $id ) {
			$post = $repo->find( $id );

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$out[] = self::present( $post );
		}

		return $out;
	}

	/**
	 * 展示结构。
	 *
	 * @param \WP_Post $post 产品。
	 * @return array<string,mixed>
	 */
	private static function present( \WP_Post $post ): array {
		$repo = new ProductRepository();

		return array(
			'id'         => (int) $post->ID,
			'name'       => get_the_title( $post ),
			'model'      => $repo->model( (int) $post->ID ),
			'type'       => $repo->type_key( (int) $post->ID ),
			'type_label' => self::type_label( $repo->type_key( (int) $post->ID ) ),
			'permalink'  => URLService::link( $post ),
		);
	}
}
