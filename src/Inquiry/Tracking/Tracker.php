<?php
/**
 * 访客事件采集（Consent 门控）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Tracking;

use GMProductCore\Inquiry\Repositories\VisitorRepository;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 事件记录器。
 */
final class Tracker {

	/**
	 * 允许的事件。
	 */
	public const EVENTS = array( 'page_view', 'form_view', 'form_start', 'form_submit_success', 'form_submit_failed' );

	/**
	 * 访客 Cookie。
	 */
	public const VISITOR_COOKIE = 'gm_inquiry_vid';

	/**
	 * 会话 Cookie。
	 */
	public const SESSION_COOKIE = 'gm_inquiry_sid';

	/**
	 * 记录事件。
	 *
	 * @param array<string,mixed> $payload 事件负载。
	 * @return array<string,mixed>|\WP_Error
	 */
	public function record( array $payload ) {
		$type = (string) ( $payload['event_type'] ?? '' );

		if ( ! in_array( $type, self::EVENTS, true ) ) {
			return new \WP_Error( 'gm_inquiry_bad_event', __( 'Unknown event type.', 'gm-product-core' ), array( 'status' => 400 ) );
		}

		$consent = ! empty( $payload['consent'] );

		if ( ! $consent ) {
			return new \WP_Error( 'gm_inquiry_no_consent', __( 'Tracking consent is required.', 'gm-product-core' ), array( 'status' => 403 ) );
		}

		if ( ! Settings::get( 'tracking.events_only_after_consent', true ) ) {
			return new \WP_Error( 'gm_inquiry_tracking_disabled', __( 'Tracking is disabled.', 'gm-product-core' ), array( 'status' => 403 ) );
		}

		$visitor_id = $this->valid_id( (string) ( $payload['visitor_id'] ?? '' ) );
		$session_id = $this->valid_id( (string) ( $payload['session_id'] ?? '' ) );

		if ( '' === $visitor_id ) {
			$visitor_id = $this->new_id();
		}

		if ( '' === $session_id ) {
			$session_id = $this->new_id();
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
		$env = $this->parse_ua( $ua );

		$env['consent']  = true;
		$env['ip']       = $this->client_ip();
		$env['language'] = sanitize_text_field( (string) ( $payload['language'] ?? ( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '' ) ) );
		$env['screen']   = sanitize_text_field( (string) ( $payload['screen'] ?? '' ) );

		$utm = $this->sanitize_utm( $payload['utm'] ?? array() );

		$repo = new VisitorRepository();
		$repo->upsert_visitor( $visitor_id, $env );
		$repo->upsert_session(
			$session_id,
			$visitor_id,
			array(
				'url'      => (string) ( $payload['url'] ?? '' ),
				'referrer' => (string) ( $payload['referrer'] ?? '' ),
				'utm'      => $utm,
			)
		);

		$event_id = $this->new_id();

		$repo->add_event(
			array(
				'event_id'   => $event_id,
				'visitor_id' => $visitor_id,
				'session_id' => $session_id,
				'event_type' => $type,
				'url'        => (string) ( $payload['url'] ?? '' ),
				'page_title' => (string) ( $payload['page_title'] ?? '' ),
				'page_type'  => (string) ( $payload['page_type'] ?? '' ),
				'referrer'   => (string) ( $payload['referrer'] ?? '' ),
				'utm'        => $utm,
			)
		);

		$this->set_cookie( self::VISITOR_COOKIE, $visitor_id, 180 * DAY_IN_SECONDS );
		$this->set_cookie( self::SESSION_COOKIE, $session_id, 30 * MINUTE_IN_SECONDS );

		return array(
			'visitor_id' => $visitor_id,
			'session_id' => $session_id,
			'event_id'   => $event_id,
		);
	}

	/**
	 * 仅记录允许 ID 格式（32 位十六进制）。
	 *
	 * @param string $id 原始 ID。
	 */
	private function valid_id( string $id ): string {
		return preg_match( '/^[a-f0-9]{32}$/', $id ) ? $id : '';
	}

	/**
	 * 生成 ID。
	 */
	private function new_id(): string {
		return bin2hex( random_bytes( 16 ) );
	}

	/**
	 * 只保留 5 个标准 UTM 字段，逐项清洗并限制长度。
	 *
	 * @param mixed $utm 原始 UTM。
	 * @return array<string,string>
	 */
	private function sanitize_utm( $utm ): array {
		if ( ! is_array( $utm ) ) {
			return array();
		}

		$out = array();

		foreach ( array( 'source', 'medium', 'campaign', 'term', 'content' ) as $key ) {
			if ( isset( $utm[ $key ] ) && is_scalar( $utm[ $key ] ) ) {
				$value = sanitize_text_field( (string) $utm[ $key ] );

				if ( '' !== $value ) {
					$out[ $key ] = mb_substr( $value, 0, 255 );
				}
			}
		}

		return $out;
	}

	/**
	 * 简单 UA 解析（不存原始 UA，除非设置明确允许）。
	 *
	 * @param string $ua UA。
	 * @return array<string,string>
	 */
	private function parse_ua( string $ua ): array {
		$lower = strtolower( $ua );

		$device = 'desktop';

		if ( preg_match( '/ipad|tablet|playbook|silk/', $lower ) ) {
			$device = 'tablet';
		} elseif ( preg_match( '/mobi|android|iphone|ipod/', $lower ) ) {
			$device = 'mobile';
		}

		$os = '';

		foreach ( array(
			'windows' => 'Windows',
			'android' => 'Android',
			'iphone|ipad|ios' => 'iOS',
			'mac os'  => 'macOS',
			'linux'   => 'Linux',
		) as $needle => $label ) {
			if ( preg_match( '/' . $needle . '/', $lower ) ) {
				$os = $label;
				break;
			}
		}

		$browser = '';

		foreach ( array(
			'edg'     => 'Edge',
			'chrome'  => 'Chrome',
			'firefox' => 'Firefox',
			'safari'  => 'Safari',
			'msie|trident' => 'Internet Explorer',
		) as $needle => $label ) {
			if ( preg_match( '/' . $needle . '/', $lower ) ) {
				$browser = $label;
				break;
			}
		}

		return array(
			'device_type'     => $device,
			'os'              => $os,
			'browser'         => $browser,
			'browser_version' => '',
		);
	}

	/**
	 * 客户端 IP。
	 */
	private function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		$ip = (string) apply_filters( 'gm_inquiry_client_ip', $ip );

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * 写 Cookie。
	 *
	 * @param string $name   名称。
	 * @param string $value  值。
	 * @param int    $expire 有效期秒数。
	 */
	private function set_cookie( string $name, string $value, int $expire ): void {
		if ( headers_sent() ) {
			return;
		}

		setcookie(
			$name,
			$value,
			array(
				'expires'  => time() + $expire,
				'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => false,
				'samesite' => 'Lax',
			)
		);

		$_COOKIE[ $name ] = $value;
	}
}
