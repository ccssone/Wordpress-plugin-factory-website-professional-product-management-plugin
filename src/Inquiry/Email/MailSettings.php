<?php
/**
 * 邮件账户设置与诊断。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Email Settings 页面的业务层。
 */
final class MailSettings {

	/**
	 * 常用服务商预设。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function presets(): array {
		return array(
			'netease' => array(
				'label'      => __( 'NetEase Enterprise Mail (recommended)', 'gm-product-core' ),
				'host'       => 'smtphz.qiye.163.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'help'       => __( 'Use the full mailbox address as username and a client authorization code as password. If the connection fails, choose Custom SMTP and try smtp.qiye.163.com.', 'gm-product-core' ),
			),
			'tencent' => array(
				'label'      => __( 'Tencent Exmail', 'gm-product-core' ),
				'host'       => 'smtp.exmail.qq.com',
				'port'       => 465,
				'encryption' => 'ssl',
				'help'       => __( 'Use the full mailbox address and its client-specific password.', 'gm-product-core' ),
			),
			'gmail'   => array(
				'label'      => __( 'Gmail / Google Workspace', 'gm-product-core' ),
				'host'       => 'smtp.gmail.com',
				'port'       => 587,
				'encryption' => 'tls',
				'help'       => __( 'Use an App Password; normal Google account passwords will be rejected.', 'gm-product-core' ),
			),
			'custom'  => array(
				'label'      => __( 'Custom SMTP', 'gm-product-core' ),
				'host'       => '',
				'port'       => 587,
				'encryption' => 'tls',
				'help'       => __( 'Enter the SMTP details supplied by your mail provider.', 'gm-product-core' ),
			),
		);
	}

	/**
	 * 读取配置（密码已解密，仅用于发送，不返回给页面）。
	 *
	 * @return array<string,mixed>
	 */
	public static function config(): array {
		$settings = Settings::email();
		$stored   = get_option( Settings::EMAIL_OPTION, array() );

		if ( ! is_array( $stored ) || ! array_key_exists( 'provider_preset', $stored ) ) {
			$settings['provider_preset'] = self::detect_preset(
				(string) ( $settings['host'] ?? '' ),
				(int) ( $settings['port'] ?? 0 ),
				(string) ( $settings['encryption'] ?? '' )
			);
		}

		$settings['password'] = CredentialVault::decrypt( (string) ( $settings['password'] ?? '' ) );

		return $settings;
	}

	/**
	 * 根据当前 host/port/encryption 反推预设。
	 *
	 * @param string $host       主机。
	 * @param int    $port       端口。
	 * @param string $encryption 加密方式。
	 */
	private static function detect_preset( string $host, int $port, string $encryption ): string {
		foreach ( self::presets() as $key => $preset ) {
			if ( 'custom' === $key ) {
				continue;
			}

			if ( $preset['host'] === $host && (int) $preset['port'] === $port && $preset['encryption'] === $encryption ) {
				return (string) $key;
			}
		}

		return 'custom';
	}

	/**
	 * 是否已配置可用发信账户。
	 */
	public static function is_configured(): bool {
		$settings = Settings::email();

		if ( 'wp_mail' === (string) $settings['mail_method'] ) {
			return '' !== (string) $settings['from_email'];
		}

		$auth_ok = empty( $settings['auth'] ) || ! empty( $settings['password_set'] );

		return '' !== (string) $settings['host']
			&& '' !== (string) $settings['from_email']
			&& $auth_ok;
	}

	/**
	 * 状态徽标。
	 *
	 * @return array{key:string,label:string}
	 */
	public static function status(): array {
		$settings = Settings::email();
		$key      = (string) ( $settings['status'] ?? 'not_configured' );

		if ( ! self::is_configured() ) {
			return array(
				'key'   => 'not_configured',
				'label' => __( 'Not Configured', 'gm-product-core' ),
			);
		}

		$labels = array(
			'not_configured' => __( 'Not Configured', 'gm-product-core' ),
			'configured'     => __( 'Configured', 'gm-product-core' ),
			'test_passed'    => __( 'Test Passed', 'gm-product-core' ),
			'test_failed'    => __( 'Test Failed', 'gm-product-core' ),
		);

		return array(
			'key'   => $key,
			'label' => $labels[ $key ] ?? __( 'Configured', 'gm-product-core' ),
		);
	}

