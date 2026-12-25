<?php
/**
 * 产品保存处理。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Product;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Security\Sanitizer;
use GMProductCore\Services\ProductService;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 把后台表单提交转成 ProductService 的输入。
 *
 * 这里**只做三件事**：权限校验、Nonce 校验、字段整形。
 * 业务规则一律交给 ProductService —— 否则 REST 与后台就会出现两套校验。
 */
final class ProductSaveHandler implements ModuleInterface {

	/**
	 * 保存失败信息暂存 Key 前缀。
	 */
	public const ERROR_TRANSIENT_PREFIX = 'gm_product_save_error_';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'save_post_gm_product', array( $this, 'handle' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'render_error_notice' ) );
	}

	/**
	 * 处理保存。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 * @param bool     $update  是否更新。
	 */
	public function handle( int $post_id, \WP_Post $post, bool $update ): void {
		unset( $post, $update );

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ ProductMetaBoxes::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ ProductMetaBoxes::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, ProductMetaBoxes::NONCE_ACTION ) ) {
			Logger::warning( '产品保存 Nonce 校验失败', array( 'post_id' => $post_id ) );

			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw  = isset( $_POST[ ProductMetaBoxes::FORM_KEY ] ) && is_array( $_POST[ ProductMetaBoxes::FORM_KEY ] )
			? wp_unslash( $_POST[ ProductMetaBoxes::FORM_KEY ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 逐字段清洗在 ProductService/Sanitizer
			: array();
		$data = $this->normalize( $raw, $post_id );

		$result = ( new ProductService() )->save( $post_id, $data );

		if ( is_wp_error( $result ) ) {
			Logger::warning(
				'产品保存被拒绝',
				array(
					'post_id' => $post_id,
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				)
			);

			set_transient(
				self::ERROR_TRANSIENT_PREFIX . get_current_user_id() . '_' . $post_id,
				array(
					'message' => $result->get_error_message(),
					'data'    => $result->get_error_data(),
				),
				60
			);
		}
	}

	/**
	 * 把列式表单数组整理成行式结构。
	 *
	 * @param array<string,mixed> $raw      原始提交。
	 * @param int                 $post_id  文章 ID。
	 * @return array<string,mixed>
	 */
	private function normalize( array $raw, int $post_id ): array {
		$data = array(
			'type_confirmed' => ! empty( $raw['type_confirmed'] ),
		);

		foreach ( array( 'type', 'model', 'product_key', 'price', 'currency', 'price_visible', 'language' ) as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$data[ $key ] = $raw[ $key ];
			}
		}

		if ( isset( $raw['features'] ) && is_array( $raw['features'] ) ) {
			$data['features'] = array_values( array_filter( array_map( 'strval', $raw['features'] ), static fn( $v ) => '' !== trim( $v ) ) );
		}

		if ( isset( $raw['gallery_ids'] ) ) {
			$data['gallery_ids'] = array_filter( array_map( 'absint', explode( ',', (string) $raw['gallery_ids'] ) ) );
		}

		// 动态参数：表单按类型分组提交，只取当前类型那一组，避免其他类型同名字段覆盖。
		$field_values = self::submitted_field_values( $raw );

		if ( null !== $field_values ) {
			$data['field_values'] = $field_values;
		}

		if ( isset( $raw['cta'] ) && is_array( $raw['cta'] ) ) {
			$data['cta'] = $raw['cta'];
		}

		if ( isset( $raw['seo'] ) && is_array( $raw['seo'] ) ) {
			$data['seo'] = $raw['seo'];
		}

		if ( isset( $raw['relations'] ) && is_array( $raw['relations'] ) ) {
			$data['relations'] = array();

			foreach ( $raw['relations'] as $relation_type => $ids ) {
				$data['relations'][ sanitize_key( (string) $relation_type ) ] = array_map( 'absint', (array) $ids );
			}
		}

		if ( isset( $raw['datasheets'] ) && is_array( $raw['datasheets'] ) ) {
			$data['datasheets'] = $this->normalize_datasheets( $raw['datasheets'] );
		}

		/**
		 * 允许扩展产品保存数据。
		 *
		 * @param array $data    提交数据。
		 * @param int   $post_id 产品 ID。
		 */
		return apply_filters( 'gm_core_product_save_data', $data, $post_id );
	}

	/**
	 * 从提交数据里取出「当前 Product Type」的动态参数值。
	 *
	 * 表单会把所有类型的字段组都渲染出来（切换类型时由 JS 显示/隐藏），
	 * 所以参数按类型分组提交：`gm_product[field_values_by_type][<type>][<field>]`。
	 * 这里只取当前类型那一组 —— 其他类型里的同名字段（例如 cell 与 battery_pack 共用
	 * `nominal_voltage`、`capacity`）即使为空也不能参与保存，否则会把已填好的值冲掉。
	 *
	 * 兼容：直接提交扁平 `field_values` 的旧表单或第三方集成照旧处理。
	 *
	 * @param array<string,mixed> $raw 原始提交。
	 * @return array<string,mixed>|null null 表示本次没有提交动态参数。
	 */
	public static function submitted_field_values( array $raw ): ?array {
		if ( isset( $raw['field_values_by_type'] ) && is_array( $raw['field_values_by_type'] ) ) {
			$type_key = Sanitizer::type_key( $raw['type'] ?? '' );

			// 类型 Key 识别不出来时宁可不写，也不要拿错组去删数据。
			if ( '' === $type_key ) {
				return array();
			}

			$group = $raw['field_values_by_type'][ $type_key ] ?? null;

			return is_array( $group ) ? $group : array();
		}

		return isset( $raw['field_values'] ) && is_array( $raw['field_values'] ) ? $raw['field_values'] : null;
	}

	/**
	 * 列式规格书数组转行式。
	 *
	 * @param array<string,mixed> $raw 形如 attachment_id[]、title[]、version[]。
	 * @return array<int,array<string,mixed>>
	 */
	private function normalize_datasheets( array $raw ): array {
		$columns = array( 'attachment_id', 'title', 'version', 'language', 'status' );
		$rows    = array();

		foreach ( $columns as $column ) {
			if ( isset( $raw[ $column ] ) && is_array( $raw[ $column ] ) ) {
				$raw[ $column ] = array_values( $raw[ $column ] );
			} else {
				$raw[ $column ] = array();
			}
		}

		$count = max(
			count( $raw['attachment_id'] ),
			count( $raw['title'] )
		);

		for ( $index = 0; $index < $count; $index++ ) {
			$attachment_id = (int) ( $raw['attachment_id'][ $index ] ?? 0 );

			if ( $attachment_id <= 0 ) {
				continue;
			}

			$rows[] = array(
				'attachment_id' => $attachment_id,
				'title'         => (string) ( $raw['title'][ $index ] ?? '' ),
				'version'       => (string) ( $raw['version'][ $index ] ?? '' ),
				'language'      => (string) ( $raw['language'][ $index ] ?? '' ),
				'status'        => (string) ( $raw['status'][ $index ] ?? 'active' ),
			);
		}

		return $rows;
	}

	/**
	 * 展示保存失败信息。
	 */
	public function render_error_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'gm_product' !== $screen->post_type ) {
			return;
		}

		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( (string) $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $post_id <= 0 ) {
			return;
		}

		$key   = self::ERROR_TRANSIENT_PREFIX . get_current_user_id() . '_' . $post_id;
		$error = get_transient( $key );

		if ( ! $error ) {
			return;
		}

		delete_transient( $key );

		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Product was not saved.', 'gm-product-core' ) . '</strong> ';
		echo esc_html( (string) ( $error['message'] ?? '' ) );
		echo '</p>';

		if ( is_array( $error['data'] ?? null ) && $error['data'] ) {
			echo '<ul style="list-style:disc;margin-left:1.5em;">';

			foreach ( $error['data'] as $item ) {
				if ( is_string( $item ) ) {
					echo '<li>' . esc_html( $item ) . '</li>';
				}
			}

			echo '</ul>';
		}

		echo '</div>';
	}
}
