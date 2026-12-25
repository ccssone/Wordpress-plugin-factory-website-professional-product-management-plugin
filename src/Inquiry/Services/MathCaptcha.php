<?php
/**
 * 简单数学验证码。
 *
 * 无状态实现：token = 过期时间 | HMAC(form_id + 答案 + 过期时间)，
 * 不写数据库、不依赖会话，适合高并发表单。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 加法 / 减法验证码。
 */
final class MathCaptcha {

	/**
	 * 有效期（秒）。
	 */
	public const TTL = 1800;

	/**
	 * 是否启用。
	 */
	public static function enabled(): bool {
		return 'math' === (string) Settings::get( 'submission.captcha', 'math' );
	}

	/**
	 * 生成挑战。
	 *
	 * @param int $form_id 表单 ID。
	 * @return array{question:string,token:string}
	 */
	public static function challenge( int $form_id ): array {
		$a = wp_rand( 1, 9 );
		$b = wp_rand( 1, 9 );

		if ( 0 === wp_rand( 0, 1 ) && $a >= $b ) {
			$answer   = $a - $b;
			$question = sprintf(
				/* translators: 1: 数字 2: 数字 */
				__( 'What is %1$d − %2$d?', 'gm-product-core' ),
				$a,
				$b
			);
		} else {
			$answer   = $a + $b;
			$question = sprintf(
				/* translators: 1: 数字 2: 数字 */
				__( 'What is %1$d + %2$d?', 'gm-product-core' ),
				$a,
				$b
			);
		}

		$expires = time() + self::TTL;
		$sign    = hash_hmac( 'sha256', $form_id . '|' . $answer . '|' . $expires, wp_salt( 'auth' ) );

		return array(
			'question' => $question,
			'token'    => $expires . '|' . $sign,
		);
	}

	/**
	 * 校验用户答案。
	 *
	 * @param string $token  隐藏 token。
	 * @param string $answer 用户答案。
	 * @param int    $form_id 表单 ID。
	 */
	public static function verify( string $token, string $answer, int $form_id ): bool {
		$answer = trim( $answer );

		if ( '' === $token || ! preg_match( '/^-?\d+$/', $answer ) ) {
			return false;
		}

		$parts = explode( '|', $token, 2 );

		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}

		$expires = (int) $parts[0];

		if ( $expires < time() ) {
			return false;
		}

		$expected = hash_hmac( 'sha256', $form_id . '|' . $answer . '|' . $expires, wp_salt( 'auth' ) );

		return hash_equals( $expected, (string) $parts[1] );
	}
}
