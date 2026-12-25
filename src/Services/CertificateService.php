<?php
/**
 * 认证业务层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Certificate 的保存与读取。
 *
 * 两种关联同时生效（《任务拆解》B06）：
 * - `type_targets`：按 Product Type 动态匹配 —— 存在认证自己身上，**不复制成产品关系**；
 * - `product_targets`：手动关联 —— 通过 RelationsService 落到产品侧 `_gm_relations`。
 */
final class CertificateService extends AbstractContentService {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_certificate';
	}

	/**
	 * 关系类型。
	 */
	protected function relation_type(): string {
		return 'certificate';
	}

	/**
	 * 允许的字段键。
	 *
	 * @return string[]
	 */
	protected function allowed_keys(): array {
		return array( 'icon_id', 'image_id', 'pdf_id', 'number', 'issuer', 'issue_date', 'expiry_date', 'type_targets' );
	}

	/**
	 * 校验。
	 *
	 * @param array<string,mixed> $data 数据。
	 * @return array<string,string>
	 */
	protected function validate( array $data ): array {
		$errors = array();

		foreach ( array( 'issue_date', 'expiry_date' ) as $field ) {
			if ( ! isset( $data[ $field ] ) || '' === trim( (string) $data[ $field ] ) ) {
				continue;
			}

			if ( '' === Sanitizer::date( $data[ $field ] ) ) {
				$errors[ $field ] = __( '日期格式不正确，应为 YYYY-MM-DD。', 'gm-product-core' );
			}
		}

		if ( isset( $data['issue_date'], $data['expiry_date'] ) ) {
			$issue  = Sanitizer::date( $data['issue_date'] );
			$expiry = Sanitizer::date( $data['expiry_date'] );

			if ( '' !== $issue && '' !== $expiry && strtotime( $expiry ) < strtotime( $issue ) ) {
				$errors['expiry_date'] = __( '有效期早于颁发日期。', 'gm-product-core' );
			}
		}

		return $errors;
	}

	/**
	 * 落库。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_fields( int $post_id, array $data ): void {
		$this->save_attachment_id( $post_id, '_gm_certificate_icon_id', $data, 'icon_id' );
		$this->save_attachment_id( $post_id, '_gm_certificate_image_id', $data, 'image_id' );
		$this->save_attachment_id( $post_id, '_gm_certificate_pdf_id', $data, 'pdf_id' );

		if ( array_key_exists( 'number', $data ) ) {
			$this->save_scalar( $post_id, '_gm_certificate_number', Sanitizer::text( $data['number'] ) );
		}

		if ( array_key_exists( 'issuer', $data ) ) {
			$this->save_scalar( $post_id, '_gm_certificate_issuer', Sanitizer::text( $data['issuer'] ) );
		}

		foreach ( array( 'issue_date', 'expiry_date' ) as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$this->save_scalar( $post_id, '_gm_certificate_' . $field, Sanitizer::date( $data[ $field ] ) );
			}
		}

		if ( array_key_exists( 'type_targets', $data ) ) {
			$this->save_scalar( $post_id, '_gm_certificate_type_targets', Sanitizer::type_key_list( (array) $data['type_targets'] ) );

			// 类型目标变了，所有产品页的"生效认证"结果都会变，必须清掉请求内缓存。
			( new RelationsService() )->clear_cache();
		}
	}

	/**
	 * 后台表单数据。
	 *
	 * @param int $post_id 认证 ID。
	 * @return array<string,mixed>
	 */
	public function get_form_data( int $post_id ): array {
		$common = $this->get_common_form_data( $post_id );

		return array_merge(
			$common,
			array(
				'icon_id'      => (int) get_post_meta( $post_id, '_gm_certificate_icon_id', true ),
				'image_id'     => (int) get_post_meta( $post_id, '_gm_certificate_image_id', true ),
				'pdf_id'       => (int) get_post_meta( $post_id, '_gm_certificate_pdf_id', true ),
				'number'       => (string) get_post_meta( $post_id, '_gm_certificate_number', true ),
				'issuer'       => (string) get_post_meta( $post_id, '_gm_certificate_issuer', true ),
				'issue_date'   => (string) get_post_meta( $post_id, '_gm_certificate_issue_date', true ),
				'expiry_date'  => (string) get_post_meta( $post_id, '_gm_certificate_expiry_date', true ),
				'type_targets' => array_values(
					array_filter(
						array_map( 'strval', (array) get_post_meta( $post_id, '_gm_certificate_type_targets', true ) )
					)
				),
				'affected'     => ( new RelationsService() )->get_affected_products( $post_id, 'certificate' ),
			)
		);
	}
}
