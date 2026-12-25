<?php
/**
 * 邮件日志数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Repositories;

use GMProductCore\Inquiry\Database\InquirySchema;

defined( 'ABSPATH' ) || exit;

/**
 * gm_inquiry_email_logs。
 */
final class EmailLogRepository {

	/**
	 * 表名。
	 */
	public static function table(): string {
		return InquirySchema::table( 'gm_inquiry_email_logs' );
	}

	/**
	 * 新建日志（Pending）。
	 *
	 * @param array<string,mixed> $data 数据。
	 */
	public function insert( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'submission_id' => (int) ( $data['submission_id'] ?? 0 ),
				'email_type'    => (string) ( $data['email_type'] ?? 'admin' ),
				'recipient'     => (string) ( $data['recipient'] ?? '' ),
				'subject'       => (string) ( $data['subject'] ?? '' ),
				'status'        => (string) ( $data['status'] ?? 'pending' ),
				'queued_at'     => $now,
				'retry_count'   => (int) ( $data['retry_count'] ?? 0 ),
				'body_hash'     => (string) ( $data['body_hash'] ?? '' ),
				'resend_of'     => (int) ( $data['resend_of'] ?? 0 ),
				'created_at'    => $now,
				'updated_at'    => $now,
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * 读取。
	 *
	 * @param int $id 日志 ID。
	 * @return array<string,mixed>|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ),
			ARRAY_A
		);

		return is_array( $row ) ? $this->hydrate( $row ) : null;
	}

	/**
	 * 更新。
	 *
	 * @param int                 $id   日志 ID。
	 * @param array<string,mixed> $data 字段。
	 */
	public function update( int $id, array $data ): bool {
		global $wpdb;

		$allowed = array( 'status', 'sent_at', 'retry_count', 'last_error', 'provider_message_id', 'subject', 'recipient' );
		$row     = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				$row[ $key ] = $data[ $key ];
			}
		}

		if ( ! $row ) {
			return false;
		}

		$row['updated_at'] = current_time( 'mysql' );

		return false !== $wpdb->update( self::table(), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * 某询盘的全部邮件。
	 *
	 * @param int $submission_id 提交 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function by_submission( int $submission_id ): array {
		global $wpdb;

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE submission_id = %d ORDER BY id DESC', $submission_id ),
			ARRAY_A
		);

		return array_map( array( $this, 'hydrate' ), (array) $rows );
	}

	/**
	 * 分页。
	 *
	 * @param array<string,mixed> $filters 过滤。
	 * @param int                 $page    页码。
	 * @param int                 $per_page 每页。
	 * @return array{items:array<int,array<string,mixed>>,total:int,pages:int}
	 */
	public function query( array $filters = array(), int $page = 1, int $per_page = 30 ): array {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $filters['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = (string) $filters['status'];
		}

		if ( ! empty( $filters['email_type'] ) ) {
			$where[]  = 'email_type = %s';
			$params[] = (string) $filters['email_type'];
		}

		if ( ! empty( $filters['inquiry'] ) ) {
			$where[]  = '(subject LIKE %s OR recipient LIKE %s OR submission_id = %d)';
			$like     = '%' . $wpdb->esc_like( (string) $filters['inquiry'] ) . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = (int) $filters['inquiry'];
		}

		if ( ! empty( $filters['date_from'] ) ) {
			$where[]  = 'queued_at >= %s';
			$params[] = (string) $filters['date_from'] . ' 00:00:00';
		}

		if ( ! empty( $filters['date_to'] ) ) {
			$where[]  = 'queued_at <= %s';
			$params[] = (string) $filters['date_to'] . ' 23:59:59';
		}

		$where_sql = implode( ' AND ', $where );
		$table     = self::table();

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$total     = (int) ( $params
			? $wpdb->get_var( $wpdb->prepare( $count_sql, ...$params ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			: $wpdb->get_var( $count_sql ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$page     = max( 1, $page );
		$per_page = max( 1, min( 100, $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
		$all = array_merge( $params, array( $per_page, $offset ) );

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, ...$all ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return array(
			'items' => array_map( array( $this, 'hydrate' ), (array) $rows ),
			'total' => $total,
			'pages' => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * 统计。
	 *
	 * @param string $status 状态。
	 */
	public function count( string $status = '' ): int {
		global $wpdb;

		if ( '' === $status ) {
			return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE status = %s', $status )
		);
	}

	/**
	 * 清理旧日志。
	 *
	 * @param int $days 保留天数。
	 */
	public function purge( int $days ): int {
		global $wpdb;

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 7, $days ) * DAY_IN_SECONDS ) . '';

		return (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE created_at < %s', $cutoff )
		);
	}

	/**
	 * 行解析。
	 *
	 * @param array<string,mixed> $row 行。
	 * @return array<string,mixed>
	 */
	private function hydrate( array $row ): array {
		$row['id']            = (int) $row['id'];
		$row['submission_id'] = (int) $row['submission_id'];
		$row['retry_count']   = (int) $row['retry_count'];
		$row['resend_of']     = (int) $row['resend_of'];

		return $row;
	}
}
