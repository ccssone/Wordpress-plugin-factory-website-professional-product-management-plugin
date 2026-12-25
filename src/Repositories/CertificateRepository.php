<?php
/**
 * 认证数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * gm_certificate 的读写。
 */
final class CertificateRepository extends AbstractRepository {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_certificate';
	}

	/**
	 * 按 Product Type 动态匹配的证书。
	 *
	 * 用一个 meta_query 一次取回，避免每个产品都扫一遍全表（防 N+1）。
	 *
	 * @param string $type_key Product Type Key。
	 * @param int    $limit    上限。
	 * @return \WP_Post[]
	 */
	public function find_by_product_type( string $type_key, int $limit = -1 ): array {
		if ( '' === $type_key ) {
			return array();
		}

		return $this->query(
			array(
				'posts_per_page' => $limit,
				'meta_query'     => array(
					array(
						'key'     => '_gm_certificate_type_targets',
						'value'   => $type_key,
						'compare' => 'LIKE',
					),
				),
			)
		);
	}

	/**
	 * 手动关联某个产品的证书 ID。
	 *
	 * @param int $product_id 产品 ID。
	 * @return int[]
	 */
	public function find_ids_by_product( int $product_id ): array {
		if ( $product_id <= 0 ) {
			return array();
		}

		return $this->query(
			array(
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_gm_certificate_product_targets',
						'value'   => $product_id,
						'compare' => 'LIKE',
					),
				),
			)
		);
	}
}
