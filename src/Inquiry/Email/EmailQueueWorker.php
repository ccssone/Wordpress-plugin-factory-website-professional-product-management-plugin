<?php
/**
 * 邮件队列执行器。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

use GMProductCore\Inquiry\Repositories\EmailLogRepository;
use GMProductCore\Inquiry\Repositories\EmailQueueRepository;

defined( 'ABSPATH' ) || exit;

/**
 * WP-Cron 驱动的异步发送。
 */
final class EmailQueueWorker {

	/**
	 * 单次任务 Hook。
	 */
	public const HOOK = 'gm_inquiry_run_email_queue';

	/**
	 * 周期保底 Hook。
	 */
	public const CRON_HOOK = 'gm_inquiry_email_queue_cron';

	/**
	 * 最大尝试次数。
	 */
	public const MAX_ATTEMPTS = 5;

	/**
	 * 注册 hook。
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'run' ) );
		add_action( self::CRON_HOOK, array( $this, 'run' ) );
	}

	/**
	 * 安排一次执行。
	 *
	 * @param int $delay 延迟秒数。
	 */
	public static function schedule( int $delay = 30 ): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + max( 5, $delay ), self::HOOK );
		}

		if ( function_exists( 'spawn_cron' ) && ! ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			spawn_cron( time() );
		}
	}

	/**
	 * 执行队列。
	 */
	public function run(): void {
		$queue = new EmailQueueRepository();
		$logs  = new EmailLogRepository();

		$queue->reset_stale( 15 );

		$rows = $queue->claim( 10 );

		foreach ( $rows as $row ) {
			$log = $logs->find( (int) $row['log_id'] );

			if ( ! is_array( $log ) ) {
				$queue->complete( (int) $row['id'], (string) $row['lock_token'] );
				continue;
			}

			if ( 'sent' === (string) $log['status'] ) {
				$queue->complete( (int) $row['id'], (string) $row['lock_token'] );
				continue;
			}

			$payload = json_decode( (string) $row['payload'], true );

			if ( ! is_array( $payload ) || empty( $payload['to'] ) ) {
				$logs->update(
					(int) $log['id'],
					array(
						'status'     => 'failed',
						'last_error' => MailSettings::redact( __( 'Email payload is missing or invalid.', 'gm-product-core' ) ),
					)
				);
				$queue->release( (int) $row['id'], (string) $row['lock_token'], true );
				continue;
			}

			if ( ! MailSettings::is_configured() ) {
				$logs->update(
					(int) $log['id'],
					array(
						'status'      => 'failed',
						'retry_count' => (int) $row['attempts'],
						'last_error'  => __( 'Email settings are not configured. Open Email Settings, save a sending account, then retry this email.', 'gm-product-core' ),
					)
				);
				$queue->release( (int) $row['id'], (string) $row['lock_token'], true );
				continue;
			}

			$result  = MailerFactory::make()->send( $payload );
			$attempt = (int) $row['attempts'];

			if ( $result->ok ) {
				$logs->update(
					(int) $log['id'],
					array(
						'status'              => 'sent',
						'sent_at'             => current_time( 'mysql' ),
						'retry_count'         => max( 0, $attempt - 1 ),
						'last_error'          => '',
						'provider_message_id' => $result->message_id,
					)
				);
				$queue->complete( (int) $row['id'], (string) $row['lock_token'] );
				continue;
			}

			$final = $attempt >= self::MAX_ATTEMPTS;

			$logs->update(
				(int) $log['id'],
				array(
					'status'      => $final ? 'failed' : 'pending',
					'retry_count' => $attempt,
					'last_error'  => MailSettings::redact( $result->error ),
				)
			);

			$queue->release(
				(int) $row['id'],
				(string) $row['lock_token'],
				$final,
				(int) min( HOUR_IN_SECONDS, 60 * ( 2 ** max( 0, $attempt - 1 ) ) )
			);
		}

		if ( $queue->pending_count() > 0 ) {
			self::schedule( 60 );
		}
	}
}