	/**
	 * 保存设置。
	 *
	 * @param array<string,mixed> $input 原始输入。
	 * @return array{ok:bool,errors:string[]}
	 */
	public static function save( array $input ): array {
		$current = Settings::email();
		$errors  = array();

		$method = (string) ( $input['mail_method'] ?? 'smtp' );

		if ( ! in_array( $method, array( 'smtp', 'wp_mail' ), true ) ) {
			$method = 'smtp';
		}

		$host = sanitize_text_field( (string) ( $input['host'] ?? '' ) );
		$port = (int) ( $input['port'] ?? 587 );

		if ( $port < 1 || $port > 65535 ) {
			$port = 587;
		}

		$encryption = (string) ( $input['encryption'] ?? 'tls' );

		// 仅允许 TLS/SSL，避免 SMTP 凭据以明文传输。
		if ( ! in_array( $encryption, array( 'tls', 'ssl' ), true ) ) {
			$encryption = 'tls';
		}

		$presets = self::presets();
		$preset  = sanitize_key( (string) ( $input['provider_preset'] ?? 'custom' ) );

		if ( ! isset( $presets[ $preset ] ) ) {
			$preset = 'custom';
		}

		if ( 'custom' !== $preset && 'smtp' === $method ) {
			$host       = (string) $presets[ $preset ]['host'];
			$port       = (int) $presets[ $preset ]['port'];
			$encryption = (string) $presets[ $preset ]['encryption'];
		}

		$from_email = sanitize_email( (string) ( $input['from_email'] ?? '' ) );

		if ( '' !== $from_email && ! is_email( $from_email ) ) {
			$errors[] = __( 'From Email is not valid.', 'gm-product-core' );
		}

		$reply_to = sanitize_email( (string) ( $input['reply_to'] ?? '' ) );

		if ( '' !== $reply_to && ! is_email( $reply_to ) ) {
			$errors[] = __( 'Reply-To is not valid.', 'gm-product-core' );
		}

		$test_recipient = sanitize_email( (string) ( $input['test_recipient'] ?? '' ) );

		if ( 'smtp' === $method && '' === $host ) {
			$errors[] = __( 'SMTP Host is required.', 'gm-product-core' );
		}

		if ( 'smtp' === $method && '' === $from_email ) {
			$errors[] = __( 'From Email is required.', 'gm-product-core' );
		}

		$password = (string) ( $input['password'] ?? '' );
		$clear    = ! empty( $input['clear_password'] );

		$stored_password = (string) ( $current['password'] ?? '' );
		$password_set    = (bool) $current['password_set'];

		if ( $clear ) {
			$stored_password = '';
			$password_set    = false;
		} elseif ( '' !== $password ) {
			$stored_password = CredentialVault::encrypt( $password );
			$password_set    = '' !== $stored_password;
		}

		if ( 'smtp' === $method && ! $password_set && ! $errors ) {
			// 允许先保存基础配置，但状态会保持 Not Configured 并在界面提示。
			$password_set = false;
		}

		$status = 'not_configured';

		if ( 'wp_mail' === $method ) {
			$status = '' !== $from_email ? 'configured' : 'not_configured';
		} elseif ( '' !== $host && '' !== $from_email && ( ! empty( $input['auth'] ) ? $password_set : true ) ) {
			$status = 'configured';
		}

		$signature = array_key_exists( 'signature_html', $input )
			? wp_kses_post( (string) $input['signature_html'] )
			: (string) ( $current['signature_html'] ?? '' );
		$brand_name = array_key_exists( 'brand_name', $input )
			? sanitize_text_field( (string) $input['brand_name'] )
			: (string) ( $current['brand_name'] ?? 'Your Brand' );
		$website_url = array_key_exists( 'website_url', $input )
			? esc_url_raw( (string) $input['website_url'] )
			: (string) ( $current['website_url'] ?? '' );

		Settings::save_email(
			array(
				'provider_preset' => $preset,
				'mail_method'     => $method,
				'host'            => $host,
				'port'            => $port,
				'encryption'      => $encryption,
				'auth'            => ! empty( $input['auth'] ),
				'username'        => sanitize_text_field( (string) ( $input['username'] ?? '' ) ),
				'password'        => $stored_password,
				'password_set'    => $password_set,
				'from_name'       => sanitize_text_field( (string) ( $input['from_name'] ?? '' ) ),
				'from_email'      => $from_email,
				'reply_to'        => $reply_to,
				'brand_name'      => $brand_name,
				'website_url'     => $website_url,
				'test_recipient'  => $test_recipient,
				'signature_html'  => $signature,
				'status'          => $status,
				'last_test_result' => 'not_tested',
				'last_error'      => '',
			)
		);

		return array(
			'ok'     => ! $errors,
			'errors' => $errors,
		);
	}

