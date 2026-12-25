<?php
/**
 * 询盘提交业务。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Inquiry\Repositories\NoteRepository;
use GMProductCore\Inquiry\Repositories\SubmissionRepository;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 服务端校验 → 保存快照 → 触发邮件/追踪。
 */
final class SubmissionService {

	/**
	 * 单次提交最多处理的文件数。
	 */
	private const MAX_FILES = 5;

	/**
	 * 表单 ID。
	 */
	private int $form_id = 0;

	/**
	 * 表单定义。
	 *
	 * @var array<string,mixed>
	 */
	private array $form = array();

	/**
	 * 处理一次前台提交。
	 *
	 * @param array<string,mixed> $input 只读输入（已 wp_unslash）。
	 * @param array<string,mixed> $files 上传文件。
	 * @return array<string,mixed>
	 */
	public function submit( array $input, array $files = array() ): array {
		$form_id = (int) ( $input['form_id'] ?? 0 );

		$form = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return $this->fail( __( 'This form is not available.', 'gm-product-core' ) );
		}

		$this->form_id = $form_id;
		$this->form    = $form;

		$nonce = (string) ( $input['gm_nonce'] ?? '' );

		if ( ! wp_verify_nonce( $nonce, 'gm_inquiry_submit_' . $form_id ) ) {
			return $this->fail( __( 'Your session has expired. Please refresh the page and try again.', 'gm-product-core' ) );
		}

		if ( ! empty( Settings::get( 'submission.honeypot', true ) ) && '' !== trim( (string) ( $input['gm_hp'] ?? '' ) ) ) {
			return $this->fail( __( 'Submission rejected.', 'gm-product-core' ), 'spam' );
		}

		if ( MathCaptcha::enabled() && ! MathCaptcha::verify(
			(string) ( $input['gm_captcha_token'] ?? '' ),
			(string) ( $input['gm_captcha_answer'] ?? '' ),
			$form_id
		) ) {
			return $this->fail( __( 'The verification answer is incorrect. Please try again.', 'gm-product-core' ) );
		}

		$rate = new RateLimiter();
		$ip   = $this->client_ip();

		if ( ! $rate->allow( $ip ) ) {
			return $this->fail( __( 'Too many submissions. Please wait a few minutes and try again.', 'gm-product-core' ) );
		}

		/*
		 * 先计入一次尝试：无论后续校验、上传是否成功都消耗配额。
		 * 否则攻击者可以先上传文件、再让后续校验失败，从而无限上传。
		 */
		$rate->hit( $ip );

		$visitor_id = (string) ( $input['visitor_id'] ?? '' );
		$visitor_id = preg_match( '/^[a-f0-9]{32}$/', $visitor_id ) ? $visitor_id : '';
		$daily      = max( 1, (int) Settings::get( 'submission.daily_limit', 5 ) );

		if ( ( new SubmissionRepository() )->count_today_for( $visitor_id, $ip ) >= $daily ) {
			return $this->fail(
				sprintf(
					/* translators: %d: 每日上限 */
					__( 'You have reached the daily limit of %d inquiries. Please contact us directly for further requests.', 'gm-product-core' ),
					$daily
				)
			);
		}

		list( $values, $errors ) = $this->validate( $input );

		$consent_text = trim( (string) ( $this->form['settings']['consent_text'] ?? '' ) );
		$consent      = '' === $consent_text || ! empty( $input['consent_agree'] );

		if ( ! $consent ) {
			$errors[] = __( 'Please confirm that you agree to be contacted about this inquiry.', 'gm-product-core' );
		}

		if ( $errors ) {
			return array(
				'ok'        => false,
				'errors'    => $errors,
				'message'   => implode( ' ', array_slice( $errors, 0, 3 ) ),
				'submission_id' => 0,
				'reference' => '',
			);
		}

		// 文件字段：先上传成功，再随提交一起保存。
		$file_errors    = array();
		$uploaded_paths = array();
		$file_count     = 0;

