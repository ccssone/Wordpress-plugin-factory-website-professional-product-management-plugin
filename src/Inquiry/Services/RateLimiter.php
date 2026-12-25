<?php
/**
 * 提交限速。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 基于瞬态的简单限速（按 IP + 时间窗）。
 */
final class RateLimiter {

	/**
	 * 是否允许提交。
	 *
	 * @param string $ip 客户端 IP。
	 */
	public function allow( string $ip ): bool {
		if ( '' === $ip ) {
			return true;
		}

		$key    = $this->key( $ip );
		$hits   = get_transient( $key );
		$hits   = is_array( $hits ) ? array_values( array_filter( array_map( 'intval', $hits ) ) ) : array();
		$window = max( 1, (int) Settings::get( 'submission.rate_window', 10 ) ) * MINUTE_IN_SECONDS;
		$cutoff = time() - $window;
		$hits   = array_values( array_filter( $hits, static fn ( $time ) => $time > $cutoff ) );

		return count( $hits ) < max( 1, (int) Settings::get( 'submission.rate_limit', 5 ) );
	}

	/**
	 * 记录一次提交。
	 *
	 * @param string $ip 客户端 IP。
	 */
	public function hit( string $ip ): void {
		if ( '' === $ip ) {
			return;
		}

		$key    = $this->key( $ip );
		$hits   = get_transient( $key );
		$hits   = is_array( $hits ) ? array_values( array_filter( array_map( 'intval', $hits ) ) ) : array();
		$window = max( 1, (int) Settings::get( 'submission.rate_window', 10 ) ) * MINUTE_IN_SECONDS;

		$hits[] = time();
		$hits   = array_slice( $hits, -50 );

		set_transient( $key, $hits, $window );
	}

	/**
	 * 瞬态 Key。
	 *
	 * @param string $ip 客户端 IP。
	 */
	private function key( string $ip ): string {
		return 'gm_inq_rl_' . md5( strtolower( $ip ) );
	}
}
