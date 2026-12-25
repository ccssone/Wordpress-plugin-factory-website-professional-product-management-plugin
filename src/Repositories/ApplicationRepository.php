<?php
/**
 * 应用数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * gm_application 的读写。
 */
final class ApplicationRepository extends AbstractRepository {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_application';
	}

	/**
	 * 推荐电池类型（自由录入，有序）。
	 *
	 * @param int $id 应用 ID。
	 * @return string[]
	 */
	public function battery_types( int $id ): array {
		$items = $this->get_meta( $id, '_gm_application_battery_types', array() );

		return is_array( $items ) ? array_values( array_filter( $items, 'is_string' ) ) : array();
	}

	/**
	 * 推荐电池电压（自由录入，有序，与类型无配对关系）。
	 *
	 * @param int $id 应用 ID。
	 * @return string[]
	 */
	public function voltages( int $id ): array {
		$items = $this->get_meta( $id, '_gm_application_voltages', array() );

		return is_array( $items ) ? array_values( array_filter( $items, 'is_string' ) ) : array();
	}
}
