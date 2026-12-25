<?php
/**
 * 表单业务规则。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Inquiry\Repositories\FormRepository;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 表单定义、字段校验、标准模板与版本管理。
 */
final class FormService {

	/**
	 * 标准表单 Option。
	 */
	public const STANDARD_OPTION = 'gm_inquiry_standard_form_id';

	/**
	 * 字段类型。
	 *
	 * @return array<string,string>
	 */
	public static function field_types(): array {
		return array(
			'text'          => __( 'Text', 'gm-product-core' ),
			'email'         => __( 'Email', 'gm-product-core' ),
			'number'        => __( 'Number', 'gm-product-core' ),
			'textarea'      => __( 'Textarea', 'gm-product-core' ),
			'select'        => __( 'Select', 'gm-product-core' ),
			'radio'         => __( 'Radio', 'gm-product-core' ),
			'checkbox'      => __( 'Checkbox', 'gm-product-core' ),
			'country'       => __( 'Country', 'gm-product-core' ),
			'product_type'  => __( 'Product Type', 'gm-product-core' ),
			'product_multi' => __( 'Product Multi-select', 'gm-product-core' ),
			'file'          => __( 'File Upload', 'gm-product-core' ),
			'hidden'        => __( 'Hidden', 'gm-product-core' ),
		);
	}

	/**
	 * 保留字段 Key，不允许自定义字段占用。
	 *
	 * @return string[]
	 */
	public static function reserved_keys(): array {
		return array(
			'form_id',
			'form_version',
			'nonce',
			'gm_nonce',
			'form_instance_id',
			'display_page_url',
			'display_page_title',
			'inquiry_page_url',
			'inquiry_page_title',
			'referrer_url',
			'visitor_id',
			'session_id',
			'consent',
			'honeypot',
			'gm_hp',
			'gm_captcha_answer',
			'gm_captcha_token',
			'gm_gclid',
			'gm_gbraid',
			'gm_wbraid',
			'gm_utm_source',
			'gm_utm_medium',
			'gm_utm_campaign',
			'gm_utm_term',
			'gm_utm_content',
			'gm_landing_page',
		);
	}

	/**
	 * 空字段定义。
	 *
	 * @return array<string,mixed>
	 */
	public static function empty_field(): array {
		return array(
			'key'         => '',
			'label'       => '',
			'type'        => 'text',
			'placeholder' => '',
			'help'        => '',
			'required'    => false,
			'default'     => '',
			'options'     => array(),
			'width'       => 'full',
			'validation'  => array(),
		);
	}

	/**
	 * 标准询盘字段。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function standard_fields(): array {
		return array(
			array(
				'key'         => 'customer_name',
				'label'       => __( 'Customer Name', 'gm-product-core' ),
				'type'        => 'text',
				'placeholder' => '',
				'help'        => '',
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array( 'max' => 190 ),
			),
			array(
				'key'         => 'customer_email',
				'label'       => __( 'Customer Email', 'gm-product-core' ),
				'type'        => 'email',
				'placeholder' => '',
				'help'        => '',
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array( 'max' => 190 ),
			),
			array(
				'key'         => 'company_name',
				'label'       => __( 'Company Name', 'gm-product-core' ),
				'type'        => 'text',
				'placeholder' => '',
				'help'        => __( 'Optional. Adding your company name helps us reply faster.', 'gm-product-core' ),
				'required'    => false,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array( 'max' => 190 ),
			),
			array(
				'key'         => 'phone',
				'label'       => __( 'Phone / WhatsApp', 'gm-product-core' ),
				'type'        => 'text',
				'placeholder' => '',
				'help'        => __( 'Optional. WhatsApp is the fastest — we usually reply within 1 hour.', 'gm-product-core' ),
				'required'    => false,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array( 'max' => 60 ),
			),
			array(
				'key'         => 'product_type',
				'label'       => __( 'Product Type', 'gm-product-core' ),
				'type'        => 'product_type',
				'placeholder' => '',
				'help'        => '',
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array(),
			),
			array(
				'key'         => 'inquiry_products',
				'label'       => __( 'Inquiry Products', 'gm-product-core' ),
				'type'        => 'product_multi',
				'placeholder' => '',
				'help'        => __( 'Select products from the Product Management library.', 'gm-product-core' ),
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array(),
			),
			array(
				'key'         => 'purchase_quantity',
				'label'       => __( 'Purchase Quantity', 'gm-product-core' ),
				'type'        => 'text',
				'placeholder' => '10,000 pcs',
				'help'        => __( 'Free text: e.g. 10,000 pcs / 5,000 sets / Monthly requirement: 50,000 pcs.', 'gm-product-core' ),
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array( 'max' => 120 ),
			),
			array(
				'key'         => 'destination_country',
				'label'       => __( 'Destination Country', 'gm-product-core' ),
				'type'        => 'country',
				'placeholder' => '',
				'help'        => '',
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array(),
			),
			array(
				'key'         => 'postal_code',
				'label'       => __( 'Postal Code', 'gm-product-core' ),
				'type'        => 'text',
				'placeholder' => '',
				'help'        => '',
				'required'    => false,
				'default'     => '',
				'options'     => array(),
				'width'       => 'half',
				'validation'  => array( 'max' => 40 ),
			),
			array(
				'key'         => 'requirements',
				'label'       => __( 'Requirements', 'gm-product-core' ),
				'type'        => 'textarea',
				'placeholder' => __( 'If you need a customized battery pack, please tell us the required voltage, capacity, cell type and protection board specifications.', 'gm-product-core' ),
				'help'        => '',
				'required'    => true,
				'default'     => '',
				'options'     => array(),
				'width'       => 'full',
				'validation'  => array( 'max' => 5000 ),
			),
		);
	}

	/**
	 * 标准表单定义。
	 *
	 * @return array<string,mixed>
	 */
	public static function standard_definition(): array {
		return array(
			'name'            => __( 'Standard Inquiry Form', 'gm-product-core' ),
			'status'          => 'published',
			'display_mode'    => 'both',
			'after_submit'    => 'success_message',
			'success_message' => __( 'Thank you — your inquiry has been received. Our sales team will reply within one business day.', 'gm-product-core' ),
			'redirect_url'    => '',
			'fields'          => self::standard_fields(),
			'settings'        => array(
				'submit_text'  => __( 'Submit Inquiry', 'gm-product-core' ),
				'consent_text' => __( 'I agree to be contacted about this inquiry.', 'gm-product-core' ),
				'notifications' => array( 'mode' => 'inherit' ),
			),
		);
	}

