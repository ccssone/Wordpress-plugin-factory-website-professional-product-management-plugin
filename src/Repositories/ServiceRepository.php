<?php
/**
 * 定制服务数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * gm_service 的读写。
 */
final class ServiceRepository extends AbstractRepository {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_service';
	}

	/**
	 * 服务内容条目（按 sort_order 升序）。
	 *
	 * @param int $id 服务 ID。
	 * @return array<int,array{label:string,sort_order:int}>
	 */
	public function items( int $id ): array {
		$items = $this->get_meta( $id, '_gm_service_items', array() );

		if ( ! is_array( $items ) ) {
			return array();
		}

		usort(
			$items,
			static fn( $a, $b ) => (int) ( $a['sort_order'] ?? 0 ) <=> (int) ( $b['sort_order'] ?? 0 )
		);

		return $items;
	}
}
