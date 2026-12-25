<?php
/**
 * 迁移 111：询盘体验优化。
 *
 * - 询盘表增加公司 / 电话 / 归因字段；
 * - 标准表单补齐 Company Name、Phone / WhatsApp；
 * - 默认启用数学验证码与每日提交上限。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database\Migrations;

use GMProductCore\Database\MigrationInterface;
use GMProductCore\Inquiry\Database\InquirySchema;
use GMProductCore\Inquiry\Services\FormService;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 1.1.0 → 1.1.1。
 */
final class Migration_111 implements MigrationInterface {

	/**
	 * 迁移编号。
	 */
	public function id(): string {
		return '111';
	}

	/**
	 * 说明。
	 */
	public function description(): string {
		return '询盘：公司/电话/归因字段、标准表单新增字段、默认数学验证码与每日上限';
	}

	/**
	 * 执行。
	 */
	public function up(): void {
		InquirySchema::install();
		FormService::upgrade_standard_form();

		$settings = Settings::all();
		$patch    = array();

		$captcha = (string) ( $settings['submission']['captcha'] ?? '' );

		if ( in_array( $captcha, array( '', 'disabled', 'optional' ), true ) ) {
			$patch['captcha'] = 'math';
		}

		if ( empty( $settings['submission']['daily_limit'] ) ) {
			$patch['daily_limit'] = 5;
		}

		if ( $patch ) {
			Settings::save( array( 'submission' => $patch ) );
		}

		// 1.6.0 的客户确认模板升级为品牌邮件文案（只替换完全未改动的默认值）。
		$notify = Settings::notifications();
		$old_subject = 'We received your inquiry {{inquiry_id}}';
		$old_body    = "Dear {{customer_name}},\n\nthank you for contacting us. We received {{inquiry_id}}.\n\nSummary: {{inquiry_summary}}\nContact: {{company_contact}}";

		if ( $old_subject === (string) ( $notify['customer']['subject'] ?? '' )
			&& $old_body === (string) ( $notify['customer']['body'] ?? '' ) ) {
			Settings::save_notifications(
				array(
					'customer' => array(
						'subject' => 'Thank You for Your Inquiry – {{inquiry_id}}',
						'body'    => "Dear {{customer_name}},\n\nThank you for contacting us. We have successfully received your inquiry and our team will review your requirements shortly.",
					),
				)
			);
		}
	}
}
