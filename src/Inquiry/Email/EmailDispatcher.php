<?php
/**
 * 邮件任务生成。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

use GMProductCore\Inquiry\Repositories\EmailLogRepository;
use GMProductCore\Inquiry\Repositories\EmailQueueRepository;
use GMProductCore\Inquiry\Repositories\FormRepository;
use GMProductCore\Inquiry\Repositories\NoteRepository;
use GMProductCore\Inquiry\Repositories\SubmissionRepository;
use GMProductCore\Inquiry\Repositories\VisitorRepository;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 把一次询盘拆成 Admin / Customer 两封独立邮件任务。
 */
final class EmailDispatcher {

	/**
	 * 监听器中调用：幂等。
	 *
	 * @param int                 $submission_id 提交 ID。
	 * @param array<string,mixed> $form          表单。
	 */
	public function dispatch( int $submission_id, array $form = array() ): void {
		$submission = ( new SubmissionRepository() )->find( $submission_id );

		if ( ! is_array( $submission ) ) {
			return;
		}

		$existing = ( new EmailLogRepository() )->by_submission( $submission_id );

		if ( $existing ) {
			return;
		}

		foreach ( array( 'admin', 'customer' ) as $type ) {
			$payload = $this->build_payload( $submission_id, $type, $form );

			if ( ! is_array( $payload ) ) {
				continue;
			}

			$log_id = $this->create_log( $submission_id, $type, $payload, 0 );

			if ( $log_id > 0 ) {
				( new EmailQueueRepository() )->enqueue(
					array(
						'log_id'        => $log_id,
						'submission_id' => $submission_id,
						'email_type'    => $type,
						'payload'       => $payload,
					)
				);

				( new NoteRepository() )->add(
					$submission_id,
					0,
					'email',
					sprintf(
						/* translators: 1: 邮件类型 2: 收件人 */
						__( '%1$s email queued for %2$s', 'gm-product-core' ),
						'admin' === $type ? __( 'Admin', 'gm-product-core' ) : __( 'Customer', 'gm-product-core' ),
						(string) $payload['to']
					)
				);
			}
		}

		EmailQueueWorker::schedule();
	}

	/**
	 * 重试失败邮件。
	 *
	 * @param int $log_id 日志 ID。
	 * @return bool
	 */
	public function retry( int $log_id ): bool {
		$logs = new EmailLogRepository();
		$log  = $logs->find( $log_id );

		if ( ! is_array( $log ) || 'failed' !== (string) $log['status'] ) {
			return false;
		}

		$payload = $this->build_payload( (int) $log['submission_id'], (string) $log['email_type'] );

		if ( ! is_array( $payload ) ) {
			return false;
		}

		$logs->update(
			$log_id,
			array(
				'status'      => 'pending',
				'retry_count' => (int) $log['retry_count'] + 1,
				'last_error'  => '',
			)
		);

		( new EmailQueueRepository() )->enqueue(
			array(
				'log_id'        => $log_id,
				'submission_id' => (int) $log['submission_id'],
				'email_type'    => (string) $log['email_type'],
				'payload'       => $payload,
			)
		);

		( new NoteRepository() )->add(
			(int) $log['submission_id'],
			get_current_user_id(),
			'email',
			sprintf(
				/* translators: %s: 邮件日志 ID */
				__( 'Email log #%s retried by an administrator.', 'gm-product-core' ),
				(string) $log_id
			)
		);

		EmailQueueWorker::schedule( 5 );

		return true;
	}

	/**
	 * 成功邮件重发（先建新日志，保留审计）。
	 *
	 * @param int $log_id 原日志 ID。
	 * @return int 新日志 ID。
	 */
	public function resend( int $log_id ): int {
		$logs = new EmailLogRepository();
		$log  = $logs->find( $log_id );

		if ( ! is_array( $log ) || 'sent' !== (string) $log['status'] ) {
			return 0;
		}

		$payload = $this->build_payload( (int) $log['submission_id'], (string) $log['email_type'] );

		if ( ! is_array( $payload ) ) {
			return 0;
		}

		$new_id = $this->create_log( (int) $log['submission_id'], (string) $log['email_type'], $payload, $log_id );

		if ( $new_id <= 0 ) {
			return 0;
		}

		( new EmailQueueRepository() )->enqueue(
			array(
				'log_id'        => $new_id,
				'submission_id' => (int) $log['submission_id'],
				'email_type'    => (string) $log['email_type'],
				'payload'       => $payload,
			)
		);

		( new NoteRepository() )->add(
			(int) $log['submission_id'],
			get_current_user_id(),
			'email',
			sprintf(
				/* translators: 1: 原日志 2: 新日志 */
				__( 'Email log #%1$s resent by an administrator as log #%2$s.', 'gm-product-core' ),
				(string) $log_id,
				(string) $new_id
			)
		);

		EmailQueueWorker::schedule( 5 );

		return $new_id;
	}

