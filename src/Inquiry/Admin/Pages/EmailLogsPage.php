<?php
/**
 * Email Logs。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Admin\InquiryMenu;
use GMProductCore\Inquiry\Email\EmailDispatcher;
use GMProductCore\Inquiry\Repositories\EmailLogRepository;
use GMProductCore\Inquiry\Repositories\SubmissionRepository;

defined( 'ABSPATH' ) || exit;

/**
 * 发送日志、重试、重发、导出。
 */
final class EmailLogsPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-email-logs';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_email_logs';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Email Logs', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'view_gm_email_logs';
	}

	/**
	 * 处理。
	 */
	protected function handle(): void {
		$get_action = isset( $_GET['gm_action'] ) ? sanitize_key( wp_unslash( (string) $_GET['gm_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'export' === $get_action ) {
			$this->export();
		}

		if ( ! isset( $_POST['gm_inquiry_logs_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_logs_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		$action = sanitize_key( (string) $this->post( 'gm_action' ) );
		$log_id = absint( (string) $this->post( 'log_id' ) );

		if ( 'retry' === $action && current_user_can( 'retry_gm_email' ) ) {
			$ok = ( new EmailDispatcher() )->retry( $log_id );
			$this->flash( $ok ? 'success' : 'error', $ok ? __( 'Email queued for retry.', 'gm-product-core' ) : __( 'Only failed emails can be retried.', 'gm-product-core' ) );
		} elseif ( 'resend' === $action && current_user_can( 'manage_gm_inquiries' ) ) {
			$new_id = ( new EmailDispatcher() )->resend( $log_id );
			$this->flash( $new_id > 0 ? 'success' : 'error', $new_id > 0 ? __( 'Email queued for resend. The action is recorded.', 'gm-product-core' ) : __( 'Only sent emails can be resent.', 'gm-product-core' ) );
		}

		$this->redirect();
	}

	/**
	 * 导出日志 CSV。
	 */
	private function export(): void {
		if ( ! current_user_can( 'view_gm_email_logs' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'gm-product-core' ) );
		}

		check_admin_referer( 'gm_inquiry_logs_export' );

		$result = ( new EmailLogRepository() )->query( $this->filters(), 1, 1000 );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="gm-email-logs-' . gmdate( 'Ymd-His' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );

		if ( false === $out ) {
			exit;
		}

		fputcsv( $out, \GMProductCore\Support\Csv::row( array(  'Log ID', 'Inquiry ID', 'Type', 'Recipient', 'Subject', 'Status', 'Queued', 'Sent', 'Retry Count', 'Last Error'  ) ) );

		$submissions = new SubmissionRepository();

		foreach ( $result['items'] as $log ) {
			$submission = $submissions->find( (int) $log['submission_id'] );

			fputcsv( $out, \GMProductCore\Support\Csv::row( array( 
					(int) $log['id'],
					is_array( $submission ) ? (string) $submission['reference'] : (string) $log['submission_id'],
					(string) $log['email_type'],
					(string) $log['recipient'],
					(string) $log['subject'],
					(string) $log['status'],
					(string) $log['queued_at'],
					(string) $log['sent_at'],
					(int) $log['retry_count'],
					(string) $log['last_error'],
				 ) ) );
		}

		fclose( $out );
		exit;
	}

	/**
	 * 过滤条件。
	 *
	 * @return array<string,mixed>
	 */
	private function filters(): array {
		return array(
			'inquiry'   => isset( $_GET['inquiry'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['inquiry'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'email_type' => isset( $_GET['email_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['email_type'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'status'    => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['date_from'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['date_to'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();
		$this->open();
		$this->notices();

		$filters     = $this->filters();
		$page        = max( 1, isset( $_GET['paged'] ) ? absint( wp_unslash( (string) $_GET['paged'] ) ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$result      = ( new EmailLogRepository() )->query( $filters, $page, 30 );
		$submissions = new SubmissionRepository();
		$export_url  = wp_nonce_url( $this->url( array_merge( $filters, array( 'gm_action' => 'export' ) ) ), 'gm_inquiry_logs_export' );

		$this->head(
			__( 'Email Logs', 'gm-product-core' ),
			__( 'Track each queued message independently.', 'gm-product-core' ),
			sprintf( '<a class="btn" href="%s">%s</a>', esc_url( $export_url ), esc_html__( 'Export Logs', 'gm-product-core' ) )
		);
		?>
		<div class="panel">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( $this->slug() ); ?>">
				<div class="grid">
					<div class="field">
						<label for="gm-inq-log-inquiry"><?php esc_html_e( 'Inquiry ID', 'gm-product-core' ); ?></label>
						<input id="gm-inq-log-inquiry" type="search" name="inquiry" value="<?php echo esc_attr( (string) $filters['inquiry'] ); ?>" placeholder="INQ-2026-00128">
					</div>
					<div class="field">
						<label for="gm-inq-log-type"><?php esc_html_e( 'Email Type', 'gm-product-core' ); ?></label>
						<select id="gm-inq-log-type" name="email_type">
							<option value=""><?php esc_html_e( 'All', 'gm-product-core' ); ?></option>
							<option value="admin" <?php selected( (string) $filters['email_type'], 'admin' ); ?>><?php esc_html_e( 'Admin', 'gm-product-core' ); ?></option>
							<option value="customer" <?php selected( (string) $filters['email_type'], 'customer' ); ?>><?php esc_html_e( 'Customer', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-log-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
						<select id="gm-inq-log-status" name="status">
							<option value=""><?php esc_html_e( 'All', 'gm-product-core' ); ?></option>
							<option value="pending" <?php selected( (string) $filters['status'], 'pending' ); ?>><?php esc_html_e( 'Pending', 'gm-product-core' ); ?></option>
							<option value="sent" <?php selected( (string) $filters['status'], 'sent' ); ?>><?php esc_html_e( 'Sent', 'gm-product-core' ); ?></option>
							<option value="failed" <?php selected( (string) $filters['status'], 'failed' ); ?>><?php esc_html_e( 'Failed', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-log-from"><?php esc_html_e( 'Date Range', 'gm-product-core' ); ?></label>
						<div style="display:flex;gap:8px">
							<input id="gm-inq-log-from" type="date" name="date_from" value="<?php echo esc_attr( (string) $filters['date_from'] ); ?>">
							<input type="date" name="date_to" value="<?php echo esc_attr( (string) $filters['date_to'] ); ?>">
						</div>
					</div>
				</div>
				<div class="actions" style="margin-top:12px">
					<button type="submit" class="btn primary"><?php esc_html_e( 'Filter', 'gm-product-core' ); ?></button>
					<a class="btn" href="<?php echo esc_url( $this->url() ); ?>"><?php esc_html_e( 'Reset', 'gm-product-core' ); ?></a>
				</div>
			</form>
		</div>

		<div class="panel">
			<table class="table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Inquiry', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Type', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Recipient', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Queued / Sent', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Retry', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Action', 'gm-product-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $result['items'] ) : ?>
						<tr><td colspan="7" class="muted"><?php esc_html_e( 'No email logs yet.', 'gm-product-core' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $result['items'] as $log ) : ?>
						<?php $submission = $submissions->find( (int) $log['submission_id'] ); ?>
						<tr>
							<td>
								<?php if ( is_array( $submission ) ) : ?>
									<a href="<?php echo esc_url( InquiryMenu::url( InquiryDetailPage::SLUG, array( 'id' => (int) $submission['id'] ) ) . '#emails' ); ?>"><?php echo esc_html( (string) $submission['reference'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( (string) $log['submission_id'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( ucfirst( (string) $log['email_type'] ) ); ?></td>
							<td><?php echo esc_html( (string) $log['recipient'] ); ?></td>
							<td><span class="tag<?php echo 'sent' === $log['status'] ? ' ok' : ''; ?>"><?php echo esc_html( ucfirst( (string) $log['status'] ) ); ?></span></td>
							<td><?php echo esc_html( mysql2date( 'H:i', (string) $log['queued_at'] ) . ' / ' . ( $log['sent_at'] ? mysql2date( 'H:i', (string) $log['sent_at'] ) : '—' ) ); ?></td>
							<td><?php echo esc_html( (string) (int) $log['retry_count'] ); ?></td>
							<td>
								<?php if ( 'failed' === $log['status'] && current_user_can( 'retry_gm_email' ) ) : ?>
									<form method="post" style="display:inline">
										<?php wp_nonce_field( self::NONCE, 'gm_inquiry_logs_nonce' ); ?>
										<input type="hidden" name="gm_action" value="retry">
										<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) $log['id'] ); ?>">
										<button type="submit" class="btn"><?php esc_html_e( 'Retry', 'gm-product-core' ); ?></button>
									</form>
								<?php elseif ( 'sent' === $log['status'] && current_user_can( 'manage_gm_inquiries' ) ) : ?>
									<form method="post" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Resend this email?', 'gm-product-core' ) ); ?>');">
										<?php wp_nonce_field( self::NONCE, 'gm_inquiry_logs_nonce' ); ?>
										<input type="hidden" name="gm_action" value="resend">
										<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) $log['id'] ); ?>">
										<button type="submit" class="btn"><?php esc_html_e( 'Resend', 'gm-product-core' ); ?></button>
									</form>
								<?php else : ?>
									<span class="muted">—</span>
								<?php endif; ?>
								<?php if ( is_array( $submission ) ) : ?>
									<a href="<?php echo esc_url( InquiryMenu::url( InquiryDetailPage::SLUG, array( 'id' => (int) $submission['id'] ) ) ); ?>"><?php esc_html_e( 'View', 'gm-product-core' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( ! empty( $log['last_error'] ) ) : ?>
							<tr><td colspan="7" class="muted"><?php echo esc_html( (string) $log['last_error'] ); ?></td></tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="gm-inq-note"><?php esc_html_e( 'Inquiry is saved independently of email delivery. Retry failed jobs only; successful messages require explicit resend and audit.', 'gm-product-core' ); ?></div>
		</div>
		<?php
		$this->pagination( $page, (int) $result['pages'], $filters );
		$this->close();
	}
}
