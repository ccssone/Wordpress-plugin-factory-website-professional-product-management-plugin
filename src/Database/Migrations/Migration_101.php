<?php
/**
 * 迁移 101：为已有分组补写状态。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database\Migrations;

use GMProductCore\Database\MigrationInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 分组状态（`_gm_group_status`）是 B05 才加进来的字段。
 * 之前创建的分组没有这个 meta，读取时虽然会回退成 active，
 * 但后台列表与按状态筛选都依赖它实际存在，所以这里补齐。
 *
 * 幂等：已经有的不覆盖。
 */
final class Migration_101 implements MigrationInterface {

	/**
	 * 迁移编号。
	 */
	public function id(): string {
		return '101';
	}

	/**
	 * 说明。
	 */
	public function description(): string {
		return '为已有产品分组补写 _gm_group_status';
	}

	/**
	 * 执行。
	 */
	public function up(): void {
		$terms = get_terms(
			array(
				'taxonomy'   => 'gm_product_group',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return;
		}

		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			$existing = get_term_meta( $term->term_id, '_gm_group_status', true );

			if ( '' === $existing ) {
				update_term_meta( $term->term_id, '_gm_group_status', 'active' );
			}
		}
	}
}
