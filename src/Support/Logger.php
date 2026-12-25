<?php
/**
 * 日志。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * 轻量日志：环形缓冲存 Option，必要时同时写 error_log。
 *
 * V1.0 不做后台日志分析系统，只保证关键错误可追踪。
 * 不记录密码、令牌等敏感信息。
 */
final class Logger {

	/**
	 * 环形缓冲 Option。
	 */
	public const OPTION = 'gm_core_log';

	/**
	 * 缓冲上限。
	 */
	public const MAX_ENTRIES = 200;

	/**
	 * 记录一条日志。
	 *
	 * @param string               $level   debug|info|warning|error。
	 * @param string               $message 消息。
	 * @param array<string,mixed>  $context 上下文。
	 */
	public static function log( string $level, string $message, array $context = array() ): void {
		$entry = array(
			'time'    => current_time( 'mysql' ),
			'level'   => $level,
			'message' => $message,
			'context' => $context,
		);

		$entries = get_option( self::OPTION, array() );
		if ( ! is_array( $entries ) ) {
			$entries = array();
		}

		$entries[] = $entry;

		if ( count( $entries ) > self::MAX_ENTRIES ) {
			$entries = array_slice( $entries, -self::MAX_ENTRIES );
		}

		update_option( self::OPTION, $entries, false );

		/**
		 * 是否同时写入 PHP error_log。
		 *
		 * @param bool  $enabled 默认在 WP_DEBUG 下开启。
		 * @param array $entry   日志条目。
		 */
		$enabled = apply_filters( 'gm_core_log_to_error_log', defined( 'WP_DEBUG' ) && WP_DEBUG, $entry );

		if ( $enabled ) {
			error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				sprintf(
					'[GM Core][%s] %s %s',
					strtoupper( $level ),
					$message,
					$context ? wp_json_encode( $context ) : ''
				)
			);
		}

		do_action( 'gm_core_logged', $entry );
	}

	/**
	 * 调试级。
	 *
	 * @param string              $message 消息。
	 * @param array<string,mixed> $context 上下文。
	 */
	public static function debug( string $message, array $context = array() ): void {
		self::log( 'debug', $message, $context );
	}

	/**
	 * 信息级。
	 *
	 * @param string              $message 消息。
	 * @param array<string,mixed> $context 上下文。
	 */
	public static function info( string $message, array $context = array() ): void {
		self::log( 'info', $message, $context );
	}

	/**
	 * 警告级。
	 *
	 * @param string              $message 消息。
	 * @param array<string,mixed> $context 上下文。
	 */
	public static function warning( string $message, array $context = array() ): void {
		self::log( 'warning', $message, $context );
	}

	/**
	 * 错误级。
	 *
	 * @param string              $message 消息。
	 * @param array<string,mixed> $context 上下文。
	 */
	public static function error( string $message, array $context = array() ): void {
		self::log( 'error', $message, $context );
	}

	/**
	 * 读取最近日志。
	 *
	 * @param int $limit 条数。
	 * @return array<int,array<string,mixed>>
	 */
	public static function recent( int $limit = 50 ): array {
		$entries = get_option( self::OPTION, array() );

		if ( ! is_array( $entries ) ) {
			return array();
		}

		return array_slice( $entries, -$limit );
	}

	/**
	 * 清空日志。
	 */
	public static function clear(): void {
		delete_option( self::OPTION );
	}
}
