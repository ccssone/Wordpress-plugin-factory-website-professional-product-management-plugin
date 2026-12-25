<?php
/**
 * 询盘提交数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Repositories;

use GMProductCore\Inquiry\Database\InquirySchema;

defined( 'ABSPATH' ) || exit;

/**
 * gm_form_submissions + meta + products。
 */
final class SubmissionRepository {

	/**
	 * 表名。
	 */
	public static function table(): string {
		return InquirySchema::table( 'gm_form_submissions' );
	}

	/**
	 * 写入提交主记录。
	 *
	 * @param array<string,mixed> $data 数据。
	 */
	public function insert( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );

		$row = array(
			'form_id'           => (int) ( $data['form_id'] ?? 0 ),
			'form_version'      => (int) ( $data['form_version'] ?? 1 ),
			'reference'         => (string) ( $data['reference'] ?? '' ),
			'status'            => (string) ( $data['status'] ?? 'new' ),
			'assignee_id'       => (int) ( $data['assignee_id'] ?? 0 ),
			'customer_name'     => (string) ( $data['customer_name'] ?? '' ),
			'customer_email'    => (string) ( $data['customer_email'] ?? '' ),
			'company_name'      => (string) ( $data['company_name'] ?? '' ),
			'phone'             => (string) ( $data['phone'] ?? '' ),
			'product_type'      => (string) ( $data['product_type'] ?? '' ),
			'purchase_quantity' => (string) ( $data['purchase_quantity'] ?? '' ),
			'destination_country' => (string) ( $data['destination_country'] ?? '' ),
			'postal_code'       => (string) ( $data['postal_code'] ?? '' ),
			'requirements'      => (string) ( $data['requirements'] ?? '' ),
			'attribution'       => wp_json_encode( (array) ( $data['attribution'] ?? array() ) ),
			'source_page_url'   => (string) ( $data['source_page_url'] ?? '' ),
			'source_page_title' => (string) ( $data['source_page_title'] ?? '' ),
			'inquiry_page_url'  => (string) ( $data['inquiry_page_url'] ?? '' ),
			'inquiry_page_title' => (string) ( $data['inquiry_page_title'] ?? '' ),
			'referrer_url'      => (string) ( $data['referrer_url'] ?? '' ),
			'form_instance_id'  => (string) ( $data['form_instance_id'] ?? '' ),
			'field_snapshot'    => wp_json_encode( (array) ( $data['field_snapshot'] ?? array() ) ),
			'product_snapshot'  => wp_json_encode( (array) ( $data['product_snapshot'] ?? array() ) ),
			'visitor_id'        => (string) ( $data['visitor_id'] ?? '' ),
			'session_id'        => (string) ( $data['session_id'] ?? '' ),
			'ip'                => (string) ( $data['ip'] ?? '' ),
			'consent'           => ! empty( $data['consent'] ) ? 1 : 0,
			'created_at'        => $now,
			'updated_at'        => $now,
		);

		$wpdb->insert( self::table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return (int) $wpdb->insert_id;
	}

