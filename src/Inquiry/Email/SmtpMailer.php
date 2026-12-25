<?php
/**
 * SMTP 发送器。
 *
 * 通过 wp_mail + phpmailer_init 注入 SMTP 账户，避免自行拼装 MIME。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

defined( 'ABSPATH' ) || exit;

/**
 * SMTP 邮件。
 */
final class SmtpMailer extends WpMailer {

	/**
	 * 发送。
	 *
	 * @param array<string,mixed> $message 消息。
	 */
	public function send( array $message ): MailerResult {
		$configure = function ( $phpmailer ): void {
			self::apply( $phpmailer, $this->config );
		};

		add_action( 'phpmailer_init', $configure );

		$result = parent::send( $message );

		remove_action( 'phpmailer_init', $configure );

		return $result;
	}

	/**
	 * 把配置写入 PHPMailer。
	 *
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer PHPMailer。
	 * @param array<string,mixed>            $config    配置。
	 */
	public static function apply( $phpmailer, array $config ): void {
		$host = (string) ( $config['host'] ?? '' );

		if ( '' === $host ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host       = $host;
		$phpmailer->Port       = (int) ( $config['port'] ?? 587 );
		$phpmailer->SMTPAuth   = ! empty( $config['auth'] );
		$phpmailer->Username   = (string) ( $config['username'] ?? '' );
		$phpmailer->Password   = (string) ( $config['password'] ?? '' );
		$phpmailer->SMTPAutoTLS = false;
		$phpmailer->Timeout    = 20;

		$encryption = (string) ( $config['encryption'] ?? 'tls' );

		// 只允许 TLS/SSL；未配置或旧配置为 none 时也回退到 TLS，避免明文传输凭据。
		$phpmailer->SMTPSecure = 'ssl' === $encryption ? 'ssl' : 'tls';
	}

	/**
	 * 测试 SMTP 连接（不发送邮件）。
	 *
	 * @param array<string,mixed> $config 配置。
	 * @return MailerResult
	 */
	public static function test_connection( array $config ): MailerResult {
		if ( ! class_exists( '\PHPMailer\PHPMailer\PHPMailer' ) ) {
			require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
			require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
			require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
		}

		if ( ! class_exists( '\PHPMailer\PHPMailer\PHPMailer' ) ) {
			return MailerResult::failure( __( 'PHPMailer is not available on this site.', 'gm-product-core' ) );
		}

		if ( '' === (string) ( $config['host'] ?? '' ) ) {
			return MailerResult::failure( __( 'SMTP Host is required.', 'gm-product-core' ) );
		}

		$host_error = self::validate_test_host( (string) $config['host'] );

		if ( null !== $host_error ) {
			return MailerResult::failure( $host_error );
		}

		$mail = new \PHPMailer\PHPMailer\PHPMailer( true );

		try {
			self::apply( $mail, $config );
			$mail->SMTPDebug   = 0;
			$mail->Timeout     = 15;
			$mail->SMTPAutoTLS = false;
			$mail->smtpConnect();
			$mail->smtpClose();

			return MailerResult::success();
		} catch ( \Throwable $e ) {
			return MailerResult::failure( MailSettings::redact( $e->getMessage() ) );
		}
	}

	/**
	 * 校验测试连接的目标主机，防止被用来探测内网/保留地址。
	 *
	 * @param string $host 主机名或 IP。
	 * @return string|null 错误消息；null 表示通过。
	 */
	private static function validate_test_host( string $host ): ?string {
		$host = trim( $host, " \t\n\r\0\x0B[]" );

		if ( '' === $host ) {
			return __( 'SMTP Host is required.', 'gm-product-core' );
		}

		// 允许站点通过过滤器显式放开内网 SMTP（例如企业内网邮件网关）。
		if ( (bool) apply_filters( 'gm_inquiry_allow_private_smtp_test', false ) ) {
			return null;
		}

		$ips = array();

		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$ips[] = $host;
		} else {
			$ipv4 = gethostbynamel( $host );

			if ( is_array( $ipv4 ) ) {
				$ips = array_merge( $ips, $ipv4 );
			}

			$records = function_exists( 'dns_get_record' ) ? @dns_get_record( $host, DNS_AAAA ) : array(); // phpcs:ignore WordPress.PHP.NoSilencedErrors

			if ( is_array( $records ) ) {
				foreach ( $records as $record ) {
					if ( ! empty( $record['ipv6'] ) ) {
						$ips[] = (string) $record['ipv6'];
					}
				}
			}
		}

		if ( empty( $ips ) ) {
			return __( 'SMTP host could not be resolved to a public IP address.', 'gm-product-core' );
		}

		foreach ( $ips as $ip ) {
			if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return __( 'SMTP host must resolve to a public IP address. Internal or reserved addresses are not allowed for connection tests.', 'gm-product-core' );
			}
		}

		return null;
	}
}