	/**
	 * 测试连接。
	 *
	 * @return array{ok:bool,message:string}
	 */
	public static function test_connection(): array {
		$config = self::config();

		if ( 'smtp' !== (string) $config['mail_method'] ) {
			return self::record_test( false, __( 'Connection test is available for SMTP only. Switch Mail Method to SMTP to test credentials.', 'gm-product-core' ) );
		}

		if ( ! self::is_configured() ) {
			return self::record_test( false, __( 'SMTP is not fully configured. Fill in Host, From Email and Password first.', 'gm-product-core' ) );
		}

		$result = SmtpMailer::test_connection( $config );

		return self::record_test(
			$result->ok,
			$result->ok
				? __( 'SMTP connection succeeded. Now use Send Test Email to verify the account and password.', 'gm-product-core' )
				: $result->error
		);
	}

	/**
	 * 发送测试邮件。
	 *
	 * @param string $recipient 收件人。
	 * @return array{ok:bool,message:string}
	 */
	public static function send_test_email( string $recipient = '' ): array {
		$config    = self::config();
		$recipient = '' !== $recipient ? $recipient : (string) $config['test_recipient'];

		if ( '' === $recipient ) {
			$recipient = (string) $config['from_email'];
		}

		if ( ! is_email( $recipient ) ) {
			return self::record_test( false, __( 'Enter a valid Test Recipient.', 'gm-product-core' ) );
		}

		if ( ! self::is_configured() ) {
			return self::record_test( false, __( 'Email settings are not configured yet.', 'gm-product-core' ) );
		}

		$html = '<p>' . esc_html__( 'This is a test email from Inquiry & Forms.', 'gm-product-core' ) . '</p>'
			. '<p>' . esc_html__( 'If you received it, the sending account works.', 'gm-product-core' ) . '</p>'
			. '<p>' . esc_html( home_url( '/' ) ) . '</p>';

		$result = MailerFactory::make( $config )->send(
			array(
				'to'      => $recipient,
				'subject' => sprintf(
					/* translators: %s: 站点名 */
					__( '[%s] Inquiry test email', 'gm-product-core' ),
					wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES )
				),
				'html'    => $html,
			)
		);

		return self::record_test(
			$result->ok,
			$result->ok
				? sprintf(
					/* translators: %s: 邮箱 */
					__( 'Test email sent to %s.', 'gm-product-core' ),
					$recipient
				)
				: $result->error
		);
	}

	/**
	 * 记录测试结果。
	 *
	 * @param bool   $ok      结果。
	 * @param string $message 消息。
	 * @param bool   $failed_only 仅在失败时标记 Test Failed（连接测试成功时保持 Configured）。
	 * @return array{ok:bool,message:string}
	 */
	private static function record_test( bool $ok, string $message, bool $failed_only = false ): array {
		$clean = self::redact( $message );

		$status = 'not_configured';

		if ( $ok ) {
			$status = $failed_only ? 'configured' : 'test_passed';
		} elseif ( self::is_configured() ) {
			$status = 'test_failed';
		}

		Settings::save_email(
			array(
				'status'           => $status,
				'last_test_at'     => current_time( 'mysql' ),
				'last_test_result' => $ok ? 'passed' : 'failed',
				'last_error'       => $ok ? '' : $clean,
			)
		);

		return array(
			'ok'      => $ok,
			'message' => $clean,
		);
	}

	/**
	 * 脱敏错误信息。
	 *
	 * @param string $message 原文。
	 */
	public static function redact( string $message ): string {
		$message = (string) preg_replace( '/(pass(?:word)?|pwd|token|secret)\s*[=:]\s*\S+/i', '$1=***', $message );
		$message = (string) preg_replace( '#://[^@\s]+@#', '://***@', $message );
		$message = trim( wp_strip_all_tags( $message ) );

		if ( mb_strlen( $message ) > 300 ) {
			$message = mb_substr( $message, 0, 300 ) . '…';
		}

		return $message;
	}
}