	/**
	 * 生成某一类邮件的 payload。
	 *
	 * @param int                 $submission_id 提交 ID。
	 * @param string              $type          admin|customer。
	 * @param array<string,mixed> $form          表单（可空，自动读取）。
	 * @return array<string,mixed>|null
	 */
	public function build_payload( int $submission_id, string $type, array $form = array() ): ?array {
		$submission = ( new SubmissionRepository() )->find( $submission_id );

		if ( ! is_array( $submission ) ) {
			return null;
		}

		$rules   = $this->rules_for_submission( $submission );
		$render  = new EmailTemplateRenderer();
		$vars    = $render->variables_map( $submission );
		$config  = MailSettings::config();

		if ( ! MailSettings::is_configured() ) {
			// 未配置时仍然允许把管理员邮件保存/重试，但发送会失败并在日志中体现；客户邮件同理。
			$config = array(
				'mail_method' => (string) ( $config['mail_method'] ?? 'wp_mail' ),
				'from_name'   => (string) ( $config['from_name'] ?? '' ),
				'from_email'  => (string) ( $config['from_email'] ?? '' ),
				'reply_to'    => (string) ( $config['reply_to'] ?? '' ),
			);
		}

		if ( 'admin' === $type ) {
			if ( empty( $rules['admin']['enabled'] ) ) {
				return null;
			}

			$recipients = $this->parse_emails( (string) $rules['admin']['recipients'] );

			if ( ! $recipients ) {
				$recipients = array( (string) get_option( 'admin_email' ) );
			}

			$recipients = array_values( array_filter( $recipients, 'is_email' ) );

			if ( ! $recipients ) {
				return null;
			}

			$subject = $this->sanitize_subject( $render->render( (string) $rules['admin']['subject'], $vars ) );
			$inner   = $render->to_html( (string) $rules['admin']['body'], $vars );

			if ( ! empty( $rules['admin']['include_details'] ) ) {
				$inner .= $this->details_table( $submission );
			}

			if ( ! empty( $rules['admin']['include_source'] ) ) {
				$inner .= '<p style="margin:14px 0 0;"><strong>' . esc_html__( 'Source page', 'gm-product-core' ) . ':</strong> '
					. '<a href="' . esc_url( (string) $submission['source_page_url'] ) . '">' . esc_html( (string) $submission['source_page_url'] ) . '</a></p>';
			}

			if ( ! empty( $rules['admin']['include_visitor'] ) ) {
				$inner .= $this->visitor_summary( $submission );
			}

			return array(
				'to'         => implode( ',', $recipients ),
				'cc'         => $this->parse_emails( (string) $rules['admin']['cc'] ),
				'bcc'        => $this->parse_emails( (string) $rules['admin']['bcc'] ),
				'subject'    => $subject,
				'html'       => $render->wrap( $inner, $subject ),
				'from_name'  => (string) $config['from_name'],
				'from_email' => (string) $config['from_email'],
				'reply_to'   => is_email( (string) $submission['customer_email'] ) ? (string) $submission['customer_email'] : (string) $config['reply_to'],
			);
		}

		if ( empty( $rules['customer']['enabled'] ) || ! is_email( (string) $submission['customer_email'] ) ) {
			return null;
		}

		$subject = $this->sanitize_subject( $render->render( (string) $rules['customer']['subject'], $vars ) );
		$html    = $render->customer_email_html( $submission, $vars, $config, (string) $rules['customer']['body'] );

		return array(
			'to'         => (string) $submission['customer_email'],
			'cc'         => array(),
			'bcc'        => array(),
			'subject'    => $subject,
			'html'       => $html,
			'from_name'  => (string) $config['from_name'],
			'from_email' => (string) $config['from_email'],
			'reply_to'   => (string) $config['reply_to'],
		);
	}

	/**
	 * 清理邮件主题：去掉换行，避免邮件头注入。
	 *
	 * @param string $subject 主题。
	 */
	private function sanitize_subject( string $subject ): string {
		return trim( (string) preg_replace( '/[\r\n]+/', ' ', $subject ) );
	}

	/**
	 * 建日志。
	 *
	 * @param int                 $submission_id 提交 ID。
	 * @param string              $type          类型。
	 * @param array<string,mixed> $payload       payload。
	 * @param int                 $resend_of     原日志 ID。
	 */
	private function create_log( int $submission_id, string $type, array $payload, int $resend_of ): int {
		return ( new EmailLogRepository() )->insert(
			array(
				'submission_id' => $submission_id,
				'email_type'    => $type,
				'recipient'     => (string) $payload['to'],
				'subject'       => (string) $payload['subject'],
				'body_hash'     => hash( 'sha256', (string) $payload['html'] ),
				'resend_of'     => $resend_of,
			)
		);
	}

