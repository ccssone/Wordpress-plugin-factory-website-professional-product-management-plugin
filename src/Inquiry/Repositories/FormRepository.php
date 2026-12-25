<?php
/**
 * 表单数据访问。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Repositories;

use GMProductCore\Inquiry\Database\InquirySchema;

defined( 'ABSPATH' ) || exit;

/**
 * gm_forms 表。
 */
final class FormRepository {

	/**
	 * 表名。
	 */
	public static function table(): string {
		return InquirySchema::table( 'gm_forms' );
	}

	/**
	 * 按 ID 读取。
	 *
	 * @param int $id 表单 ID。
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
	 * 批量读取。
	 *
	 * @param int[] $ids ID 列表。
	 * @return array<int,array<string,mixed>>
	 */
	public function find_many( array $ids ): array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( ! $ids ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows         = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . " WHERE id IN ($placeholders) ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				...$ids
			),
			ARRAY_A
		);

		$out = array();

		foreach ( (array) $rows as $row ) {
			$form                       = $this->hydrate( $row );
			$out[ (int) $form['id'] ] = $form;
		}

		return $out;
	}

	/**
	 * 列表查询。
	 *
	 * @param array<string,mixed> $args 参数：status / search / include_disabled / orderby。
	 * @return array<int,array<string,mixed>>
	 */
	public function all( array $args = array() ): array {
		global $wpdb;

		$sql    = 'SELECT * FROM ' . self::table() . ' WHERE 1=1';
		$params = array();

		if ( ! empty( $args['status'] ) ) {
			$sql     .= ' AND status = %s';
			$params[] = (string) $args['status'];
		} elseif ( empty( $args['include_disabled'] ) ) {
			$sql .= " AND status <> 'trashed'";
		}

		if ( ! empty( $args['search'] ) ) {
			$sql     .= ' AND name LIKE %s';
			$params[] = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
		}

		$orderby = (string) ( $args['orderby'] ?? 'id' );

		if ( ! in_array( $orderby, array( 'id', 'name', 'status', 'updated_at' ), true ) ) {
			$orderby = 'id';
		}

		$sql .= ' ORDER BY ' . $orderby . ' ' . ( 'name' === $orderby ? 'ASC' : 'DESC' );

		if ( ! empty( $args['limit'] ) ) {
			$sql .= ' LIMIT ' . max( 1, (int) $args['limit'] );
		}

		$rows = $params
			? $wpdb->get_results( $wpdb->prepare( $sql, ...$params ), ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			: $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array();

		foreach ( (array) $rows as $row ) {
			$out[] = $this->hydrate( $row );
		}

		return $out;
	}

	/**
	 * 已发布表单。
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function published(): array {
		return $this->all( array( 'status' => 'published' ) );
	}

	/**
	 * 新建。
	 *
	 * @param array<string,mixed> $data 数据。
	 */
	public function insert( array $data ): int {
		global $wpdb;

		$now = current_time( 'mysql' );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'name'           => (string) ( $data['name'] ?? '' ),
				'status'         => (string) ( $data['status'] ?? 'draft' ),
				'display_mode'   => (string) ( $data['display_mode'] ?? 'inline' ),
				'after_submit'   => (string) ( $data['after_submit'] ?? 'success_message' ),
				'success_message' => (string) ( $data['success_message'] ?? '' ),
				'redirect_url'   => (string) ( $data['redirect_url'] ?? '' ),
				'form_version'   => max( 1, (int) ( $data['form_version'] ?? 1 ) ),
				'fields'         => wp_json_encode( array_values( (array) ( $data['fields'] ?? array() ) ) ),
				'settings'       => wp_json_encode( (array) ( $data['settings'] ?? array() ) ),
				'created_by'     => (int) ( $data['created_by'] ?? get_current_user_id() ),
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * 更新。
	 *
	 * @param int                 $id   表单 ID。
	 * @param array<string,mixed> $data 数据。
	 */
	public function update( int $id, array $data ): bool {
		global $wpdb;

		if ( $id <= 0 ) {
			return false;
		}

		$row = array();

		foreach ( array( 'name', 'status', 'display_mode', 'after_submit', 'success_message', 'redirect_url' ) as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				$row[ $key ] = (string) $data[ $key ];
			}
		}

		if ( array_key_exists( 'form_version', $data ) ) {
			$row['form_version'] = max( 1, (int) $data['form_version'] );
		}

		if ( array_key_exists( 'fields', $data ) ) {
			$row['fields'] = wp_json_encode( array_values( (array) $data['fields'] ) );
		}

		if ( array_key_exists( 'settings', $data ) ) {
			$row['settings'] = wp_json_encode( (array) $data['settings'] );
		}

		if ( ! $row ) {
			return false;
		}

		$row['updated_at'] = current_time( 'mysql' );

		return false !== $wpdb->update( self::table(), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * 删除。
	 *
	 * @param int $id 表单 ID。
	 */
	public function delete( int $id ): bool {
		global $wpdb;

		return false !== $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * 统计。
	 *
	 * @param string $status 状态；空字符串表示全部。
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
	 * 把数据库行转成业务数组。
	 *
	 * @param array<string,mixed> $row 行。
	 * @return array<string,mixed>
	 */
	private function hydrate( array $row ): array {
		$row['id']           = (int) $row['id'];
		$row['form_version'] = (int) $row['form_version'];
		$row['created_by']   = (int) $row['created_by'];

		$fields = json_decode( (string) ( $row['fields'] ?? '' ), true );

		$row['fields'] = is_array( $fields ) ? array_values( $fields ) : array();

		$settings = json_decode( (string) ( $row['settings'] ?? '' ), true );

		$row['settings'] = is_array( $settings ) ? $settings : array();

		return $row;
	}
}
