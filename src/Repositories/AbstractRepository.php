<?php
/**
 * Repository 基类。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 数据访问层的公共实现。
 *
 * 铁律：
 * 1. 所有 插件数据的读写都要经过某个 Repository —— 模板、Controller、Meta Box 里
 *    不许直接写 `get_post_meta()`；
 * 2. 每个读写都校验 post type，防止拿错 ID 改到别人的数据（比如 WooCommerce 产品）；
 * 3. 未来换成自定义表时，只改 Repository，上层不动。
 */
abstract class AbstractRepository {

	/**
	 * 本 Repository 负责的 post type。
	 */
	abstract protected function post_type(): string;

	// ── 读取 ─────────────────────────────────────────────

	/**
	 * 按 ID 取对象；类型不符或不存在返回 null。
	 *
	 * @param int $id 文章 ID。
	 */
	public function find( int $id ): ?\WP_Post {
		if ( $id <= 0 ) {
			return null;
		}

		$post = get_post( $id );

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		if ( $post->post_type !== $this->post_type() ) {
			Logger::warning(
				'Repository 收到错误的 post type',
				array(
					'repository' => static::class,
					'id'         => $id,
					'got'        => $post->post_type,
					'expected'   => $this->post_type(),
				)
			);

			return null;
		}

		return $post;
	}

	/**
	 * 按 ID 批量取对象（保持传入顺序，跳过无效项）。
	 *
	 * @param int[] $ids ID 列表。
	 * @return \WP_Post[]
	 */
	public function find_many( array $ids ): array {
		$ids = array_values( array_unique( array_map( 'absint', $ids ) ) );

		if ( ! $ids ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'              => $this->post_type(),
				'post__in'               => $ids,
				'post_status'            => 'any',
				'posts_per_page'         => count( $ids ),
				'orderby'                => 'post__in',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'suppress_filters'       => false,
			)
		);

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * 是否存在。
	 *
	 * @param int $id 文章 ID。
	 */
	public function exists( int $id ): bool {
		return null !== $this->find( $id );
	}

	/**
	 * 取单个 Meta。
	 *
	 * @param int    $id      文章 ID。
	 * @param string $key     Meta Key。
	 * @param mixed  $default 缺省值。
	 * @return mixed
	 */
	public function get_meta( int $id, string $key, mixed $default = null ): mixed {
		if ( ! $this->exists( $id ) ) {
			return $default;
		}

		$value = get_post_meta( $id, $key, true );

		return ( '' === $value || null === $value ) ? $default : $value;
	}

	/**
	 * 取全部 GM Meta（单值展开）。
	 *
	 * @param int $id 文章 ID。
	 * @return array<string,mixed>
	 */
	public function get_all_meta( int $id ): array {
		if ( ! $this->exists( $id ) ) {
			return array();
		}

		$all = get_post_meta( $id );
		$out = array();

		if ( is_array( $all ) ) {
			foreach ( $all as $key => $values ) {
				if ( ! str_starts_with( (string) $key, '_gm_' ) ) {
					continue;
				}

				$out[ $key ] = maybe_unserialize( $values[0] ?? '' );
			}
		}

		return $out;
	}

	// ── 写入 ─────────────────────────────────────────────

	/**
	 * 保存单个 Meta。
	 *
	 * @param int    $id    文章 ID。
	 * @param string $key   Meta Key。
	 * @param mixed  $value 值。
	 */
	public function save_meta( int $id, string $key, mixed $value ): bool {
		if ( ! $this->exists( $id ) ) {
			return false;
		}

		if ( ! str_starts_with( $key, '_gm_' ) ) {
			Logger::error( '拒绝写入非 _gm_ 前缀的 Meta', array( 'key' => $key ) );

			return false;
		}

		$result = update_post_meta( $id, $key, $value );

		return false !== $result;
	}

	/**
	 * 删除单个 Meta。
	 *
	 * @param int    $id  文章 ID。
	 * @param string $key Meta Key。
	 */
	public function delete_meta( int $id, string $key ): bool {
		if ( ! $this->exists( $id ) ) {
			return false;
		}

		return delete_post_meta( $id, $key );
	}

	// ── 查询 ─────────────────────────────────────────────

	/**
	 * 查询本类型内容。
	 *
	 * @param array<string,mixed> $args 覆盖参数。
	 * @return \WP_Post[]
	 */
	public function query( array $args = array() ): array {
		$defaults = array(
			'post_type'              => $this->post_type(),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		);

		$posts = get_posts( array_merge( $defaults, $args ) );

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * 统计本类型内容数量。
	 *
	 * @param array<string,mixed> $args 覆盖参数。
	 */
	public function count( array $args = array() ): int {
		$defaults = array(
			'post_type'      => $this->post_type(),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);

		$query = new \WP_Query( array_merge( $defaults, $args ) );

		return (int) $query->post_count;
	}

	/**
	 * 按标题/型号搜索 ID（供后台关系选择器使用）。
	 *
	 * @param string $search 关键词。
	 * @param int    $limit  上限。
	 * @return \WP_Post[]
	 */
	public function search( string $search, int $limit = 20 ): array {
		$search = trim( $search );

		if ( '' === $search ) {
			return array();
		}

		return $this->query(
			array(
				's'              => $search,
				'posts_per_page' => max( 1, $limit ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			)
		);
	}
}
