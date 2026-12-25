<?php
/**
 * Homepage 预览。
 *
 * 短期、随机、绑定当前用户的签名 Token；预览页强制 noindex 且不进入正式缓存。
 * 不使用 `?preview=1` 这类可预测参数。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

use GMProductCore\Security\CapabilityManager;

defined( 'ABSPATH' ) || exit;

/**
 * 预览 Token 与请求校验。
 */
final class HomepagePreview {

	/**
	 * 预览查询参数。
	 */
	public const QUERY_VAR = 'gm_home_preview';

	/**
	 * Token 寿命（秒）。
	 */
	private const TTL = 7200; // 2 小时。

	/**
	 * 校验结果缓存。
	 */
	private static ?bool $valid = null;

	/**
	 * 注册 hook。
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'validate_request' ), 0 );
		add_filter( 'wp_robots', array( self::class, 'filter_robots' ), 99 );
		add_filter( 'rank_math/frontend/robots', array( self::class, 'filter_rank_math_robots' ), 99 );
	}

	/**
	 * 生成预览 URL。
	 *
	 * @param int $user_id 当前用户。
	 */
	public static function create_url( int $user_id ): string {
		if ( $user_id <= 0 ) {
			return '';
		}

		$nonce = wp_generate_password( 32, false, false );
		$sig   = hash_hmac( 'sha256', $nonce . '|' . $user_id, wp_salt( 'nonce' ) );
		$token = $nonce . '.' . $sig;

		set_transient( self::transient_key( $token ), array( 'user_id' => $user_id ), self::TTL );

		return add_query_arg( self::QUERY_VAR, $token, home_url( '/' ) );
	}

	/**
	 * 当前请求是否有效预览。
	 */
	public static function is_preview(): bool {
		if ( ! isset( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		return self::verify();
	}

	/**
	 * 校验当前请求的 Token。
	 */
	public static function verify(): bool {
		if ( null !== self::$valid ) {
			return self::$valid;
		}

		self::$valid = false;

		$raw = isset( $_GET[ self::QUERY_VAR ] ) ? wp_unslash( (string) $_GET[ self::QUERY_VAR ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! preg_match( '/^([A-Za-z0-9]{20,64})\.([a-f0-9]{64})$/', $raw, $matches ) ) {
			return false;
		}

		$nonce = (string) $matches[1];
		$sig   = (string) $matches[2];
		$user  = get_current_user_id();

		if ( $user <= 0 ) {
			return false;
		}

		$expected = hash_hmac( 'sha256', $nonce . '|' . $user, wp_salt( 'nonce' ) );

		if ( ! hash_equals( $expected, $sig ) ) {
			return false;
		}

		$stored = get_transient( self::transient_key( $raw ) );

		if ( ! is_array( $stored ) || (int) ( $stored['user_id'] ?? 0 ) !== $user ) {
			return false;
		}

		if ( ! CapabilityManager::can_manage_homepage() ) {
			return false;
		}

		self::$valid = true;

		return true;
	}

	/**
	 * template_redirect：无效 Token 直接拒绝；有效 Token 禁止缓存。
	 */
	public static function validate_request(): void {
		if ( ! isset( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! self::verify() ) {
			status_header( 403 );
			nocache_headers();

			wp_die(
				esc_html__( 'This preview link is invalid or has expired. Please open Preview again from the Homepage settings page.', 'gm-product-core' ),
				esc_html__( 'Preview unavailable', 'gm-product-core' ),
				array( 'response' => 403 )
			);
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
		}
	}

	/**
	 * 核心 robots。
	 *
	 * @param array<string,mixed> $robots robots。
	 * @return array<string,mixed>
	 */
	public static function filter_robots( array $robots ): array {
		if ( ! self::is_preview() ) {
			return $robots;
		}

		$robots['noindex']  = true;
		$robots['nofollow'] = true;

		unset( $robots['index'], $robots['follow'] );

		return $robots;
	}

	/**
	 * Rank Math robots。
	 *
	 * @param array<string,mixed> $robots robots。
	 * @return array<string,mixed>
	 */
	public static function filter_rank_math_robots( $robots ): array {
		if ( ! self::is_preview() ) {
			return is_array( $robots ) ? $robots : array();
		}

		$robots = is_array( $robots ) ? $robots : array();

		$robots['index']  = 'noindex';
		$robots['follow'] = 'nofollow';

		return $robots;
	}

	/**
	 * Token 的 transient key（只存 hash，不存原文）。
	 *
	 * @param string $token Token。
	 */
	private static function transient_key( string $token ): string {
		return 'gm_home_preview_' . hash( 'sha256', $token );
	}
}
