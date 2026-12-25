<?php
/**
 * 四个内容对象的保存处理。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Admin\Content;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Services\AbstractContentService;
use GMProductCore\Services\ApplicationService;
use GMProductCore\Services\CertificateService;
use GMProductCore\Services\FaqService;
use GMProductCore\Services\ServiceService;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 把内容对象的表单提交整形成 Service 的输入。
 *
 * 与产品那边一样：**只做权限、Nonce、整形**，业务规则在 Service 里。
 */
final class ContentSaveHandler implements ModuleInterface {

	/**
	 * 失败提示 transient 前缀。
	 */
	public const ERROR_PREFIX = 'gm_content_save_error_';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		foreach ( ContentMetaBoxes::post_types() as $post_type ) {
			add_action( 'save_post_' . $post_type, array( $this, 'handle' ), 10, 3 );
		}

		add_action( 'admin_notices', array( $this, 'render_error' ) );
	}

	/**
	 * 处理保存。
	 *
	 * @param int      $post_id 文章 ID。
	 * @param \WP_Post $post    文章。
	 * @param bool     $update  是否更新。
	 */
	public function handle( int $post_id, \WP_Post $post, bool $update ): void {
		unset( $update );

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ ContentMetaBoxes::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST[ ContentMetaBoxes::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, ContentMetaBoxes::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw  = isset( $_POST[ ContentMetaBoxes::FORM_KEY ] ) && is_array( $_POST[ ContentMetaBoxes::FORM_KEY ] )
			? wp_unslash( $_POST[ ContentMetaBoxes::FORM_KEY ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 逐字段清洗在 Service/Sanitizer
			: array();
		$data = $this->normalize( $raw, $post->post_type );

		$service = $this->service_for( $post->post_type );

		if ( null === $service ) {
			return;
		}

		$result = $service->save( $post_id, $data );

		if ( is_wp_error( $result ) ) {
			Logger::warning(
				'内容保存被拒绝',
				array(
					'post_id' => $post_id,
					'code'    => $result->get_error_code(),
				)
			);

			set_transient(
				self::ERROR_PREFIX . get_current_user_id() . '_' . $post_id,
				array(
					'message' => $result->get_error_message(),
					'data'    => $result->get_error_data(),
				),
				60
			);
		}
	}

	/**
	 * 按类型取服务。
	 *
	 * @param string $post_type 内容类型。
	 */
	private function service_for( string $post_type ): ?AbstractContentService {
		return match ( $post_type ) {
			'gm_certificate' => new CertificateService(),
			'gm_application' => new ApplicationService(),
			'gm_service'     => new ServiceService(),
			'gm_faq'         => new FaqService(),
			default          => null,
		};
	}

	/**
	 * 整形提交数据。
	 *
	 * @param array<string,mixed> $raw       原始提交。
	 * @param string              $post_type 内容类型。
	 * @return array<string,mixed>
	 */
	private function normalize( array $raw, string $post_type ): array {
		$data = array();

		foreach ( array( 'summary', 'icon_id', 'image_id', 'pdf_id', 'number', 'issuer', 'issue_date', 'expiry_date', 'sort_order', 'language' ) as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$data[ $key ] = $raw[ $key ];
			}
		}

		foreach ( array( 'type_targets', 'group_targets', 'product_targets', 'battery_types', 'voltages' ) as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$data[ $key ] = is_array( $raw[ $key ] ) ? array_values( $raw[ $key ] ) : array();
			}
		}

		// 服务内容是纯文本列表，转成 {label} 结构。
		if ( 'gm_service' === $post_type && isset( $raw['items'] ) && is_array( $raw['items'] ) ) {
			$items = array();

			foreach ( $raw['items'] as $label ) {
				$label = is_scalar( $label ) ? trim( (string) $label ) : '';

				if ( '' !== $label ) {
					$items[] = array( 'label' => $label );
				}
			}

			$data['items'] = $items;
		}

		if ( isset( $raw['seo'] ) && is_array( $raw['seo'] ) ) {
			$data['seo'] = $raw['seo'];
		}

		/**
		 * 允许扩展内容保存数据。
		 *
		 * @param array  $data      提交数据。
		 * @param string $post_type 内容类型。
		 */
		return apply_filters( 'gm_core_content_save_data', $data, $post_type );
	}

	/**
	 * 展示保存失败提示。
	 */
	public function render_error(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ! in_array( $screen->post_type, ContentMetaBoxes::post_types(), true ) ) {
			return;
		}

		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( (string) $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $post_id <= 0 ) {
			return;
		}

		$key   = self::ERROR_PREFIX . get_current_user_id() . '_' . $post_id;
		$error = get_transient( $key );

		if ( ! $error ) {
			return;
		}

		delete_transient( $key );

		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Not saved.', 'gm-product-core' ) . '</strong> ';
		echo esc_html( (string) ( $error['message'] ?? '' ) );
		echo '</p>';

		if ( is_array( $error['data'] ?? null ) ) {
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
