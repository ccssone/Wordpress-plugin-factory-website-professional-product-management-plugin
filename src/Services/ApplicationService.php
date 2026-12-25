<?php
/**
 * 应用业务层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Application 的保存与读取。
 *
 * 推荐电池类型与推荐电池电压是**两个独立的自定义列表**，
 * V1.0 不表达两者之间的配对关系（《任务拆解》B07 / 数据库设计 §7.2）。
 * 因此必须保持"自由录入 + 有序 + 可增删"，不能做成固定枚举。
 */
final class ApplicationService extends AbstractContentService {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_application';
	}

	/**
	 * 关系类型。
	 */
	protected function relation_type(): string {
		return 'application';
	}

	/**
	 * 允许的字段键。
	 *
	 * @return string[]
	 */
	protected function allowed_keys(): array {
		return array( 'summary', 'icon_id', 'battery_types', 'voltages' );
	}

	/**
	 * 落库。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_fields( int $post_id, array $data ): void {
		if ( array_key_exists( 'summary', $data ) ) {
			$this->save_scalar( $post_id, '_gm_application_summary', Sanitizer::textarea( $data['summary'] ) );
		}

		$this->save_attachment_id( $post_id, '_gm_application_icon_id', $data, 'icon_id' );

		if ( array_key_exists( 'battery_types', $data ) ) {
			$this->save_scalar( $post_id, '_gm_application_battery_types', Sanitizer::string_list( (array) $data['battery_types'] ) );
		}

		if ( array_key_exists( 'voltages', $data ) ) {
			$this->save_scalar( $post_id, '_gm_application_voltages', Sanitizer::string_list( (array) $data['voltages'] ) );
		}
	}

	/**
	 * 后台表单数据。
	 *
	 * @param int $post_id 应用 ID。
	 * @return array<string,mixed>
	 */
	public function get_form_data( int $post_id ): array {
		return array_merge(
			$this->get_common_form_data( $post_id ),
			array(
				'summary'       => (string) get_post_meta( $post_id, '_gm_application_summary', true ),
				'icon_id'       => (int) get_post_meta( $post_id, '_gm_application_icon_id', true ),
				'battery_types' => (array) get_post_meta( $post_id, '_gm_application_battery_types', true ),
				'voltages'      => (array) get_post_meta( $post_id, '_gm_application_voltages', true ),
			)
		);
	}
}
