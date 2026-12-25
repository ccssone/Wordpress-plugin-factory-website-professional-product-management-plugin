<?php
/**
 * WordPress 默认邮件发送器（wp_mail / 主机 sendmail）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

defined( 'ABSPATH' ) || exit;

/**
 * wp_mail 包装：统一 Header 与错误捕获。
 */
class WpMailer implements MailerInterface {

	/**
	 * 发信配置。
	 *
	 * @var array<string,mixed>
	 */
	protected array $config;

	/**
	 * 构造。
	 *
	 * @param array<string,mixed> $config 配置。
	 */
	public function __construct( array $config ) {
		$this->config = $config;
	}

	/**
	 * 发送。
	 *
	 * @param array<string,mixed> $message 消息。
	 */
	public function send( array $message ): MailerResult {
		$to = trim( (string) ( $message['to'] ?? '' ) );

		// 支持逗号分隔的多个收件人（管理员通知可配置多个邮箱）。
		$recipients = array_values( array_filter( array_map( 'trim', explode( ',', $to ) ), 'is_email' ) );

		if ( ! $recipients ) {
			return MailerResult::failure( __( 'Invalid recipient email address.', 'gm-product-core' ) );
		}

		$to         = implode( ',', $recipients );
		$subject    = trim( str_replace( array( "\r", "\n" ), ' ', (string) ( $message['subject'] ?? '' ) ) );
		$html       = (string) ( $message['html'] ?? '' );
		$from_email = (string) ( $message['from_email'] ?? ( $this->config['from_email'] ?? '' ) );
		$from_name  = trim( str_replace( array( "\r", "\n" ), ' ', (string) ( $message['from_name'] ?? ( $this->config['from_name'] ?? '' ) ) ) );
		$reply_to   = (string) ( $message['reply_to'] ?? ( $this->config['reply_to'] ?? '' ) );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		if ( '' !== $from_email && is_email( $from_email ) ) {
			$headers[] = sprintf( 'From: %s <%s>', $from_name ? $from_name : $from_email, $from_email );
		}

		if ( '' !== $reply_to && is_email( $reply_to ) ) {
			$headers[] = sprintf( 'Reply-To: %s', $reply_to );
		}

		foreach ( (array) ( $message['cc'] ?? array() ) as $cc ) {
			if ( is_email( (string) $cc ) ) {
				$headers[] = 'Cc: ' . $cc;
			}
		}

		foreach ( (array) ( $message['bcc'] ?? array() ) as $bcc ) {
			if ( is_email( (string) $bcc ) ) {
				$headers[] = 'Bcc: ' . $bcc;
			}
		}

		$error = '';

		$capture = static function ( $wp_error ) use ( &$error ): void {
			if ( $wp_error instanceof \WP_Error ) {
				$error = (string) $wp_error->get_error_message();
			}
		};

		add_action( 'wp_mail_failed', $capture );

		$ok = false;

		try {
			$ok = wp_mail( $to, $subject, $html, $headers );
		} catch ( \Throwable $e ) {
			$error = $e->getMessage();
		}

		remove_action( 'wp_mail_failed', $capture );

		if ( ! $ok ) {
			return MailerResult::failure( MailSettings::redact( $error ?: __( 'wp_mail() returned false. Check the hosting mail configuration.', 'gm-product-core' ) ) );
		}

		return MailerResult::success();
	}
}
