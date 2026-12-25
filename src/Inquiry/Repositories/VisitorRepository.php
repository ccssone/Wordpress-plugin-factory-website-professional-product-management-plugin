<?php
/**
 * 访客 / 会话 / 事件数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Repositories;

use GMProductCore\Inquiry\Database\InquirySchema;

defined( 'ABSPATH' ) || exit;

/**
 * gm_visitors / gm_visitor_sessions / gm_visitor_events。
 */
final class VisitorRepository {

	/**
	 * 访客表。
	 */
	public static function visitors_table(): string {
		return InquirySchema::table( 'gm_visitors' );
	}

	/**
	 * 会话表。
	 */
	public static function sessions_table(): string {
		return InquirySchema::table( 'gm_visitor_sessions' );
	}

	/**
	 * 事件表。
	 */
	public static function events_table(): string {
		return InquirySchema::table( 'gm_visitor_events' );
	}

	/**
	 * 写入/更新访客。
	 *
	 * @param string              $visitor_id 访客 ID。
	 * @param array<string,mixed> $data       环境数据。
	 */
	public function upsert_visitor( string $visitor_id, array $data = array() ): void {
		global $wpdb;

		$table = self::visitors_table();
		$now   = current_time( 'mysql' );
		$exists = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT id FROM {$table} WHERE visitor_id = %s", $visitor_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$row = array(
			'last_seen'       => $now,
			'country'         => sanitize_text_field( (string) ( $data['country'] ?? '' ) ),
			'device_type'     => sanitize_text_field( (string) ( $data['device_type'] ?? '' ) ),
			'os'              => sanitize_text_field( (string) ( $data['os'] ?? '' ) ),
			'browser'         => sanitize_text_field( (string) ( $data['browser'] ?? '' ) ),
			'browser_version' => sanitize_text_field( (string) ( $data['browser_version'] ?? '' ) ),
			'language'        => sanitize_text_field( (string) ( $data['language'] ?? '' ) ),
			'screen'          => sanitize_text_field( (string) ( $data['screen'] ?? '' ) ),
			'consent'         => ! empty( $data['consent'] ) ? 1 : 0,
			'ip'              => (string) ( $data['ip'] ?? '' ),
		);

		if ( $exists > 0 ) {
			$wpdb->update( $table, $row, array( 'id' => $exists ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			return;
		}

		$row['visitor_id'] = $visitor_id;
		$row['first_seen'] = $now;

		$wpdb->insert( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * 写入/更新会话。
	 *
	 * @param string              $session_id 会话 ID。
	 * @param string              $visitor_id 访客 ID。
	 * @param array<string,mixed> $data       数据。
	 */
	public function upsert_session( string $session_id, string $visitor_id, array $data = array() ): void {
		global $wpdb;

		$table  = self::sessions_table();
		$now    = current_time( 'mysql' );
		$exists = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT id FROM {$table} WHERE session_id = %s", $session_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( $exists > 0 ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array( 'last_activity' => $now ),
				array( 'id' => $exists )
			);

			return;
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			array(
				'session_id'    => $session_id,
				'visitor_id'    => $visitor_id,
				'started_at'    => $now,
				'last_activity' => $now,
				'landing_url'   => esc_url_raw( (string) ( $data['url'] ?? '' ) ),
				'referrer'      => esc_url_raw( (string) ( $data['referrer'] ?? '' ) ),
				'utm'           => wp_json_encode( (array) ( $data['utm'] ?? array() ) ),
			)
		);
	}

	/**
	 * 写事件。
	 *
	 * @param array<string,mixed> $event 事件。
	 */
	public function add_event( array $event ): int {
		global $wpdb;

		$table = self::events_table();

		$order = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT MAX(event_order) FROM {$table} WHERE session_id = %s", (string) $event['session_id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			array(
				'event_id'    => (string) $event['event_id'],
				'visitor_id'  => (string) $event['visitor_id'],
				'session_id'  => (string) $event['session_id'],
				'event_type'  => (string) $event['event_type'],
				'url'         => esc_url_raw( (string) ( $event['url'] ?? '' ) ),
				'page_title'  => sanitize_text_field( (string) ( $event['page_title'] ?? '' ) ),
				'page_type'   => sanitize_text_field( (string) ( $event['page_type'] ?? '' ) ),
				'referrer'    => esc_url_raw( (string) ( $event['referrer'] ?? '' ) ),
				'event_order' => $order + 1,
				'utm'         => wp_json_encode( (array) ( $event['utm'] ?? array() ) ),
				'created_at'  => current_time( 'mysql' ),
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * 访客事件。
	 *
	 * @param string $visitor_id 访客 ID。
	 * @param int    $limit      上限。
	 * @return array<int,array<string,mixed>>
	 */
	public function events( string $visitor_id, int $limit = 50 ): array {
		global $wpdb;

		if ( '' === $visitor_id ) {
			return array();
		}

		$table = self::events_table();

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE visitor_id = %s ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$visitor_id,
				max( 1, $limit )
			),
			ARRAY_A
		);

		return array_map(
			static function ( $row ) {
				return array(
					'event_type' => (string) $row['event_type'],
					'url'        => (string) $row['url'],
					'page_title' => (string) $row['page_title'],
					'page_type'  => (string) $row['page_type'],
					'referrer'   => (string) $row['referrer'],
					'created_at' => (string) $row['created_at'],
				);
			},
			(array) $rows
		);
	}

	/**
	 * 会话列表。
	 *
	 * @param string $visitor_id 访客 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function sessions( string $visitor_id ): array {
		global $wpdb;

		$table = self::sessions_table();

		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT * FROM {$table} WHERE visitor_id = %s ORDER BY id DESC LIMIT 20", $visitor_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
	}

	/**
	 * 保留策略：删除旧事件。
	 *
	 * @param int $days 天数。
	 */
	public function purge_events( int $days ): int {
		global $wpdb;

		$table  = self::events_table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 1, $days ) * DAY_IN_SECONDS ) . '';

		return (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * 保留策略：清空旧 IP。
	 *
	 * @param int $days 天数。
	 */
	public function anonymize_ips( int $days ): int {
		global $wpdb;

		$table  = self::visitors_table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 1, $days ) * DAY_IN_SECONDS ) . '';

		return (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "UPDATE {$table} SET ip = '' WHERE last_seen < %s AND ip <> ''", $cutoff ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}
}