		foreach ( $this->form['fields'] as $field ) {
			if ( 'file' !== (string) $field['type'] ) {
				continue;
			}

			$key  = (string) $field['key'];
			$file = $files[ $key ] ?? null;

			if ( ! is_array( $file ) || empty( $file['name'] ) || ! is_string( $file['name'] ) ) {
				if ( ! empty( $field['required'] ) ) {
					$file_errors[] = sprintf(
						/* translators: %s: 字段名 */
						__( '%s is required.', 'gm-product-core' ),
						(string) $field['label']
					);
				}

				continue;
			}

			$file_count++;

			if ( $file_count > self::MAX_FILES ) {
				$file_errors[] = __( 'Too many files in one submission.', 'gm-product-core' );
				break;
			}

			$uploaded = $this->upload( $file );

			if ( is_wp_error( $uploaded ) ) {
				$file_errors[] = $uploaded->get_error_message();
				continue;
			}

			$uploaded_paths[] = (string) ( $uploaded['file'] ?? '' );
			$values[ $key ]   = (string) ( $uploaded['url'] ?? '' );
		}

		if ( $file_errors ) {
			$this->cleanup_files( $uploaded_paths );

			return array(
				'ok'        => false,
				'errors'    => $file_errors,
				'message'   => implode( ' ', $file_errors ),
				'submission_id' => 0,
				'reference' => '',
			);
		}

		$products     = $this->resolve_products( (array) ( $values['inquiry_products'] ?? array() ) );
		$product_type = (string) ( $values['product_type'] ?? '' );
		$posted_ids   = (array) ( $values['inquiry_products'] ?? array() );

		$product_required = false;

		foreach ( $this->form['fields'] as $field ) {
			if ( 'product_multi' === (string) $field['type'] && ! empty( $field['required'] ) ) {
				$product_required = true;
			}
		}

		if ( $posted_ids && count( $products ) !== count( array_unique( array_map( 'absint', $posted_ids ) ) ) ) {
			$this->cleanup_files( $uploaded_paths );

			return $this->fail( __( 'One or more selected products are no longer available. Please select them again.', 'gm-product-core' ) );
		}

		if ( $product_required && ! $products ) {
			$this->cleanup_files( $uploaded_paths );

			return $this->fail( __( 'Please select at least one published Product.', 'gm-product-core' ) );
		}

		if ( $product_type && $products ) {
			foreach ( $products as $product ) {
				if ( (string) $product['type'] !== $product_type ) {
					$this->cleanup_files( $uploaded_paths );

					return $this->fail( __( 'Selected products must belong to the chosen Product Type.', 'gm-product-core' ) );
				}
			}
		}

		$field_snapshot = array();

		foreach ( $this->form['fields'] as $field ) {
			$key = (string) $field['key'];

			if ( ! array_key_exists( $key, $values ) ) {
				continue;
			}

			$value = $values[ $key ];

			if ( is_array( $value ) ) {
				$value = implode( ', ', $value );
			}

			$field_snapshot[] = array(
				'key'   => $key,
				'label' => (string) $field['label'],
				'type'  => (string) $field['type'],
				'value' => (string) $value,
			);
		}

		$now = current_time( 'mysql' );

		$repo = new SubmissionRepository();

		$attribution = $this->attribution( $input );

