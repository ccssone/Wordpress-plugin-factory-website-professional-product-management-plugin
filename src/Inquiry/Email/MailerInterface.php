<?php
/**
 * 邮件发送器契约。
 *
 * 为 SendGrid / Brevo / SES 等 API Mailer 预留。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

defined( 'ABSPATH' ) || exit;

/**
 * 发送器接口。
 */
interface MailerInterface {

	/**
	 * 发送。
	 *
	 * @param array<string,mixed> $message 消息：to / cc / bcc / subject / html / text / reply_to / from_name / from_email。
	 */
	public function send( array $message ): MailerResult;
}
