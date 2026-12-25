<?php
/**
 * 异步邮件队列。
 *
 * 数据库队列而不是内存队列：刷新/崩溃不丢任务；锁 + 退避 + 幂等。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Repositories;

use GMProductCore\Inquiry\Database\InquirySchema;

defined( 'ABSPATH' ) || exit;

/**
 * gm_email_queue。
 */
final class EmailQueueRepository {

	/**
	 * 表名。
	 */
	public static function table(): string {
		return InquirySchema::table( 'gm_email_queue' );
	}

	/**
	 * 入队。
	 *
	 * @param array<string,mixed> $data 数据。
	 */
	public function enqueue( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'log_id'        => (int) ( $data['log_id'] ?? 0 ),
				'submission_id' => (int) ( $data['submission_id'] ?? 0 ),
				'email_type'    => (string) ( $data['email_type'] ?? 'admin' ),
				'payload'       => wp_json_encode( (array) ( $data['payload'] ?? array() ) ),
				'status'        => 'queued',
				'attempts'      => 0,
				'available_at'  => (string) ( $data['available_at'] ?? $now ),
				'created_at'    => $now,
				'updated_at'    => $now,
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * 认领一批任务。
	 *
	 * @param int $limit 数量。
	 * @return array<int,array<string,mixed>>
	 */
	public function claim( int $limit = 10 ): array {
		global $wpdb;

		$table   = self::table();
		$now     = current_time( 'mysql' );
		$lock    = bin2hex( random_bytes( 8 ) );
		$claimed = array();

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = 'queued' AND available_at <= %s ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$now,
				max( 1, $limit )
			),
			ARRAY_A
		);

		foreach ( (array) $rows as $row ) {
			$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"UPDATE {$table} SET status = 'processing', lock_token = %s, locked_at = %s, attempts = attempts + 1, updated_at = %s WHERE id = %d AND status = 'queued'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$lock,
					$now,
					$now,
					(int) $row['id']
				)
			);

			if ( 1 === (int) $updated ) {
				$row['lock_token'] = $lock;
				$claimed[]         = $row;
			}
		}

		return $claimed;
	}

	/**
	 * 标记完成。
	 *
	 * @param int    $id         队列 ID。
	 * @param string $lock_token 锁。
	 */
	public function complete( int $id, string $lock_token ): void {
		global $wpdb;

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE ' . self::table() . " SET status = 'done', payload = '', lock_token = '', updated_at = %s WHERE id = %d AND lock_token = %s",
				current_time( 'mysql' ),
				$id,
				$lock_token
			)
		);
	}

	/**
	 * 失败：放回队列或终止。
	 *
	 * @param int    $id           队列 ID。
	 * @param string $lock_token   锁。
	 * @param bool   $final        是否终止。
	 * @param int    $delay_seconds 下次可用延迟。
	 */
	public function release( int $id, string $lock_token, bool $final = false, int $delay_seconds = 300 ): void {
		global $wpdb;

		$table = self::table();
		$now   = current_time( 'mysql' );

		if ( $final ) {
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"UPDATE {$table} SET status = 'failed', lock_token = '', updated_at = %s WHERE id = %d AND lock_token = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$now,
					$id,
					$lock_token
				)
			);

			return;
		}

		$available = gmdate( 'Y-m-d H:i:s', time() + max( 30, $delay_seconds ) );

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$table} SET status = 'queued', lock_token = '', available_at = %s, updated_at = %s WHERE id = %d AND lock_token = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$available,
				$now,
				$id,
				$lock_token
			)
		);
	}

	/**
	 * 处理超时任务（进程被杀 / 请求超时）。
	 *
	 * @param int $minutes 超时分钟。
	 */
	public function reset_stale( int $minutes = 15 ): void {
		global $wpdb;

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 1, $minutes ) * MINUTE_IN_SECONDS ) . '';

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE ' . self::table() . " SET status = 'queued', lock_token = '', updated_at = %s WHERE status = 'processing' AND locked_at < %s",
				current_time( 'mysql' ),
				$cutoff
			)
		);
	}

	/**
	 * 待处理数量。
	 */
	public function pending_count(): int {
		global $wpdb;

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT COUNT(*) FROM " . self::table() . " WHERE status IN ('queued','processing')" // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);
	}

	/**
	 * 配置：某个日志是否还有未完成任务。
	 *
	 * @param int $log_id 日志 ID。
	 */
	public function active_for_log( int $log_id ): bool {
		global $wpdb;

		return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . self::table() . " WHERE log_id = %d AND status IN ('queued','processing')",
				$log_id
			)
		);
	}

	/**
	 * 清理已完成任务。
	 *
	 * @param int $days 保留天数。
	 */
	public function purge( int $days ): int {
		global $wpdb;

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 1, $days ) * DAY_IN_SECONDS ) . '';

		return (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'DELETE FROM ' . self::table() . " WHERE status IN ('done','failed') AND updated_at < %s", $cutoff )
		);
	}
}
