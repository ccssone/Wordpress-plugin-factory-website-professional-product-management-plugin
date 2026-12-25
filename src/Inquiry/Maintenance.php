<?php
/**
 * 保留策略与后台定时任务。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Inquiry\Repositories\EmailLogRepository;
use GMProductCore\Inquiry\Repositories\EmailQueueRepository;
use GMProductCore\Inquiry\Repositories\SubmissionRepository;
use GMProductCore\Inquiry\Repositories\VisitorRepository;

defined( 'ABSPATH' ) || exit;

/**
 * 每日清理：访客事件、IP、邮件日志、队列。
 */
final class Maintenance implements ModuleInterface {

	/**
	 * Hook。
	 */
	public const HOOK = 'gm_inquiry_daily_maintenance';

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'run' ) );
		add_action( 'init', array( $this, 'ensure_cron' ) );
	}

	/**
	 * 注册每日任务。
	 */
	public function ensure_cron(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * 执行清理。
	 */
	public function run(): void {
		$visitors = new VisitorRepository();

		$event_days = max( 7, (int) Settings::get( 'tracking.event_retention_days', 90 ) );
		$ip_days    = max( 1, (int) Settings::get( 'tracking.ip_retention_days', 30 ) );

		$visitors->purge_events( $event_days );
		$visitors->anonymize_ips( $ip_days );

		// 询盘提交记录中的 IP 与访客表使用同一保留期。
		( new SubmissionRepository() )->anonymize_ips( $ip_days );

		( new EmailLogRepository() )->purge( 90 );
		( new EmailQueueRepository() )->purge( 30 );
	}
}
