<?php
/**
 * 邮件模块装配。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 事件 → 队列 → 发送。
 */
final class EmailModule implements ModuleInterface {

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		( new EmailQueueWorker() )->register();

		add_action( 'gm_inquiry_submitted', array( $this, 'on_submitted' ), 10, 2 );
		add_action( 'init', array( $this, 'ensure_cron' ) );
	}

	/**
	 * 询盘保存后创建邮件任务。
	 *
	 * @param int                 $submission_id 提交 ID。
	 * @param array<string,mixed> $form          表单。
	 */
	public function on_submitted( int $submission_id, array $form = array() ): void {
		( new EmailDispatcher() )->dispatch( $submission_id, $form );
	}

	/**
	 * 周期兜底任务：每小时检查一次队列，避免单次 spawn 失败后无人处理。
	 * 正常发送仍由提交后调度的单次任务（约 30 秒）完成。
	 */
	public function ensure_cron(): void {
		if ( ! wp_next_scheduled( EmailQueueWorker::CRON_HOOK ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', EmailQueueWorker::CRON_HOOK );
		}
	}
}
