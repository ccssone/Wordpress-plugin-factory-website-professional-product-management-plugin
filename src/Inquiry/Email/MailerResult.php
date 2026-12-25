<?php
/**
 * 邮件发送结果。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

defined( 'ABSPATH' ) || exit;

/**
 * 值对象。
 */
final class MailerResult {

	/**
	 * 构造。
	 *
	 * @param bool   $ok      是否成功。
	 * @param string $error   脱敏错误。
	 * @param string $message_id 服务商消息 ID。
	 */
	public function __construct(
		public readonly bool $ok,
		public readonly string $error = '',
		public readonly string $message_id = ''
	) {}

	/**
	 * 成功。
	 *
	 * @param string $message_id 消息 ID。
	 */
	public static function success( string $message_id = '' ): self {
		return new self( true, '', $message_id );
	}

	/**
	 * 失败。
	 *
	 * @param string $error 错误。
	 */
	public static function failure( string $error ): self {
		return new self( false, $error );
	}
}
