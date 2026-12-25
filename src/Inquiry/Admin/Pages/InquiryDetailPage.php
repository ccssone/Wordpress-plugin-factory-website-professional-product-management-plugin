<?php
/**
 * 询盘详情。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Admin\InquiryMenu;
use GMProductCore\Inquiry\Email\EmailDispatcher;
use GMProductCore\Inquiry\Repositories\EmailLogRepository;
use GMProductCore\Inquiry\Repositories\NoteRepository;
use GMProductCore\Inquiry\Repositories\SubmissionRepository;
use GMProductCore\Inquiry\Repositories\VisitorRepository;
use GMProductCore\Inquiry\Services\ProductCatalog;

defined( 'ABSPATH' ) || exit;

/**
 * 客户与询盘详情、产品快照、访客轨迹、跟进、邮件。
 */
final class InquiryDetailPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = InquiryMenu::DETAIL_SLUG;

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Inquiry Detail', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'view_gm_inquiries';
	}

	/**
	 * 状态标签。
	 *
	 * @return array<string,string>
	 */
	public static function statuses(): array {
		return array(
			'new'        => __( 'New', 'gm-product-core' ),
			'processing' => __( 'Processing', 'gm-product-core' ),
			'replied'    => __( 'Replied', 'gm-product-core' ),
			'qualified'  => __( 'Qualified', 'gm-product-core' ),
			'closed'     => __( 'Closed', 'gm-product-core' ),
			'spam'       => __( 'Spam', 'gm-product-core' ),
		);
	}

	/**
	 * 处理动作。
	 */
	protected function handle(): void {
		if ( ! isset( $_POST['gm_inquiry_detail_nonce'] ) ) {
			return;
		}

		$id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $id ) {
			return;
		}

		if ( ! $this->verify_nonce( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed. Please try again.', 'gm-product-core' ) );
			wp_safe_redirect( $this->url( array( 'id' => $id ) ) );
			exit;
		}

		$repo       = new SubmissionRepository();
		$submission = $repo->find( $id );

		if ( ! is_array( $submission ) ) {
			wp_die( esc_html__( 'Inquiry not found.', 'gm-product-core' ) );
		}

		$action = (string) sanitize_key( (string) $this->post( 'gm_action' ) );
		$notes  = new NoteRepository();

		if ( 'update_status' === $action && current_user_can( 'manage_gm_inquiries' ) ) {
			$status = sanitize_key( (string) $this->post( 'status' ) );

			if ( isset( self::statuses()[ $status ] ) ) {
				$repo->update( $id, array( 'status' => $status ) );
				$notes->add( $id, get_current_user_id(), 'status', sprintf( 'Status changed to %s.', self::statuses()[ $status ] ) );
				$this->flash( 'success', __( 'Status updated.', 'gm-product-core' ) );
			}
		} elseif ( 'update_assignee' === $action && current_user_can( 'manage_gm_inquiries' ) ) {
			$assignee = absint( (string) $this->post( 'assignee_id' ) );
			$repo->update( $id, array( 'assignee_id' => $assignee ) );
			$name = $assignee > 0 ? (string) get_the_author_meta( 'display_name', $assignee ) : __( 'Unassigned', 'gm-product-core' );
			$notes->add( $id, get_current_user_id(), 'assignee', sprintf( 'Assignee changed to %s.', $name ) );
			$this->flash( 'success', __( 'Assignee updated.', 'gm-product-core' ) );
		} elseif ( 'add_note' === $action && current_user_can( 'manage_gm_inquiries' ) ) {
			$note = trim( sanitize_textarea_field( (string) $this->post( 'note' ) ) );

			if ( '' === $note ) {
				$this->flash( 'error', __( 'Note cannot be empty.', 'gm-product-core' ) );
			} else {
				$notes->add( $id, get_current_user_id(), 'note', $note );
				$this->flash( 'success', __( 'Note added.', 'gm-product-core' ) );
			}
		} elseif ( 'retry_email' === $action && current_user_can( 'retry_gm_email' ) ) {
			$log_id = absint( (string) $this->post( 'log_id' ) );
			$log    = ( new EmailLogRepository() )->find( $log_id );

			if ( ! is_array( $log ) || (int) ( $log['submission_id'] ?? 0 ) !== $id ) {
				$this->flash( 'error', __( 'This email does not belong to the current inquiry.', 'gm-product-core' ) );
			} else {
				$ok = ( new EmailDispatcher() )->retry( $log_id );
				$this->flash( $ok ? 'success' : 'error', $ok ? __( 'Email queued for retry.', 'gm-product-core' ) : __( 'This email cannot be retried.', 'gm-product-core' ) );
			}
		} elseif ( 'resend_email' === $action && current_user_can( 'manage_gm_inquiries' ) ) {
			$log_id = absint( (string) $this->post( 'log_id' ) );
			$log    = ( new EmailLogRepository() )->find( $log_id );

			if ( ! is_array( $log ) || (int) ( $log['submission_id'] ?? 0 ) !== $id ) {
				$this->flash( 'error', __( 'This email does not belong to the current inquiry.', 'gm-product-core' ) );
			} else {
				$new_id = ( new EmailDispatcher() )->resend( $log_id );
				$this->flash( $new_id > 0 ? 'success' : 'error', $new_id > 0 ? __( 'Email queued for resend. The action is recorded.', 'gm-product-core' ) : __( 'This email cannot be resent.', 'gm-product-core' ) );
			}
		} elseif ( 'delete' === $action && current_user_can( 'manage_gm_inquiries' ) ) {
			if ( $repo->delete( $id ) ) {
				$this->flash( 'success', __( 'Inquiry deleted.', 'gm-product-core' ) );
			} else {
				$this->flash( 'error', __( 'This inquiry could not be deleted.', 'gm-product-core' ) );
			}

			wp_safe_redirect( InquiryMenu::url( InquiriesPage::SLUG ) );
			exit;
		}

		wp_safe_redirect( $this->url( array( 'id' => $id ) ) );
		exit;
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();

		$id         = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$repo       = new SubmissionRepository();
		$submission = $repo->find( $id );

		$this->open();
		$back = InquiryMenu::url( InquiriesPage::SLUG );

		if ( ! is_array( $submission ) ) {
			printf(
				'<div class="gm-inq-note is-error"><p>%s</p></div><p><a class="btn" href="%s">%s</a></p>',
				esc_html__( 'Inquiry not found.', 'gm-product-core' ),
				esc_url( $back ),
				esc_html__( 'Back to Inquiries', 'gm-product-core' )
			);
			$this->close();

			return;
		}

		$this->notices();

		$products = $repo->products( $id );
		$emails   = ( new EmailLogRepository() )->by_submission( $id );
		$notes    = ( new NoteRepository() )->all( $id );
		$visitor  = ( new VisitorRepository() )->events( (string) $submission['visitor_id'], 30 );
		$statuses = self::statuses();
		$form_url = InquiryMenu::url( BuilderPage::SLUG, array( 'id' => (int) $submission['form_id'] ) );

		?>
		<p><a href="<?php echo esc_url( $back ); ?>">← <?php esc_html_e( 'Back to Inquiries', 'gm-product-core' ); ?></a></p>

		<div class="head">
			<div>
				<h1><?php echo esc_html( (string) $submission['reference'] ); ?></h1>
				<div class="muted">
					<?php
					printf(
						/* translators: 1: 日期 2: 表单名 */
						esc_html__( '%1$s · submitted via %2$s', 'gm-product-core' ),
						esc_html( (string) $submission['created_at'] ),
						esc_html( (string) $submission['source_page_title'] )
					);
					?>
				</div>
			</div>
			<span class="tag"><?php echo esc_html( $statuses[ (string) $submission['status'] ] ?? (string) $submission['status'] ); ?></span>
		</div>

		<div class="panel">
			<h2><?php esc_html_e( 'Customer & Inquiry Details', 'gm-product-core' ); ?></h2>
			<div class="grid">
				<div class="field"><label><?php esc_html_e( 'Customer', 'gm-product-core' ); ?></label><div><?php echo esc_html( (string) $submission['customer_name'] ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Email', 'gm-product-core' ); ?></label><div><a href="mailto:<?php echo esc_attr( (string) $submission['customer_email'] ); ?>"><?php echo esc_html( (string) $submission['customer_email'] ); ?></a></div></div>
				<div class="field"><label><?php esc_html_e( 'Company', 'gm-product-core' ); ?></label><div><?php echo esc_html( (string) ( $submission['company_name'] ?: '—' ) ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Phone / WhatsApp', 'gm-product-core' ); ?></label><div><?php echo esc_html( (string) ( $submission['phone'] ?: '—' ) ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Product Type', 'gm-product-core' ); ?></label><div><?php echo esc_html( $submission['product_type'] ? ProductCatalog::type_label( (string) $submission['product_type'] ) : '—' ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Quantity', 'gm-product-core' ); ?></label><div><?php echo esc_html( (string) ( $submission['purchase_quantity'] ?: '—' ) ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Destination', 'gm-product-core' ); ?></label><div><?php echo esc_html( (string) ( $submission['destination_country'] ?: '—' ) ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Postal Code', 'gm-product-core' ); ?></label><div><?php echo esc_html( (string) ( $submission['postal_code'] ?: '—' ) ); ?></div></div>
				<div class="field" style="grid-column:1/-1"><label><?php esc_html_e( 'Requirements', 'gm-product-core' ); ?></label><div><?php echo nl2br( esc_html( (string) $submission['requirements'] ) ); ?></div></div>
				<div class="field"><label><?php esc_html_e( 'Source Page', 'gm-product-core' ); ?></label><div><a href="<?php echo esc_url( (string) $submission['source_page_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $submission['source_page_url'] ); ?></a></div></div>
				<div class="field"><label><?php esc_html_e( 'Form', 'gm-product-core' ); ?></label><div><a href="<?php echo esc_url( $form_url ); ?>"><?php echo esc_html( '#' . (int) $submission['form_id'] . ' (v' . (int) $submission['form_version'] . ')' ); ?></a></div></div>
				<div class="field"><label><?php esc_html_e( 'Consent', 'gm-product-core' ); ?></label><div><?php echo ! empty( $submission['consent'] ) ? esc_html__( 'Granted', 'gm-product-core' ) : esc_html__( 'Not recorded', 'gm-product-core' ); ?></div></div>
			</div>
		</div>

		<div class="panel">
			<h2><?php esc_html_e( 'Selected Products', 'gm-product-core' ); ?></h2>
			<table class="table">
				<thead><tr><th><?php esc_html_e( 'Product', 'gm-product-core' ); ?></th><th><?php esc_html_e( 'Model', 'gm-product-core' ); ?></th><th><?php esc_html_e( 'Product Type', 'gm-product-core' ); ?></th></tr></thead>
				<tbody>
					<?php if ( ! $products ) : ?>
						<tr><td colspan="3" class="muted"><?php esc_html_e( 'No products selected.', 'gm-product-core' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $products as $product ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $product['name'] ); ?></td>
							<td><?php echo esc_html( (string) ( $product['model'] ?: '—' ) ); ?></td>
							<td><?php echo esc_html( ProductCatalog::type_label( (string) $product['type'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $products ) : ?>
				<div class="foot">
					<?php esc_html_e( 'Product names and models are snapshots taken at submission time; they do not change if the product is renamed or unpublished.', 'gm-product-core' ); ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="grid">
			<div class="panel">
				<h2><?php esc_html_e( 'Status & Assignee', 'gm-product-core' ); ?></h2>
				<form method="post" style="margin-bottom:14px">
					<?php wp_nonce_field( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ); ?>
					<input type="hidden" name="gm_action" value="update_status">
					<div class="field">
						<label for="gm-inq-detail-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
						<select id="gm-inq-detail-status" name="status">
							<?php foreach ( $statuses as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( (string) $submission['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="btn primary"><?php esc_html_e( 'Update Status', 'gm-product-core' ); ?></button>
				</form>
				<form method="post">
					<?php wp_nonce_field( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ); ?>
					<input type="hidden" name="gm_action" value="update_assignee">
					<div class="field">
						<label for="gm-inq-detail-assignee"><?php esc_html_e( 'Assignee', 'gm-product-core' ); ?></label>
						<select id="gm-inq-detail-assignee" name="assignee_id">
							<option value="0"><?php esc_html_e( 'Unassigned', 'gm-product-core' ); ?></option>
							<?php foreach ( get_users( array( 'capability' => 'manage_gm_inquiries', 'fields' => array( 'ID', 'display_name' ) ) ) as $user ) : ?>
								<option value="<?php echo esc_attr( (string) $user->ID ); ?>" <?php selected( (int) $submission['assignee_id'], (int) $user->ID ); ?>><?php echo esc_html( (string) $user->display_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="btn"><?php esc_html_e( 'Update Assignee', 'gm-product-core' ); ?></button>
				</form>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Visitor Journey', 'gm-product-core' ); ?></h2>
				<?php if ( empty( $submission['visitor_id'] ) ) : ?>
					<p class="muted"><?php esc_html_e( 'No visitor profile was attached to this inquiry. This normally means analytics consent was not granted, or the visitor cookie was not established before the form was submitted. New inquiries will show a journey once consent is given.', 'gm-product-core' ); ?></p>
				<?php elseif ( ! $visitor ) : ?>
					<p class="muted"><?php esc_html_e( 'A visitor profile exists, but no consent-permitted events were recorded before this submission.', 'gm-product-core' ); ?></p>
				<?php else : ?>
					<ul class="gm-inq-events">
						<?php foreach ( $visitor as $event ) : ?>
							<li><span class="muted"><?php echo esc_html( (string) $event['created_at'] ); ?></span> · <strong><?php echo esc_html( (string) $event['event_type'] ); ?></strong> · <?php echo esc_html( (string) $event['url'] ); ?></li>
						<?php endforeach; ?>
					</ul>
					<div class="foot"><?php esc_html_e( 'Only events collected after consent are stored.', 'gm-product-core' ); ?></div>
				<?php endif; ?>
			</div>
		</div>

		<div class="panel">
			<h2><?php esc_html_e( 'Attribution (Google Ads / UTM)', 'gm-product-core' ); ?></h2>
			<?php $attribution = (array) ( $submission['attribution'] ?? array() ); ?>
			<?php
			$gm_attribution_keys = array( 'gclid', 'gbraid', 'wbraid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content' );
			$gm_has_attribution  = (bool) array_filter( array_intersect_key( $attribution, array_flip( $gm_attribution_keys ) ) );
			?>
			<?php if ( ! $gm_has_attribution ) : ?>
				<p class="muted"><?php esc_html_e( 'No click ID or campaign parameters were recorded. Direct and organic visits normally have none; for Google Ads, enable auto-tagging and accept analytics consent before submitting.', 'gm-product-core' ); ?></p>
			<?php else : ?>
				<table class="table">
					<tbody>
						<?php
						$gm_labels = array(
							'gclid'        => 'GCLID',
							'gbraid'       => 'GBRAID',
							'wbraid'       => 'WBRAID',
							'utm_source'   => 'UTM Source',
							'utm_medium'   => 'UTM Medium',
							'utm_campaign' => 'UTM Campaign',
							'utm_term'     => 'UTM Term',
							'utm_content'  => 'UTM Content',
							'landing_page' => 'Landing Page',
							'referrer'     => 'Referrer',
							'captured_at'  => 'Captured At',
						);

						foreach ( $gm_labels as $gm_key => $gm_label ) :
							if ( empty( $attribution[ $gm_key ] ) ) :
								continue;
							endif;
							?>
							<tr>
								<th style="width:160px"><?php echo esc_html( $gm_label ); ?></th>
								<td><?php echo esc_html( (string) $attribution[ $gm_key ] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<div class="panel">
			<h2><?php esc_html_e( 'Follow-up & Internal Notes', 'gm-product-core' ); ?></h2>
			<form method="post" style="margin-bottom:16px">
				<?php wp_nonce_field( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ); ?>
				<input type="hidden" name="gm_action" value="add_note">
				<div class="field">
					<label for="gm-inq-note"><?php esc_html_e( 'Add note', 'gm-product-core' ); ?></label>
					<textarea id="gm-inq-note" name="note" rows="3" placeholder="<?php esc_attr_e( 'Internal note (never sent to the customer)', 'gm-product-core' ); ?>"></textarea>
				</div>
				<button type="submit" class="btn primary"><?php esc_html_e( 'Add Note', 'gm-product-core' ); ?></button>
			</form>
			<ul class="gm-inq-notes">
				<?php foreach ( $notes as $note ) : ?>
					<li class="gm-inq-notes__item is-<?php echo esc_attr( (string) $note['type'] ); ?>">
						<div class="gm-inq-notes__meta">
							<strong><?php echo esc_html( (string) $note['author'] ); ?></strong>
							<span class="muted"><?php echo esc_html( (string) $note['created_at'] ); ?></span>
						</div>
						<div><?php echo nl2br( esc_html( (string) $note['note'] ) ); ?></div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="panel" id="emails">
			<h2><?php esc_html_e( 'Emails', 'gm-product-core' ); ?></h2>
			<table class="table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Type', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Recipient', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Subject', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Queued / Sent', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Retry', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Action', 'gm-product-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $emails ) : ?>
						<tr><td colspan="7" class="muted"><?php esc_html_e( 'No email tasks yet.', 'gm-product-core' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $emails as $email ) : ?>
						<tr>
							<td><?php echo esc_html( ucfirst( (string) $email['email_type'] ) ); ?></td>
							<td><?php echo esc_html( (string) $email['recipient'] ); ?></td>
							<td><?php echo esc_html( (string) $email['subject'] ); ?></td>
							<td><span class="tag<?php echo 'sent' === $email['status'] ? ' ok' : ''; ?>"><?php echo esc_html( ucfirst( (string) $email['status'] ) ); ?></span></td>
							<td><?php echo esc_html( mysql2date( 'H:i', (string) $email['queued_at'] ) . ' / ' . ( $email['sent_at'] ? mysql2date( 'H:i', (string) $email['sent_at'] ) : '—' ) ); ?></td>
							<td><?php echo esc_html( (string) (int) $email['retry_count'] ); ?></td>
							<td>
								<?php if ( 'failed' === $email['status'] && current_user_can( 'retry_gm_email' ) ) : ?>
									<form method="post" style="display:inline">
										<?php wp_nonce_field( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ); ?>
										<input type="hidden" name="gm_action" value="retry_email">
										<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) $email['id'] ); ?>">
										<button type="submit" class="btn"><?php esc_html_e( 'Retry', 'gm-product-core' ); ?></button>
									</form>
								<?php elseif ( 'sent' === $email['status'] ) : ?>
									<form method="post" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Resend this email?', 'gm-product-core' ) ); ?>');">
										<?php wp_nonce_field( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ); ?>
										<input type="hidden" name="gm_action" value="resend_email">
										<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) $email['id'] ); ?>">
										<button type="submit" class="btn"><?php esc_html_e( 'Resend', 'gm-product-core' ); ?></button>
									</form>
								<?php else : ?>
									<span class="muted">—</span>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( ! empty( $email['last_error'] ) ) : ?>
							<tr><td colspan="7" class="muted"><?php echo esc_html( (string) $email['last_error'] ); ?></td></tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="foot"><?php esc_html_e( 'Inquiry is saved independently of email delivery. Retry failed jobs only; successful messages require explicit resend and audit.', 'gm-product-core' ); ?></div>
		</div>

		<?php if ( current_user_can( 'manage_gm_inquiries' ) || current_user_can( 'manage_options' ) ) : ?>
			<div class="panel">
				<h2><?php esc_html_e( 'Danger Zone', 'gm-product-core' ); ?></h2>
				<p class="muted"><?php esc_html_e( 'Deleting an inquiry permanently removes the submission, its product snapshots, internal notes, and email history. This cannot be undone.', 'gm-product-core' ); ?></p>
				<form method="post" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this inquiry permanently? This cannot be undone.', 'gm-product-core' ) ); ?>');">
					<?php wp_nonce_field( 'gm_inquiry_detail_' . $id, 'gm_inquiry_detail_nonce' ); ?>
					<input type="hidden" name="gm_action" value="delete">
					<button type="submit" class="btn danger"><?php esc_html_e( 'Delete Inquiry', 'gm-product-core' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
		<?php
		$this->close();
	}
}
