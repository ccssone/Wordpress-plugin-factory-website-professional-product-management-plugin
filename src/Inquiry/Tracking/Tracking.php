<?php
/**
 * 追踪 REST 接口。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Tracking;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/gm-inquiry/v1/event。
 */
final class Tracking implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * 路由。
	 */
	public function register_routes(): void {
		register_rest_route(
			'gm-inquiry/v1',
			'/event',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_event' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'event_type' => array( 'type' => 'string', 'required' => true ),
				),
			)
		);
	}

	/**
	 * 记录事件。
	 *
	 * @param \WP_REST_Request $request 请求。
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_event( \WP_REST_Request $request ) {
		// 匿名端点限速：避免被脚本无限刷事件、把访客/事件表写爆。
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		$ip = (string) apply_filters( 'gm_inquiry_client_ip', $ip );

		if ( '' !== $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$limit  = max( 1, (int) apply_filters( 'gm_inquiry_tracking_rate_limit', 300 ) );
			$window = max( 60, (int) apply_filters( 'gm_inquiry_tracking_rate_window', 5 * MINUTE_IN_SECONDS ) );
			$bucket = (int) floor( time() / $window );
			$key    = 'gm_inq_trk_' . md5( strtolower( $ip ) ) . '_' . $bucket;
			$count  = (int) get_transient( $key );

			if ( $count >= $limit ) {
				return new \WP_Error(
					'gm_inquiry_rate_limited',
					__( 'Too many tracking events. Please try again later.', 'gm-product-core' ),
					array( 'status' => 429 )
				);
			}

			set_transient( $key, $count + 1, $window );
		}

		$utm = $request->get_param( 'utm' );

		$payload = array(
			'event_type'  => sanitize_key( (string) $request->get_param( 'event_type' ) ),
			'consent'     => (bool) $request->get_param( 'consent' ),
			'visitor_id'  => mb_substr( (string) $request->get_param( 'visitor_id' ), 0, 32 ),
			'session_id'  => mb_substr( (string) $request->get_param( 'session_id' ), 0, 32 ),
			'url'         => mb_substr( esc_url_raw( (string) $request->get_param( 'url' ) ), 0, 500 ),
			'page_title'  => mb_substr( sanitize_text_field( (string) $request->get_param( 'page_title' ) ), 0, 255 ),
			'page_type'   => mb_substr( sanitize_key( (string) $request->get_param( 'page_type' ) ), 0, 50 ),
			'referrer'    => mb_substr( esc_url_raw( (string) $request->get_param( 'referrer' ) ), 0, 500 ),
			'language'    => mb_substr( sanitize_text_field( (string) $request->get_param( 'language' ) ), 0, 20 ),
			'screen'      => mb_substr( sanitize_text_field( (string) $request->get_param( 'screen' ) ), 0, 20 ),
			'utm'         => is_array( $utm ) ? $utm : array(),
		);

		$result = ( new Tracker() )->record( $payload );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new \WP_REST_Response( $result, 200 );
	}
}