		$data = array(
			'form_id'             => $this->form_id,
			'form_version'        => (int) $this->form['form_version'],
			'reference'           => 'TMP-' . str_replace( '.', '', uniqid( 'gm', true ) ),
			'status'              => 'new',
			'customer_name'       => mb_substr( (string) ( $values['customer_name'] ?? '' ), 0, 190 ),
			'customer_email'      => mb_substr( (string) ( $values['customer_email'] ?? '' ), 0, 190 ),
			'company_name'        => mb_substr( (string) ( $values['company_name'] ?? '' ), 0, 190 ),
			'phone'               => mb_substr( (string) ( $values['phone'] ?? '' ), 0, 60 ),
			'product_type'        => mb_substr( $product_type, 0, 100 ),
			'purchase_quantity'   => mb_substr( (string) ( $values['purchase_quantity'] ?? '' ), 0, 120 ),
			'destination_country' => mb_substr( (string) ( $values['destination_country'] ?? '' ), 0, 100 ),
			'postal_code'         => mb_substr( (string) ( $values['postal_code'] ?? '' ), 0, 40 ),
			'requirements'        => mb_substr( (string) ( $values['requirements'] ?? '' ), 0, 5000 ),
			'attribution'         => $attribution,
			'source_page_url'     => mb_substr( esc_url_raw( (string) ( $input['display_page_url'] ?? '' ) ), 0, 500 ),
			'source_page_title'   => mb_substr( sanitize_text_field( (string) ( $input['display_page_title'] ?? '' ) ), 0, 255 ),
			'inquiry_page_url'    => mb_substr( esc_url_raw( (string) ( $input['inquiry_page_url'] ?? '' ) ), 0, 500 ),
			'inquiry_page_title'  => mb_substr( sanitize_text_field( (string) ( $input['inquiry_page_title'] ?? '' ) ), 0, 255 ),
			'referrer_url'        => mb_substr( esc_url_raw( (string) ( $input['referrer_url'] ?? '' ) ), 0, 500 ),
			'form_instance_id'    => mb_substr( sanitize_text_field( (string) ( $input['form_instance_id'] ?? '' ) ), 0, 64 ),
			'field_snapshot'      => $field_snapshot,
			'product_snapshot'    => $products,
			'visitor_id'          => $visitor_id,
			'session_id'          => mb_substr( sanitize_text_field( (string) ( $input['session_id'] ?? '' ) ), 0, 64 ),
			'ip'                  => $ip,
			'consent'             => $consent ? 1 : 0,
			'created_at'          => $now,
		);

		$submission_id = $repo->insert( $data );

		if ( $submission_id <= 0 ) {
			$this->cleanup_files( $uploaded_paths );

			return $this->fail( __( 'The inquiry could not be saved. Please try again.', 'gm-product-core' ) );
		}

		$reference = sprintf( 'INQ-%s-%05d', current_time( 'Y' ), $submission_id );

		$repo->update( $submission_id, array( 'reference' => $reference ) );

		$repo->save_answers( $submission_id, $field_snapshot );
		$repo->save_products( $submission_id, $products );

		( new NoteRepository() )->add(
			$submission_id,
			0,
			'system',
			sprintf(
				/* translators: 1: 参考号 2: 来源页面 */
				__( 'Inquiry %1$s submitted from %2$s', 'gm-product-core' ),
				$reference,
				(string) ( $data['source_page_url'] ?: home_url( '/' ) )
			)
		);

		/**
		 * 询盘已保存。
		 *
		 * 邮件队列、追踪与后续自动化都应挂在这里；任何监听器失败都不能撤销询盘。
		 *
		 * @param int                 $submission_id 提交 ID。
		 * @param array<string,mixed> $form          表单定义。
		 * @param array<string,mixed> $values        清洗后的值。
		 */
		do_action( 'gm_inquiry_submitted', $submission_id, $this->form, $values );

		$message = (string) ( $this->form['success_message'] ?: __( 'Thank you — your inquiry has been received.', 'gm-product-core' ) );

