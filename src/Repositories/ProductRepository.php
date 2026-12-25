<?php
/**
 * 产品数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Repositories;

defined( 'ABSPATH' ) || exit;

/**
 * gm_product 的读写。
 */
final class ProductRepository extends AbstractRepository {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_product';
	}

	/**
	 * Product Type Key。
	 *
	 * @param int $id 产品 ID。
	 */
	public function type_key( int $id ): string {
		return (string) $this->get_meta( $id, '_gm_product_type', '' );
	}

	/**
	 * 已填写的动态参数值。
	 *
	 * @param int $id 产品 ID。
	 * @return array<string,array{value:string,unit:string}>
	 */
	public function field_values( int $id ): array {
		$values = $this->get_meta( $id, '_gm_product_field_values', array() );

		return is_array( $values ) ? $values : array();
	}

	/**
	 * 卖点。
	 *
	 * @param int $id 产品 ID。
	 * @return string[]
	 */
	public function features( int $id ): array {
		$features = $this->get_meta( $id, '_gm_product_features', array() );

		return is_array( $features ) ? array_values( array_filter( $features, 'is_string' ) ) : array();
	}

	/**
	 * 图库附件 ID。
	 *
	 * 防御性处理：Meta 可能由旧版本、其他插件或 WP-CLI 写入，
	 * 不保证已经过 Sanitizer，所以这里再过滤一次 0 与重复值。
	 *
	 * @param int $id 产品 ID。
	 * @return int[]
	 */
	public function gallery_ids( int $id ): array {
		$ids = $this->get_meta( $id, '_gm_product_gallery_ids', array() );

		if ( ! is_array( $ids ) ) {
			return array();
		}

		$clean = array_values( array_unique( array_filter( array_map( static fn( $v ) => (int) $v > 0 ? (int) $v : 0, $ids ) ) ) );

		return $clean;
	}

	/**
	 * 参考价格（原始结构）。
	 *
	 * @param int $id 产品 ID。
	 * @return array{value:string,currency:string,visible:bool}
	 */
	public function price( int $id ): array {
		return array(
			'value'    => (string) $this->get_meta( $id, '_gm_product_price', '' ),
			'currency' => (string) $this->get_meta( $id, '_gm_product_currency', '' ),
			'visible'  => (bool) $this->get_meta( $id, '_gm_product_price_visible', false ),
		);
	}

	/**
	 * 产品型号。
	 *
	 * @param int $id 产品 ID。
	 */
	public function model( int $id ): string {
		return (string) $this->get_meta( $id, '_gm_product_model', '' );
	}
}
