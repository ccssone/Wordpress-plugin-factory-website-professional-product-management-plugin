<?php
/**
 * 询盘跟进记录。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Repositories;

use GMProductCore\Inquiry\Database\InquirySchema;

defined( 'ABSPATH' ) || exit;

/**
 * gm_inquiry_notes：人工备注与系统操作日志共用。
 */
final class NoteRepository {

	/**
	 * 表名。
	 */
	public static function table(): string {
		return InquirySchema::table( 'gm_inquiry_notes' );
	}

	/**
	 * 新增。
	 *
	 * @param int    $submission_id 提交 ID。
	 * @param int    $author_id     作者 ID（系统事件可为 0）。
	 * @param string $type          note|system|status|assignee|email。
	 * @param string $note          内容。
	 * @param bool   $internal      是否内部可见。
	 * @return int
	 */
	public function add( int $submission_id, int $author_id, string $type, string $note, bool $internal = true ): int {
		global $wpdb;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'submission_id' => $submission_id,
				'author_id'     => $author_id,
				'type'          => in_array( $type, array( 'note', 'system', 'status', 'assignee', 'email' ), true ) ? $type : 'note',
				'note'          => $note,
				'is_internal'   => $internal ? 1 : 0,
				'created_at'    => current_time( 'mysql' ),
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * 某提交的全部记录（新 → 旧）。
	 *
	 * @param int $submission_id 提交 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function all( int $submission_id ): array {
		global $wpdb;

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE submission_id = %d ORDER BY id DESC', $submission_id ),
			ARRAY_A
		);

		$out = array();

		foreach ( (array) $rows as $row ) {
			$out[] = array(
				'id'         => (int) $row['id'],
				'author_id'  => (int) $row['author_id'],
				'author'     => (int) $row['author_id'] > 0 ? (string) get_the_author_meta( 'display_name', (int) $row['author_id'] ) : __( 'System', 'gm-product-core' ),
				'type'       => (string) $row['type'],
				'note'       => (string) $row['note'],
				'internal'   => (int) $row['is_internal'],
				'created_at' => (string) $row['created_at'],
			);
		}

		return $out;
	}
}
