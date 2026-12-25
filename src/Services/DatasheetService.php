<?php
/**
 * 规格书服务。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 产品规格书（PDF）的业务层。
 *
 * 设计要点（D4 / D5）：
 * - **不建独立 CPT**，文件就是 WordPress 媒体库里的附件；
 * - **不建独立后台菜单**，全部在产品编辑页内完成；
 * - 业务信息（版本、语言、显示名、状态）存在**附件**的 Meta 上，
 *   产品与附件之间是 datasheet 关系，由 RelationsService 统一维护。
 *
 * 多版本策略：同一产品可以有多份规格书（不同版本、不同语言）。
 * 前端默认只展示 `active`，历史版本保留为 `archived`。
 */
final class DatasheetService {

	/**
	 * 允许的文件 MIME。
	 *
	 * @return string[]
	 */
	public static function allowed_mimes(): array {
		return array( 'application/pdf' );
	}

	/**
	 * 规格书状态。
	 *
	 * @return string[]
	 */
	public static function statuses(): array {
		return array( 'active', 'archived' );
	}

	/**
	 * 读取某产品的规格书列表（按排序）。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function get_for_product( int $product_id ): array {
		$relations = new RelationsService();
		$rows      = array();

		foreach ( $relations->get_relations( $product_id, 'datasheet', array( 'include_archived' => true ) ) as $relation ) {
			$attachment_id = (int) $relation['target_id'];
			$attachment    = get_post( $attachment_id );

			if ( ! $attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type ) {
				continue;
			}

			$title = (string) get_post_meta( $attachment_id, '_gm_datasheet_title', true );

			$rows[] = array(
				'attachment_id' => $attachment_id,
				'title'         => '' !== $title ? $title : $attachment->post_title,
				'filename'      => $attachment->post_title,
				'version'       => (string) get_post_meta( $attachment_id, '_gm_datasheet_version', true ),
				'language'      => (string) get_post_meta( $attachment_id, '_gm_datasheet_language', true ),
				'status'        => (string) ( get_post_meta( $attachment_id, '_gm_datasheet_status', true ) ?: 'active' ),
				'sort_order'    => (int) $relation['sort_order'],
				'uploaded_at'   => (string) get_post_meta( $attachment_id, '_gm_datasheet_uploaded_at', true ),
			);
		}

		usort(
			$rows,
			static fn( $a, $b ) => $a['sort_order'] <=> $b['sort_order']
		);

		return $rows;
	}

	/**
	 * 保存某产品的规格书列表。
	 *
	 * 语义：以提交的列表为准——提交里没有的附件会被解除关联（附件本身不删除）。
	 *
	 * @param int                              $product_id 产品 ID。
	 * @param array<int,array<string,mixed>>   $rows       每行 attachment_id/title/version/language/status。
	 * @return int 生效的行数。
	 */
	public function save_for_product( int $product_id, array $rows ): int {
		if ( $product_id <= 0 ) {
			return 0;
		}

		$relations_service = new RelationsService();
		$clean             = array();
		$seen              = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$attachment_id = (int) ( $row['attachment_id'] ?? 0 );

			if ( $attachment_id <= 0 || isset( $seen[ $attachment_id ] ) ) {
				continue;
			}

			$attachment = get_post( $attachment_id );

			if ( ! $attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type ) {
				Logger::warning( '规格书附件不存在或类型不对', array( 'attachment_id' => $attachment_id ) );
				continue;
			}

			// 只能关联当前用户有权编辑的附件，避免越权改写他人的规格书 Meta。
			if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
				Logger::warning( '规格书附件无编辑权限', array( 'attachment_id' => $attachment_id ) );
				continue;
			}

			$seen[ $attachment_id ] = true;

			$status = (string) ( $row['status'] ?? 'active' );

			$clean[] = array(
				'attachment_id' => $attachment_id,
				'title'         => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
				'version'       => sanitize_text_field( (string) ( $row['version'] ?? '' ) ),
				'language'      => sanitize_text_field( (string) ( $row['language'] ?? '' ) ),
				'status'        => in_array( $status, self::statuses(), true ) ? $status : 'active',
			);
		}

		// 写附件上的业务 Meta。
		$now = current_time( 'mysql' );

		foreach ( $clean as $row ) {
			$attachment_id = $row['attachment_id'];

			update_post_meta( $attachment_id, '_gm_datasheet_title', $row['title'] );
			update_post_meta( $attachment_id, '_gm_datasheet_version', $row['version'] );
			update_post_meta( $attachment_id, '_gm_datasheet_language', $row['language'] );
			update_post_meta( $attachment_id, '_gm_datasheet_status', $row['status'] );

			if ( '' === (string) get_post_meta( $attachment_id, '_gm_datasheet_uploaded_at', true ) ) {
				update_post_meta( $attachment_id, '_gm_datasheet_uploaded_at', $now );
			}
		}

		// 同步关系：提交为准。
		$submitted_ids = array_column( $clean, 'attachment_id' );
		$current_ids   = array_map(
			static fn( $relation ) => (int) $relation['target_id'],
			$relations_service->get_relations( $product_id, 'datasheet', array( 'include_archived' => true ) )
		);

		foreach ( array_diff( $current_ids, $submitted_ids ) as $attachment_id ) {
			$relations_service->remove_relation( $product_id, (int) $attachment_id, 'datasheet' );
		}

		$order = 0;

		foreach ( $submitted_ids as $attachment_id ) {
			$order += 10;

			$relations_service->add_relation( $product_id, (int) $attachment_id, 'datasheet', array( 'sort_order' => $order ) );
		}

		$relations_service->sync_relation_order( $product_id, 'datasheet', array_map( 'intval', $submitted_ids ) );

		/**
		 * 产品规格书已保存。
		 *
		 * @param int   $product_id 产品 ID。
		 * @param array $clean      清洗后的规格书列表。
		 */
		do_action( 'gm_core_datasheets_saved', $product_id, $clean );

		return count( $clean );
	}

	/**
	 * 前端用的规格书列表（只取 active）。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<int,array<string,mixed>>
	 */
	public function get_frontend_list( int $product_id ): array {
		$out = array();

		foreach ( $this->get_for_product( $product_id ) as $row ) {
			if ( 'active' !== $row['status'] ) {
				continue;
			}

			$out[] = $row;
		}

		return $out;
	}
}