	/**
	 * 确保标准表单存在，返回 ID。
	 */
	public static function ensure_standard_form(): int {
		$repo = new FormRepository();
		$id   = (int) get_option( self::STANDARD_OPTION, 0 );

		if ( $id > 0 && is_array( $repo->find( $id ) ) ) {
			return $id;
		}

		$forms = $repo->all( array( 'search' => 'Standard Inquiry Form', 'include_disabled' => true ) );

		foreach ( $forms as $form ) {
			if ( 'Standard Inquiry Form' === (string) $form['name'] ) {
				update_option( self::STANDARD_OPTION, (int) $form['id'], false );

				return (int) $form['id'];
			}
		}

		$definition          = self::standard_definition();
		$definition['name']  = (string) $definition['name'];
		$id                  = $repo->insert( $definition );

		if ( $id > 0 ) {
			update_option( self::STANDARD_OPTION, $id, false );

			if ( Settings::default_form_id() <= 0 ) {
				Settings::set_default_form_id( $id );
			}
		}

		return $id;
	}

	/**
	 * 给已有标准表单补齐新版本新增的标准字段。
	 *
	 * 只修改标准表单；自定义表单不做任何字段注入。
	 */
	public static function upgrade_standard_form(): void {
		$form_id = (int) get_option( self::STANDARD_OPTION, 0 );
		$repo    = new FormRepository();
		$form    = $form_id > 0 ? $repo->find( $form_id ) : null;

		if ( ! is_array( $form ) ) {
			return;
		}

		$existing = array();

		foreach ( (array) $form['fields'] as $field ) {
			if ( isset( $field['key'] ) ) {
				$existing[ (string) $field['key'] ] = $field;
			}
		}

		$ordered       = array();

		foreach ( self::standard_fields() as $standard ) {
			$key       = (string) $standard['key'];
			$ordered[] = $existing[ $key ] ?? $standard;
			unset( $existing[ $key ] );
		}

		// 保留标准表单里管理员自行追加的字段。
		foreach ( $existing as $field ) {
			$ordered[] = $field;
		}

		if ( wp_json_encode( $ordered ) === wp_json_encode( $form['fields'] ) ) {
			return;
		}

		$repo->update(
			(int) $form['id'],
			array(
				'fields'       => $ordered,
				'form_version' => (int) $form['form_version'] + 1,
			)
		);
	}

	/**
	 * 表单选择项。
	 *
	 * @param bool $published_only 只列已发布。
	 * @return array<int,string>
	 */
	public static function choices( bool $published_only = false ): array {		$repo = new FormRepository();

		$forms = $published_only
			? $repo->published()
			: $repo->all( array( 'include_disabled' => true ) );

		$out = array();

		foreach ( $forms as $form ) {
			$out[ (int) $form['id'] ] = (string) $form['name'] . ' (#' . (int) $form['id'] . ')';
		}

		return $out;
	}

