<?php
/**
 * 发送器工厂。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

defined( 'ABSPATH' ) || exit;

/**
 * 按后台配置选择发送器。
 */
final class MailerFactory {

	/**
	 * 创建。
	 *
	 * @param array<string,mixed>|null $config 覆盖配置。
	 */
	public static function make( ?array $config = null ): MailerInterface {
		$config = $config ?? MailSettings::config();

		if ( 'wp_mail' === (string) ( $config['mail_method'] ?? 'smtp' ) ) {
			return new WpMailer( $config );
		}

		return new SmtpMailer( $config );
	}
}
