<?php
/**
 * 迁移 110：Inquiry & Forms 数据表与标准表单。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database\Migrations;

use GMProductCore\Database\MigrationInterface;
use GMProductCore\Inquiry\Database\InquirySchema;
use GMProductCore\Inquiry\Services\FormService;

defined( 'ABSPATH' ) || exit;

/**
 * 1.0.1 → 1.1.0：新增询盘模块的 10 张表，并播种标准询盘表单。
 */
final class Migration_110 implements MigrationInterface {

	/**
	 * 迁移编号。
	 */
	public function id(): string {
		return '110';
	}

	/**
	 * 说明。
	 */
	public function description(): string {
		return '新增 Inquiry & Forms 数据表并播种标准询盘表单';
	}

	/**
	 * 执行。
	 */
	public function up(): void {
		InquirySchema::install();

		$form_id = FormService::ensure_standard_form();

		if ( $form_id > 0 && \GMProductCore\Inquiry\Settings::default_form_id() <= 0 ) {
			\GMProductCore\Inquiry\Settings::set_default_form_id( $form_id );
		}
	}
}