	/**
	 * 读取可供前台使用的表单：必须 published 且字段非空。
	 *
	 * @param int $form_id 表单 ID。
	 * @return array<string,mixed>|null
	 */
	public function find_published( int $form_id ): ?array {
		$form = ( new FormRepository() )->find( $form_id );

		if ( ! is_array( $form ) ) {
			return null;
		}

		if ( 'published' !== (string) $form['status'] || ! $form['fields'] ) {
			return null;
		}

		return $form;
	}

	/**
	 * 保存表单（后台）。
	 *
	 * @param int                 $form_id 0 = 新建。
	 * @param array<string,mixed> $data    已清洗数据。
	 * @return array{id:int,errors:string[]}
	 */
	public function save( int $form_id, array $data ): array {
		$repo   = new FormRepository();
		$errors = array();

		$existing = $form_id > 0 ? $repo->find( $form_id ) : null;

		if ( $form_id > 0 && ! is_array( $existing ) ) {
			return array( 'id' => 0, 'errors' => array( __( 'Form not found.', 'gm-product-core' ) ) );
		}

		list( $fields, $field_errors ) = self::sanitize_fields( (array) ( $data['fields'] ?? array() ) );

		$errors = array_merge( $errors, $field_errors );

		$name = trim( (string) ( $data['name'] ?? '' ) );

		if ( '' === $name ) {
			$errors[] = __( 'Form name is required.', 'gm-product-core' );
		}

		$status = (string) ( $data['status'] ?? 'draft' );

		if ( ! in_array( $status, array( 'draft', 'published', 'disabled' ), true ) ) {
			$status = 'draft';
		}

		$display = (string) ( $data['display_mode'] ?? 'inline' );

		if ( ! in_array( $display, array( 'inline', 'popup', 'both' ), true ) ) {
			$display = 'inline';
		}

		$after = (string) ( $data['after_submit'] ?? 'success_message' );

		if ( ! in_array( $after, array( 'success_message', 'redirect', 'thank_you' ), true ) ) {
			$after = 'success_message';
		}

		$redirect = (string) ( $data['redirect_url'] ?? '' );

		if ( 'redirect' === $after && '' === $redirect ) {
			$errors[] = __( 'Redirect URL is required when After Submit is Redirect.', 'gm-product-core' );
		}

		if ( $errors ) {
			return array( 'id' => $form_id, 'errors' => $errors );
		}

		$version = is_array( $existing ) ? (int) $existing['form_version'] : 1;

		$fields_changed = ! is_array( $existing )
			|| wp_json_encode( $existing['fields'] ) !== wp_json_encode( $fields )
			|| (string) $existing['display_mode'] !== $display;

		if ( is_array( $existing ) && $fields_changed ) {
			++$version;
		}

		$settings = is_array( $existing ) ? (array) $existing['settings'] : array();
		$settings = array_merge(
			$settings,
			array(
				'submit_text'   => (string) ( $data['submit_text'] ?? ( $settings['submit_text'] ?? __( 'Submit Inquiry', 'gm-product-core' ) ) ),
				'consent_text'  => (string) ( $data['consent_text'] ?? ( $settings['consent_text'] ?? '' ) ),
				'privacy_url'   => (string) ( $data['privacy_url'] ?? ( $settings['privacy_url'] ?? '' ) ),
			)
		);

		$payload = array(
			'name'            => $name,
			'status'          => $status,
			'display_mode'    => $display,
			'after_submit'    => $after,
			'success_message' => (string) ( $data['success_message'] ?? '' ),
			'redirect_url'    => esc_url_raw( $redirect ),
			'form_version'    => $version,
			'fields'          => $fields,
			'settings'        => $settings,
		);

		if ( is_array( $existing ) ) {
			$repo->update( (int) $existing['id'], $payload );

			return array( 'id' => (int) $existing['id'], 'errors' => array() );
		}

		$id = $repo->insert( $payload );

		return array( 'id' => $id, 'errors' => array() );
	}

	/**
	 * 复制表单。
	 *
	 * @param int $form_id 表单 ID。
	 * @return int 新表单 ID；0 = 失败。
	 */
	public function duplicate( int $form_id ): int {
		$repo = new FormRepository();
		$form = $repo->find( $form_id );

		if ( ! is_array( $form ) ) {
			return 0;
		}

		$new_id = $repo->insert(
			array(
				'name'            => (string) $form['name'] . ' (Copy)',
				'status'          => 'draft',
				'display_mode'    => (string) $form['display_mode'],
				'after_submit'    => (string) $form['after_submit'],
				'success_message' => (string) $form['success_message'],
				'redirect_url'    => (string) $form['redirect_url'],
				'form_version'    => 1,
				'fields'          => $form['fields'],
				'settings'        => $form['settings'],
				'created_by'      => get_current_user_id(),
			)
		);

		return (int) $new_id;
	}

