<?php
/**
 * 询盘模块设置。
 *
 * 拆分为三个 Option：
 * - gm_inquiry_settings       提交 / 隐私 / 默认表单
 * - gm_inquiry_email_settings 发信账户（密码加密存储）
 * - gm_inquiry_notifications  通知规则
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry;

defined( 'ABSPATH' ) || exit;

/**
 * 结构化设置访问器。
 */
final class Settings {

	/**
	 * 主设置 Option。
	 */
	public const OPTION = 'gm_inquiry_settings';

	/**
	 * 邮件账户 Option。
	 */
	public const EMAIL_OPTION = 'gm_inquiry_email_settings';

	/**
	 * 通知规则 Option。
	 */
	public const NOTIFICATIONS_OPTION = 'gm_inquiry_notifications';

	/**
	 * 产品类型 → 表单映射。
	 */
	public const TYPE_FORMS_OPTION = 'gm_inquiry_type_forms';

	/**
	 * 默认设置。
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'default_form_id' => 0,
			'submission'      => array(
				'rate_limit'    => 5,
				'rate_window'   => 10,
				'daily_limit'   => 5,
				'honeypot'      => true,
				'captcha'       => 'math',
				'max_upload_mb' => 8,
				'privacy_url'   => '',
			),
			'tracking'        => array(
				'consent_provider'      => 'auto',
				'consent_mode'          => 'builtin',
				'banner_text'           => '',
				'unknown_means_no'      => true,
				'stop_on_withdrawal'    => true,
				'events_only_after_consent' => true,
				'store_raw_ua'          => false,
				'geoip_country_only'    => true,
				'disable_fingerprint'   => true,
				'event_retention_days'  => 90,
				'ip_retention_days'     => 30,
			),
		);
	}

	/**
	 * 读取主设置（与默认值递归合并）。
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return self::merge( self::defaults(), $stored );
	}

	/**
	 * 点号路径读取。
	 *
	 * @param string $path    如 submission.honeypot。
	 * @param mixed  $default 缺省值。
	 * @return mixed
	 */
	public static function get( string $path, mixed $default = null ): mixed {
		$value = self::all();

		foreach ( explode( '.', $path ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $default;
			}

			$value = $value[ $segment ];
		}

		return $value;
	}

	/**
	 * 保存主设置（深合并）。
	 *
	 * @param array<string,mixed> $patch 补丁。
	 */
	public static function save( array $patch ): void {
		update_option( self::OPTION, self::merge( self::all(), $patch ) );
	}

	/**
	 * 默认表单 ID。
	 */
	public static function default_form_id(): int {
		return (int) self::get( 'default_form_id', 0 );
	}

	/**
	 * 设置默认表单 ID。
	 *
	 * @param int $form_id 表单 ID。
	 */
	public static function set_default_form_id( int $form_id ): void {
		$all                    = self::all();
		$all['default_form_id'] = max( 0, $form_id );

		update_option( self::OPTION, $all );
	}

	/**
	 * 邮件账户设置。
	 *
	 * @return array<string,mixed>
	 */
	public static function email(): array {
		$defaults = array(
			'provider_preset'  => 'netease',
			'mail_method'     => 'smtp',
			'host'            => 'smtphz.qiye.163.com',
			'port'            => 465,
			'encryption'      => 'ssl',
			'auth'            => true,
			'username'        => '',
			'password'        => '',
			'password_set'    => false,
			'from_name'       => 'Your Brand',
			'from_email'      => '',
			'reply_to'        => '',
			'brand_name'      => 'Your Brand',
			'website_url'     => '',
			'signature_html'  => "Best regards,<br><strong>Sales Team</strong>",
			'test_recipient'  => '',
			'status'          => 'not_configured',
			'last_test_at'    => '',
			'last_test_result' => 'not_tested',
			'last_error'      => '',
		);

		$stored = get_option( self::EMAIL_OPTION, array() );

		return self::merge( $defaults, is_array( $stored ) ? $stored : array() );
	}

	/**
	 * 保存邮件设置。
	 *
	 * @param array<string,mixed> $values 新值。
	 */
	public static function save_email( array $values ): void {
		update_option( self::EMAIL_OPTION, self::merge( self::email(), $values ) );
	}

	/**
	 * 通知规则。
	 *
	 * @return array<string,mixed>
	 */
	public static function notifications(): array {
		$defaults = array(
			'admin'    => array(
				'enabled'          => true,
				'recipients'       => '',
				'cc'               => '',
				'bcc'              => '',
				'subject'          => 'New Inquiry: {{inquiry_id}}',
				'body'             => "{{customer_name}} · {{products}} · {{purchase_quantity}} · {{destination_country}} · {{source_page}}\n\n{{admin_inquiry_url}}",
				'include_details'  => true,
				'include_source'   => true,
				'include_visitor'  => false,
			),
			'customer' => array(
				'enabled' => true,
				'subject' => 'Thank You for Your Inquiry – {{inquiry_id}}',
				'body'    => "Dear {{customer_name}},\n\nThank you for contacting us. We have successfully received your inquiry and our team will review your requirements shortly.",
			),
		);

		$stored = get_option( self::NOTIFICATIONS_OPTION, array() );

		return self::merge( $defaults, is_array( $stored ) ? $stored : array() );
	}

	/**
	 * 保存通知规则。
	 *
	 * @param array<string,mixed> $patch 补丁。
	 */
	public static function save_notifications( array $patch ): void {
		update_option( self::NOTIFICATIONS_OPTION, self::merge( self::notifications(), $patch ) );
	}

	/**
	 * 产品类型 → 表单 ID 映射。
	 *
	 * @return array<string,int>
	 */
	public static function type_forms(): array {
		$stored = get_option( self::TYPE_FORMS_OPTION, array() );

		return is_array( $stored ) ? array_map( 'intval', $stored ) : array();
	}

	/**
	 * 保存某个产品类型的表单关联。
	 *
	 * @param string $type_key 类型 Key。
	 * @param int    $form_id  表单 ID（0 = 回退标准表单）。
	 */
	public static function set_type_form( string $type_key, int $form_id ): void {
		$map = self::type_forms();

		if ( $form_id > 0 ) {
			$map[ $type_key ] = $form_id;
		} else {
			unset( $map[ $type_key ] );
		}

		update_option( self::TYPE_FORMS_OPTION, $map );
	}

	/**
	 * 递归合并数组（后者覆盖前者）。
	 *
	 * @param array<string,mixed> $base   基准。
	 * @param array<string,mixed> $patch  补丁。
	 * @return array<string,mixed>
	 */
	public static function merge( array $base, array $patch ): array {
		foreach ( $patch as $key => $value ) {
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) ) {
				$base[ $key ] = self::merge( $base[ $key ], $value );
				continue;
			}

			$base[ $key ] = $value;
		}

		return $base;
	}
}