		return array(
			'ok'            => true,
			'errors'        => array(),
			'message'       => $message,
			'submission_id' => $submission_id,
			'reference'     => $reference,
			'after_submit'  => (string) $this->form['after_submit'],
			'redirect_url'  => (string) $this->form['redirect_url'],
		);
	}

	/**
	 * 校验字段。
	 *
	 * @param array<string,mixed> $input 输入。
	 * @return array{0:array<string,mixed>,1:string[]}
	 */
	public function validate( array $input ): array {
		$values = array();
		$errors = array();

		foreach ( $this->form['fields'] as $field ) {
			$key   = (string) $field['key'];
			$type  = (string) $field['type'];
			$label = (string) $field['label'];
			$raw   = $input[ $key ] ?? null;

			if ( 'file' === $type ) {
				// 文件在 submit() 中统一处理。
				continue;
			}

			if ( 'checkbox' === $type ) {
				$list = is_array( $raw ) ? array_map( 'sanitize_text_field', array_map( 'strval', $raw ) ) : array();
				$list = array_values( array_intersect( $list, (array) $field['options'] ) );

				if ( ! empty( $field['required'] ) && ! $list ) {
					/* translators: %s: 字段名 */
					$errors[] = sprintf( __( '%s is required.', 'gm-product-core' ), $label );
				}

				$values[ $key ] = $list;
				continue;
			}

			if ( 'product_multi' === $type ) {
				$ids = is_array( $raw ) ? array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) ) : array();

				if ( ! empty( $field['required'] ) && ! $ids ) {
					/* translators: %s: 字段名 */
					$errors[] = sprintf( __( '%s is required.', 'gm-product-core' ), $label );
				}

				$values[ $key ] = $ids;
				continue;
			}

			$value = is_scalar( $raw ) ? trim( sanitize_textarea_field( (string) $raw ) ) : '';

			if ( 'textarea' !== $type ) {
				$value = trim( sanitize_text_field( $value ) );
			}

			if ( 'product_type' === $type ) {
				$types = ProductCatalog::types();

				if ( '' !== $value && ! isset( $types[ $value ] ) ) {
					$errors[] = __( 'Please choose a valid Product Type.', 'gm-product-core' );
					continue;
				}
			}

			if ( 'country' === $type && '' !== $value && ! Countries::valid( $value ) ) {
				$errors[] = __( 'Please choose a valid country.', 'gm-product-core' );
				continue;
			}

			if ( 'email' === $type && '' !== $value && ! is_email( $value ) ) {
				/* translators: %s: 字段名 */
				$errors[] = sprintf( __( '%s is not a valid email address.', 'gm-product-core' ), $label );
				continue;
			}

			if ( in_array( $type, array( 'select', 'radio' ), true ) && '' !== $value && ! in_array( $value, (array) $field['options'], true ) ) {
				$errors[] = __( 'Please choose a valid option.', 'gm-product-core' );
				continue;
			}

			$max = (int) ( $field['validation']['max'] ?? 0 );

			if ( $max > 0 && mb_strlen( $value ) > $max ) {
				/* translators: 1: 字段名 2: 长度 */
				$errors[] = sprintf( __( '%1$s must be %2$d characters or fewer.', 'gm-product-core' ), $label, $max );
				continue;
			}

			if ( ! empty( $field['required'] ) && '' === $value ) {
				/* translators: %s: 字段名 */
				$errors[] = sprintf( __( '%s is required.', 'gm-product-core' ), $label );
				continue;
			}

			$values[ $key ] = $value;
		}

		return array( $values, $errors );
	}

	/**
	 * Google Ads / UTM 归因快照。
	 *
	 * @param array<string,mixed> $input 输入。
	 * @return array<string,string>
	 */
	private function attribution( array $input ): array {
		$map = array(
			'gclid'        => 'gm_gclid',
			'gbraid'       => 'gm_gbraid',
			'wbraid'       => 'gm_wbraid',
			'utm_source'   => 'gm_utm_source',
			'utm_medium'   => 'gm_utm_medium',
			'utm_campaign' => 'gm_utm_campaign',
			'utm_term'     => 'gm_utm_term',
			'utm_content'  => 'gm_utm_content',
		);

		$out = array();

		foreach ( $map as $key => $field ) {
			$value = sanitize_text_field( (string) ( $input[ $field ] ?? '' ) );

			if ( '' !== $value ) {
				$out[ $key ] = mb_substr( $value, 0, 255 );
			}
		}

		$landing = esc_url_raw( (string) ( $input['gm_landing_page'] ?? $input['display_page_url'] ?? '' ) );

		if ( '' !== $landing ) {
			$out['landing_page'] = mb_substr( $landing, 0, 500 );
		}

		$referrer = esc_url_raw( (string) ( $input['referrer_url'] ?? '' ) );

		if ( '' !== $referrer ) {
			$out['referrer'] = mb_substr( $referrer, 0, 500 );
		}

		$out['captured_at'] = current_time( 'mysql' );

		return $out;
	}

	/**
	 * 产品快照。
	 *
	 * @param int[] $ids 产品 ID。
	 * @return array<int,array<string,mixed>>
	 */
	private function resolve_products( array $ids ): array {
		// ProductCatalog::snapshot() 只返回已发布且 post_type=gm_product 的记录。
		return ProductCatalog::snapshot( $ids );
	}

	/**
	 * 上传文件，返回 URL。
	 *
	 * @param array<string,mixed> $file $_FILES 条目。
	 * @return array{url:string,file:string}|\WP_Error
	 */
	private function upload( array $file ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$max_mb = max( 1, (int) Settings::get( 'submission.max_upload_mb', 8 ) );

		if ( (int) ( $file['size'] ?? 0 ) > $max_mb * MB_IN_BYTES ) {
			return new \WP_Error(
				'gm_inquiry_file_size',
				sprintf(
					/* translators: %d: MB */
					__( 'The uploaded file exceeds the %d MB limit.', 'gm-product-core' ),
					$max_mb
				)
			);
		}

		$allowed = array(
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'webp'     => 'image/webp',
			'pdf'      => 'application/pdf',
			'doc'      => 'application/msword',
			'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls'      => 'application/vnd.ms-excel',
			'xlsx'     => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		);

		$overrides = array(
			'test_form' => false,
			'mimes'     => $allowed,
		);

		$uploaded = wp_handle_upload( $file, $overrides );

		if ( ! is_array( $uploaded ) || isset( $uploaded['error'] ) ) {
			return new \WP_Error(
				'gm_inquiry_upload',
				(string) ( $uploaded['error'] ?? __( 'The file could not be uploaded.', 'gm-product-core' ) )
			);
		}

		return array(
			'url'  => (string) ( $uploaded['url'] ?? '' ),
			'file' => (string) ( $uploaded['file'] ?? '' ),
		);
	}

	/**
	 * 删除已上传的文件（提交失败时清理，避免留下孤儿文件）。
	 *
	 * @param string[] $paths 文件路径。
	 */
	private function cleanup_files( array $paths ): void {
		foreach ( $paths as $path ) {
			if ( '' === $path || ! is_file( $path ) ) {
				continue;
			}

			if ( function_exists( 'wp_delete_file' ) ) {
				wp_delete_file( $path );
			} else {
				@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
	}

	/**
	 * 客户端 IP。
	 */
	public function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';

		/**
		 * 过滤客户端 IP（用于 CDN / 反向代理场景）。
		 *
		 * 默认只信任 REMOTE_ADDR。若站点在 Cloudflare 等代理后面，
		 * 可在此钩子中返回真实访客 IP（务必先校验代理来源，避免被伪造）。
		 *
		 * @param string $ip REMOTE_ADDR。
		 */
		$ip = (string) apply_filters( 'gm_inquiry_client_ip', $ip );

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		return $ip;
	}

	/**
	 * 失败结构。
	 *
	 * @param string $message 消息。
	 * @param string $code    代码。
	 * @return array<string,mixed>
	 */
	private function fail( string $message, string $code = '' ): array {
		return array(
			'ok'            => false,
			'errors'        => array( $message ),
			'message'       => $message,
			'code'          => $code,
			'submission_id' => 0,
			'reference'     => '',
		);
	}
}
