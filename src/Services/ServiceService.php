<?php
/**
 * 定制服务业务层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Service 的保存与读取。
 *
 * 服务内容（`items`）是**自由录入的有序条目**，不是固定选项库：
 * 后台可以任意增删改与调序，前端按 `sort_order` 输出。
 */
final class ServiceService extends AbstractContentService {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_service';
	}

	/**
	 * 关系类型。
	 */
	protected function relation_type(): string {
		return 'service';
	}

	/**
	 * 允许的字段键。
	 *
	 * @return string[]
	 */
	protected function allowed_keys(): array {
		return array( 'summary', 'icon_id', 'items' );
	}

	/**
	 * 落库。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_fields( int $post_id, array $data ): void {
		if ( array_key_exists( 'summary', $data ) ) {
			$this->save_scalar( $post_id, '_gm_service_summary', Sanitizer::textarea( $data['summary'] ) );
		}

		$this->save_attachment_id( $post_id, '_gm_service_icon_id', $data, 'icon_id' );

		if ( array_key_exists( 'items', $data ) ) {
			$items = Sanitizer::service_items( (array) $data['items'] );

			// 按提交顺序重排 sort_order，保证前端顺序与后台一致。
			$order = 0;

			foreach ( $items as &$item ) {
				$order           += 10;
				$item['sort_order'] = $order;
			}

			unset( $item );

			$this->save_scalar( $post_id, '_gm_service_items', $items );
		}
	}

	/**
	 * 后台表单数据。
	 *
	 * @param int $post_id 服务 ID。
	 * @return array<string,mixed>
	 */
	public function get_form_data( int $post_id ): array {
		$items = get_post_meta( $post_id, '_gm_service_items', true );

		return array_merge(
			$this->get_common_form_data( $post_id ),
			array(
				'summary' => (string) get_post_meta( $post_id, '_gm_service_summary', true ),
				'icon_id' => (int) get_post_meta( $post_id, '_gm_service_icon_id', true ),
				'items'   => is_array( $items ) ? $items : array(),
			)
		);
	}
}