	/**
	 * 取该询盘适用的通知规则（表单可覆盖）。
	 *
	 * @param array<string,mixed> $submission 提交。
	 * @return array<string,mixed>
	 */
	private function rules_for_submission( array $submission ): array {
		$global = Settings::notifications();
		$form   = ( new FormRepository() )->find( (int) $submission['form_id'] );
		$notify = (array) ( $form['settings']['notifications'] ?? array() );

		if ( 'override' !== (string) ( $notify['mode'] ?? 'inherit' ) ) {
			return $global;
		}

		foreach ( array( 'admin', 'customer' ) as $type ) {
			if ( isset( $notify[ $type ] ) && is_array( $notify[ $type ] ) ) {
				$global[ $type ] = array_merge( $global[ $type ], $notify[ $type ] );
			}
		}

		return $global;
	}

	/**
	 * 询盘详情表。
	 *
	 * @param array<string,mixed> $submission 提交。
	 */
	private function details_table( array $submission ): string {
		$products = ( new SubmissionRepository() )->products( (int) $submission['id'] );
		$names    = array_map(
			static function ( $product ) {
				return (string) $product['name'] . ( '' !== (string) $product['model'] ? ' (' . (string) $product['model'] . ')' : '' );
			},
			$products
		);

		$rows = array(
			__( 'Inquiry ID', 'gm-product-core' )          => (string) $submission['reference'],
			__( 'Customer', 'gm-product-core' )            => (string) $submission['customer_name'],
			__( 'Email', 'gm-product-core' )               => (string) $submission['customer_email'],
			__( 'Company', 'gm-product-core' )             => (string) ( $submission['company_name'] ?? '' ),
			__( 'Phone / WhatsApp', 'gm-product-core' )    => (string) ( $submission['phone'] ?? '' ),
			__( 'Products', 'gm-product-core' )            => $names ? implode( ', ', $names ) : '—',
			__( 'Product Type', 'gm-product-core' )        => (string) $submission['product_type'],
			__( 'Quantity', 'gm-product-core' )            => (string) $submission['purchase_quantity'],
			__( 'Destination', 'gm-product-core' )         => (string) $submission['destination_country'],
			__( 'Postal Code', 'gm-product-core' )         => (string) $submission['postal_code'],
			__( 'Requirements', 'gm-product-core' )        => (string) $submission['requirements'],
		);

		$attribution = (array) ( $submission['attribution'] ?? array() );
		$campaign    = trim(
			implode(
				' / ',
				array_filter(
					array(
						(string) ( $attribution['utm_source'] ?? '' ),
						(string) ( $attribution['utm_medium'] ?? '' ),
						(string) ( $attribution['utm_campaign'] ?? '' ),
					)
				)
			)
		);

		if ( '' !== $campaign ) {
			$rows[ __( 'Campaign', 'gm-product-core' ) ] = $campaign;
		}

		$html = '<table style="width:100%;border-collapse:collapse;margin-top:16px;font-size:13px;">';

		foreach ( $rows as $label => $value ) {
			if ( '' === trim( (string) $value ) ) {
				continue;
			}

			$html .= '<tr><th style="text-align:left;padding:6px 10px;border-bottom:1px solid #e8edf1;width:140px;color:#566a7a;">' . esc_html( (string) $label ) . '</th>'
				. '<td style="padding:6px 10px;border-bottom:1px solid #e8edf1;">' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
		}

		$html .= '</table>';

		return $html;
	}

	/**
	 * 合规访客摘要（只有已同意追踪的事件才会存在）。
	 *
	 * @param array<string,mixed> $submission 提交。
	 */
	private function visitor_summary( array $submission ): string {
		$visitor_id = (string) $submission['visitor_id'];

		if ( '' === $visitor_id ) {
			return '';
		}

		$events = ( new VisitorRepository() )->events( $visitor_id, 20 );

		if ( ! $events ) {
			return '';
		}

		$html = '<div style="margin-top:16px;"><strong>' . esc_html__( 'Consent-permitted visitor journey', 'gm-product-core' ) . '</strong><ul style="margin:8px 0 0;padding-left:18px;font-size:12px;color:#566a7a;">';

		foreach ( $events as $event ) {
			$html .= '<li>' . esc_html( (string) $event['created_at'] ) . ' · ' . esc_html( (string) $event['event_type'] ) . ' · ' . esc_html( (string) $event['url'] ) . '</li>';
		}

		$html .= '</ul></div>';

		return $html;
	}

	/**
	 * 拆分并清洗邮箱列表。
	 *
	 * @param string $raw 原始。
	 * @return string[]
	 */
	private function parse_emails( string $raw ): array {
		$parts = preg_split( '/[,;\s]+/', $raw ) ?: array();
		$out   = array();

		foreach ( $parts as $part ) {
			$email = sanitize_email( trim( $part ) );

			if ( '' !== $email && is_email( $email ) ) {
				$out[] = $email;
			}
		}

		return array_values( array_unique( $out ) );
	}
}
