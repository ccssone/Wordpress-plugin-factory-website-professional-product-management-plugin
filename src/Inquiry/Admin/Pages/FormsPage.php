<?php
/**
 * Forms 列表。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Repositories\FormRepository;
use GMProductCore\Inquiry\Services\FormService;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 表单管理。
 */
final class FormsPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-forms';

	/**
	 * Nonce action。
	 */
	private const NONCE = 'gm_inquiry_forms';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Forms', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'manage_gm_forms';
	}

	/**
	 * 处理动作。
	 */
	protected function handle(): void {
		if ( ! isset( $_POST['gm_inquiry_forms_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_forms_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		$action = sanitize_key( (string) $this->post( 'gm_action' ) );
		$repo   = new FormRepository();
		$id     = absint( (string) $this->post( 'form_id' ) );

		if ( 'create' === $action ) {
			$new_id = $repo->insert(
				array(
					'name'         => __( 'Untitled Form', 'gm-product-core' ),
					'status'       => 'draft',
					'display_mode' => 'inline',
					'after_submit' => 'success_message',
					'fields'       => array(),
					'settings'     => array(
						'submit_text'  => __( 'Submit Inquiry', 'gm-product-core' ),
						'consent_text' => '',
					),
				)
			);

			if ( $new_id > 0 ) {
				wp_safe_redirect( \GMProductCore\Inquiry\Admin\InquiryMenu::url( BuilderPage::SLUG, array( 'id' => $new_id ) ) );
				exit;
			}

			$this->flash( 'error', __( 'The form could not be created.', 'gm-product-core' ) );
		} elseif ( 'duplicate' === $action ) {
			$new_id = ( new FormService() )->duplicate( $id );
			$this->flash( $new_id > 0 ? 'success' : 'error', $new_id > 0 ? __( 'Form duplicated as an independent draft.', 'gm-product-core' ) : __( 'The form could not be duplicated.', 'gm-product-core' ) );
		} elseif ( 'toggle' === $action ) {
			$form = $repo->find( $id );

			if ( is_array( $form ) ) {
				if ( 'published' === $form['status'] ) {
					$repo->update( $id, array( 'status' => 'disabled' ) );
					$this->flash( 'success', __( 'Form disabled. Existing inquiries are not affected.', 'gm-product-core' ) );
				} else {
					if ( ! $form['fields'] ) {
						$this->flash( 'error', __( 'Add at least one field before publishing this form.', 'gm-product-core' ) );
					} else {
						$repo->update( $id, array( 'status' => 'published' ) );
						$this->flash( 'success', __( 'Form published.', 'gm-product-core' ) );
					}
				}
			}
		} elseif ( 'delete' === $action ) {
			if ( ( new FormService() )->can_delete( $id ) ) {
				$repo->delete( $id );
				$this->flash( 'success', __( 'Form deleted.', 'gm-product-core' ) );
			} else {
				$this->flash( 'error', __( 'This form has submissions and cannot be deleted. Disable it instead.', 'gm-product-core' ) );
			}
		} elseif ( 'set_default' === $action ) {
			Settings::set_default_form_id( $id );
			$this->flash( 'success', __( 'Default inquiry form updated.', 'gm-product-core' ) );
		}

		$this->redirect();
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();
		$this->open();
		$this->notices();

		$this->head(
			__( 'Forms', 'gm-product-core' ),
			__( 'Reusable published forms and shortcodes.', 'gm-product-core' ),
			'<form method="post" style="margin:0">' . wp_nonce_field( self::NONCE, 'gm_inquiry_forms_nonce', true, false )
				. '<input type="hidden" name="gm_action" value="create">'
				. '<button type="submit" class="btn primary">' . esc_html__( 'Create Form', 'gm-product-core' ) . '</button></form>'
		);

		$forms          = ( new FormRepository() )->all( array( 'include_disabled' => true ) );
		$default_id     = Settings::default_form_id();
		$display_labels = array(
			'inline' => __( 'Inline', 'gm-product-core' ),
			'popup'  => __( 'Popup', 'gm-product-core' ),
			'both'   => __( 'Inline + Popup', 'gm-product-core' ),
		);
		$status_labels  = array(
			'published' => __( 'Published', 'gm-product-core' ),
			'draft'     => __( 'Draft', 'gm-product-core' ),
			'disabled'  => __( 'Disabled', 'gm-product-core' ),
		);
		?>
		<div class="panel">
			<table class="table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'ID', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Display', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'gm-product-core' ); ?></th>
						<th><?php esc_html_e( 'Shortcode', 'gm-product-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $forms ) : ?>
						<tr><td colspan="5" class="muted"><?php esc_html_e( 'No forms yet.', 'gm-product-core' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $forms as $form ) : ?>
						<?php
						$form_id    = (int) $form['id'];
						$edit_url   = \GMProductCore\Inquiry\Admin\InquiryMenu::url( BuilderPage::SLUG, array( 'id' => $form_id ) );
						$shortcode  = '[gm_inquiry_form id="' . $form_id . '"]';
						$status_key = (string) $form['status'];
						?>
						<tr>
							<td>
								<strong><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( (string) $form['name'] ); ?></a></strong>
								<?php if ( $form_id === $default_id ) : ?>
									<span class="tag ok"><?php esc_html_e( 'Default', 'gm-product-core' ); ?></span>
								<?php endif; ?>
								<div class="gm-inq-row-actions">
									<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'gm-product-core' ); ?></a>
									<?php if ( $form_id !== $default_id ) : ?>
										<?php $this->action_button( $form_id, 'set_default', __( 'Set as default', 'gm-product-core' ) ); ?>
									<?php endif; ?>
									<?php $this->action_button( $form_id, 'duplicate', __( 'Duplicate', 'gm-product-core' ) ); ?>
									<?php $this->action_button( $form_id, 'toggle', 'published' === $status_key ? __( 'Disable', 'gm-product-core' ) : __( 'Publish', 'gm-product-core' ) ); ?>
									<?php $this->action_button( $form_id, 'delete', __( 'Delete', 'gm-product-core' ), __( 'Delete this form? This cannot be undone.', 'gm-product-core' ) ); ?>
								</div>
							</td>
							<td><?php echo esc_html( (string) $form_id ); ?></td>
							<td><?php echo esc_html( $display_labels[ (string) $form['display_mode'] ] ?? (string) $form['display_mode'] ); ?></td>
							<td><span class="tag<?php echo 'published' === $status_key ? ' ok' : ''; ?>"><?php echo esc_html( $status_labels[ $status_key ] ?? $status_key ); ?></span></td>
							<td>
								<code class="gm-inq-shortcode" data-gm-copy="<?php echo esc_attr( $shortcode ); ?>"><?php echo esc_html( $shortcode ); ?></code>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="foot">
			<?php esc_html_e( 'Shortcodes: [gm_inquiry_form id="123"] renders inline; [gm_inquiry_popup id="123" button="Request a Quote"] renders a trigger and popup. The standard form is used automatically on pages without an explicit association.', 'gm-product-core' ); ?>
		</div>
		<?php
		$this->close();
	}

	/**
	 * 行内动作按钮。
	 *
	 * @param int    $form_id 表单 ID。
	 * @param string $action  动作。
	 * @param string $label   文案。
	 * @param string $confirm 确认文案。
	 */
	private function action_button( int $form_id, string $action, string $label, string $confirm = '' ): void {
		$onsubmit = '' !== $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\');"' : '';

		echo '<form method="post" style="display:inline"' . $onsubmit . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_nonce_field( self::NONCE, 'gm_inquiry_forms_nonce' );
		echo '<input type="hidden" name="gm_action" value="' . esc_attr( $action ) . '">';
		echo '<input type="hidden" name="form_id" value="' . esc_attr( (string) $form_id ) . '">';
		echo '<button type="submit" class="gm-inq-linkbtn">' . esc_html( $label ) . '</button>';
		echo '</form>';
	}
}
