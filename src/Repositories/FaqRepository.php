<?php
/**
 * FAQ 数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * gm_faq 的读写。
 */
final class FaqRepository extends AbstractRepository {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_faq';
	}

	/**
	 * 按 Product Type 动态匹配的 FAQ。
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
						'key'     => '_gm_faq_type_targets',
						'value'   => $type_key,
						'compare' => 'LIKE',
					),
				),
			)
		);
	}

	/**
	 * 通用 FAQ：既没有关联类型、也没有关联产品。
	 *
	 * @param int $limit 上限。
	 * @return \WP_Post[]
	 */
	public function find_generic( int $limit = -1 ): array {
		return $this->query(
			array(
				'posts_per_page' => $limit,
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => '_gm_faq_type_targets',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_gm_faq_product_targets',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
	}
}