	/**
	 * 表单能否删除（有提交记录时只能禁用）。
	 *
	 * @param int $form_id 表单 ID。
	 */
	public function can_delete( int $form_id ): bool {
		global $wpdb;

		$table = \GMProductCore\Inquiry\Database\InquirySchema::table( 'gm_form_submissions' );

		$count = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE form_id = %d", $form_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		return 0 === $count;
	}

	/**
	 * 清洗字段列表。
	 *
	 * @param array<int,mixed> $raw 原始字段。
	 * @return array{0:array<int,array<string,mixed>>,1:string[]}
	 */
	public static function sanitize_fields( array $raw ): array {
		$types  = array_keys( self::field_types() );
		$keys   = array();
		$fields = array();
		$errors = array();
		$index  = 0;

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$index++;

			$label = trim( sanitize_text_field( (string) ( $item['label'] ?? '' ) ) );
			$key   = sanitize_key( (string) ( $item['key'] ?? '' ) );
			$type  = (string) ( $item['type'] ?? 'text' );

			if ( ! in_array( $type, $types, true ) ) {
				$type = 'text';
			}

			if ( '' === $label ) {
				/* translators: %d: 行号 */
				$errors[] = sprintf( __( 'Field #%d: label is required.', 'gm-product-core' ), $index );
				continue;
			}

			if ( '' === $key ) {
				$key = 'field_' . $index;
			}

			if ( ! preg_match( '/^[a-z0-9_]{2,60}$/', $key ) ) {
				/* translators: %s: 字段 Key */
				$errors[] = sprintf( __( 'Field key “%s” is invalid. Use lowercase letters, numbers and underscores.', 'gm-product-core' ), $key );
				continue;
			}

			if ( in_array( $key, self::reserved_keys(), true ) ) {
				/* translators: %s: 字段 Key */
				$errors[] = sprintf( __( 'Field key “%s” is reserved.', 'gm-product-core' ), $key );
				continue;
			}

			if ( isset( $keys[ $key ] ) ) {
				/* translators: %s: 字段 Key */
				$errors[] = sprintf( __( 'Duplicate field key “%s”.', 'gm-product-core' ), $key );
				continue;
			}

			$keys[ $key ] = true;

			$options = $item['options'] ?? array();

			if ( is_string( $options ) ) {
				$options = preg_split( '/[\r\n]+/', $options ) ?: array();
			}

			$options = array_values(
				array_filter(
					array_map(
						static fn ( $value ) => trim( sanitize_text_field( (string) $value ) ),
						(array) $options
					),
					static fn ( $value ) => '' !== $value
				)
			);

			if ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) && ! $options ) {
				/* translators: %s: 字段名称 */
				$errors[] = sprintf( __( 'Field “%s”: at least one option is required.', 'gm-product-core' ), $label );
				continue;
			}

			$max = (int) ( $item['validation']['max'] ?? 0 );

			$fields[] = array(
				'key'         => $key,
				'label'       => $label,
				'type'        => $type,
				'placeholder' => sanitize_text_field( (string) ( $item['placeholder'] ?? '' ) ),
				'help'        => sanitize_textarea_field( (string) ( $item['help'] ?? '' ) ),
				'required'    => ! empty( $item['required'] ),
				'default'     => sanitize_text_field( (string) ( $item['default'] ?? '' ) ),
				'options'     => $options,
				'width'       => 'half' === (string) ( $item['width'] ?? 'full' ) ? 'half' : 'full',
				'validation'  => $max > 0 ? array( 'max' => $max ) : array(),
			);
		}

		if ( ! $fields ) {
			$errors[] = __( 'At least one field is required.', 'gm-product-core' );
		}

		$special = array();

		foreach ( $fields as $field ) {
			if ( in_array( $field['type'], array( 'product_type', 'product_multi' ), true ) ) {
				$special[ $field['type'] ] = ( $special[ $field['type'] ] ?? 0 ) + 1;
			}
		}

		foreach ( $special as $type => $count ) {
			if ( $count > 1 ) {
				$errors[] = sprintf(
					/* translators: %s: 字段类型 */
					__( 'Only one “%s” field is allowed per form.', 'gm-product-core' ),
					self::field_types()[ $type ] ?? $type
				);
			}
		}

		return array( $fields, $errors );
	}
}