	/**
	 * 读取。
	 *
	 * @param int $id 提交 ID。
	 * @return array<string,mixed>|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;

		if ( $id <= 0 ) {
			return null;
		}

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ),
			ARRAY_A
		);

		return is_array( $row ) ? $this->hydrate( $row ) : null;
	}

	/**
	 * 删除一条询盘及其关联数据。
	 *
	 * 关联表：产品快照、动态字段答案、跟进备注、邮件日志、邮件队列。
	 * 访客档案（gm_visitors / gm_visitor_sessions / gm_visitor_events）是跨询盘
	 * 共享的统计资料，不随单条询盘删除。
	 *
	 * @param int $id 提交 ID。
	 */
	public function delete( int $id ): bool {
		global $wpdb;

		if ( $id <= 0 || null === $this->find( $id ) ) {
			return false;
		}

		$children = array(
			'gm_submission_products',
			'gm_form_submission_meta',
			'gm_inquiry_notes',
			'gm_inquiry_email_logs',
			'gm_email_queue',
		);

		foreach ( $children as $table ) {
			$wpdb->delete( InquirySchema::table( $table ), array( 'submission_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		$deleted = $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return false !== $deleted && $deleted > 0;
	}

	/**
	 * 按参考号读取。
	 *
	 * @param string $reference 参考号。
	 * @return array<string,mixed>|null
	 */
	public function find_by_reference( string $reference ): ?array {
		global $wpdb;

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE reference = %s', $reference ),
			ARRAY_A
		);

		return is_array( $row ) ? $this->hydrate( $row ) : null;
	}

	/**
	 * 更新主记录。
	 *
	 * @param int                 $id   提交 ID。
	 * @param array<string,mixed> $data 数据。
	 */
	public function update( int $id, array $data ): bool {
		global $wpdb;

		$allowed = array(
			'reference',
			'status',
			'assignee_id',
			'customer_name',
			'customer_email',
			'product_type',
			'purchase_quantity',
			'destination_country',
			'postal_code',
			'requirements',
		);

		$row = array();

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
	 * 分页查询。
	 *
	 * @param array<string,mixed> $filters 过滤条件。
	 * @param int                 $page    页码。
	 * @param int                 $per_page 每页。
	 * @return array{items:array<int,array<string,mixed>>,total:int,pages:int}
	 */
	public function query( array $filters = array(), int $page = 1, int $per_page = 20 ): array {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $filters['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = (string) $filters['status'];
		}

		if ( ! empty( $filters['form_id'] ) ) {
			$where[]  = 'form_id = %d';
			$params[] = (int) $filters['form_id'];
		}

		if ( ! empty( $filters['product_type'] ) ) {
			$where[]  = 'product_type = %s';
			$params[] = (string) $filters['product_type'];
		}

		if ( ! empty( $filters['country'] ) ) {
			$where[]  = 'destination_country = %s';
			$params[] = (string) $filters['country'];
		}

		if ( ! empty( $filters['assignee_id'] ) ) {
			$where[]  = 'assignee_id = %d';
			$params[] = (int) $filters['assignee_id'];
		}

		if ( ! empty( $filters['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$params[] = (string) $filters['date_from'] . ' 00:00:00';
		}

		if ( ! empty( $filters['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$params[] = (string) $filters['date_to'] . ' 23:59:59';
		}

		if ( ! empty( $filters['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( (string) $filters['search'] ) . '%';
			$where[]  = '(reference LIKE %s OR customer_name LIKE %s OR customer_email LIKE %s OR company_name LIKE %s OR phone LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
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

		$items = array();

		foreach ( (array) $rows as $row ) {
			$items[] = $this->hydrate( $row );
		}

		return array(
			'items' => $items,
			'total' => $total,
			'pages' => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * 统计各状态数量。
	 *
	 * @return array<string,int>
	 */
	public function status_counts(): array {
		global $wpdb;

		$rows = $wpdb->get_results( 'SELECT status, COUNT(*) AS total FROM ' . self::table() . ' GROUP BY status', ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array(
			'new'        => 0,
			'processing' => 0,
			'replied'    => 0,
			'qualified'  => 0,
			'closed'     => 0,
			'spam'       => 0,
		);

		foreach ( (array) $rows as $row ) {
			$out[ (string) $row['status'] ] = (int) $row['total'];
		}

		return $out;
	}

	/**
	 * 保存动态答案。
	 *
	 * @param int   $submission_id 提交 ID。
	 * @param array $answers       字段快照。
	 */
	public function save_answers( int $submission_id, array $answers ): void {
		global $wpdb;

		$table = InquirySchema::table( 'gm_form_submission_meta' );

		foreach ( $answers as $answer ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'submission_id' => $submission_id,
					'field_key'     => (string) ( $answer['key'] ?? '' ),
					'field_label'   => (string) ( $answer['label'] ?? '' ),
					'field_type'    => (string) ( $answer['type'] ?? '' ),
					'value'         => (string) ( $answer['value'] ?? '' ),
				)
			);
		}
	}

	/**
	 * 读取动态答案。
	 *
	 * @param int $submission_id 提交 ID。
	 * @return array<int,array<string,string>>
	 */
	public function answers( int $submission_id ): array {
		global $wpdb;

		$table = InquirySchema::table( 'gm_form_submission_meta' );

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT * FROM {$table} WHERE submission_id = %d ORDER BY id ASC", $submission_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return array_map(
			static function ( $row ) {
				return array(
					'key'   => (string) $row['field_key'],
					'label' => (string) $row['field_label'],
					'type'  => (string) $row['field_type'],
					'value' => (string) $row['value'],
				);
			},
			(array) $rows
		);
	}

	/**
	 * 保存产品快照。
	 *
	 * @param int   $submission_id 提交 ID。
	 * @param array $products      产品数组。
	 */
	public function save_products( int $submission_id, array $products ): void {
		global $wpdb;

		$table = InquirySchema::table( 'gm_submission_products' );

		foreach ( $products as $product ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'submission_id' => $submission_id,
					'product_id'    => (int) ( $product['id'] ?? 0 ),
					'product_name'  => (string) ( $product['name'] ?? '' ),
					'product_model' => (string) ( $product['model'] ?? '' ),
					'product_type'  => (string) ( $product['type'] ?? '' ),
					'permalink'     => (string) ( $product['permalink'] ?? '' ),
				)
			);
		}
	}

	/**
	 * 读取产品快照。
	 *
	 * @param int $submission_id 提交 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function products( int $submission_id ): array {
		global $wpdb;

		$table = InquirySchema::table( 'gm_submission_products' );

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT * FROM {$table} WHERE submission_id = %d ORDER BY id ASC", $submission_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$out = array();

		foreach ( (array) $rows as $row ) {
			$out[] = array(
				'id'        => (int) $row['product_id'],
				'name'      => (string) $row['product_name'],
				'model'     => (string) $row['product_model'],
				'type'      => (string) $row['product_type'],
				'permalink' => (string) $row['permalink'],
			);
		}

		return $out;
	}

	/**
	 * 行数据解析。
	 *
	 * @param array<string,mixed> $row 行。
	 * @return array<string,mixed>
	 */
	private function hydrate( array $row ): array {
		$row['id']           = (int) $row['id'];
		$row['form_id']      = (int) $row['form_id'];
		$row['form_version'] = (int) $row['form_version'];
		$row['assignee_id']  = (int) $row['assignee_id'];
		$row['consent']      = (int) $row['consent'];

		$snapshot = json_decode( (string) ( $row['field_snapshot'] ?? '' ), true );
		$row['field_snapshot'] = is_array( $snapshot ) ? $snapshot : array();

		$products = json_decode( (string) ( $row['product_snapshot'] ?? '' ), true );
		$row['product_snapshot'] = is_array( $products ) ? $products : array();

		$attribution = json_decode( (string) ( $row['attribution'] ?? '' ), true );
		$row['attribution'] = is_array( $attribution ) ? $attribution : array();

		return $row;
	}

	/**
	 * 某访客（或 IP）当天的提交数。
	 *
	 * @param string $visitor_id 访客 ID。
	 * @param string $ip         客户端 IP。
	 */
	public function count_today_for( string $visitor_id, string $ip ): int {
		global $wpdb;

		$start = current_time( 'Y-m-d' ) . ' 00:00:00';

		// 优先按 IP 计数：visitor_id 由客户端提供，可被随意更换，
		// 只按 visitor_id 计数会让每日上限形同虚设。
		if ( '' !== $ip ) {
			return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . self::table() . ' WHERE ip = %s AND created_at >= %s',
					$ip,
					$start
				)
			);
		}

		if ( '' === $visitor_id ) {
			return 0;
		}

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . self::table() . ' WHERE visitor_id = %s AND created_at >= %s',
				$visitor_id,
				$start
			)
		);
	}

	/**
	 * 将超过保留期的询盘 IP 匿名化。
	 *
	 * @param int $days 保留天数。
	 * @return int 受影响行数。
	 */
	public function anonymize_ips( int $days ): int {
		global $wpdb;

		$cutoff = wp_date( 'Y-m-d H:i:s', time() - max( 1, $days ) * DAY_IN_SECONDS );

		return (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE ' . self::table() . " SET ip = '' WHERE ip <> '' AND created_at < %s",
				$cutoff
			)
		);
	}
}
