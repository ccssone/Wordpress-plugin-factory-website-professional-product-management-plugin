<?php
/**
 * Form Builder。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Admin\Pages;

use GMProductCore\Inquiry\Admin\BasePage;
use GMProductCore\Inquiry\Admin\InquiryMenu;
use GMProductCore\Inquiry\Repositories\FormRepository;
use GMProductCore\Inquiry\Services\FormService;

defined( 'ABSPATH' ) || exit;

/**
 * 字段与展示配置。
 */
final class BuilderPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-builder';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_builder';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Form Builder', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'manage_gm_forms';
	}

	/**
	 * 保存。
	 */
	protected function handle(): void {
		if ( ! isset( $_POST['gm_inquiry_builder_nonce'] ) ) {
			return;
		}

		$id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $this->verify_nonce( self::NONCE . '_' . $id, 'gm_inquiry_builder_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect( array( 'id' => $id ) );

			return;
		}

		$raw_fields = $this->post( 'gm_fields', array() );

		$data = array(
			'name'            => sanitize_text_field( (string) $this->post( 'name' ) ),
			'status'          => sanitize_key( (string) $this->post( 'status' ) ),
			'display_mode'    => sanitize_key( (string) $this->post( 'display_mode' ) ),
			'after_submit'    => sanitize_key( (string) $this->post( 'after_submit' ) ),
			'success_message' => sanitize_textarea_field( (string) $this->post( 'success_message' ) ),
			'redirect_url'    => esc_url_raw( (string) $this->post( 'redirect_url' ) ),
			'submit_text'     => sanitize_text_field( (string) $this->post( 'submit_text' ) ),
			'consent_text'    => sanitize_text_field( (string) $this->post( 'consent_text' ) ),
			'privacy_url'     => esc_url_raw( (string) $this->post( 'privacy_url' ) ),
			'fields'          => is_array( $raw_fields ) ? $raw_fields : array(),
		);

		$result = ( new FormService() )->save( $id, $data );

		if ( $result['errors'] ) {
			$this->flash( 'error', implode( ' ', $result['errors'] ) );
		} else {
			$this->flash( 'success', __( 'Form saved. Published pages use the latest version.', 'gm-product-core' ) );
		}

		$this->redirect( array( 'id' => $result['id'] ) );
	}

	/**
	 * 渲染。
	 */
	public function render(): void {
		$this->guard();

		$id   = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$repo = new FormRepository();
		$form = $id > 0 ? $repo->find( $id ) : null;

		$this->open();
		$this->notices();

		if ( ! is_array( $form ) ) {
			printf(
				'<div class="gm-inq-note is-error"><p>%s</p></div><p><a class="btn" href="%s">%s</a></p>',
				esc_html__( 'Form not found. Select a form from the Forms list.', 'gm-product-core' ),
				esc_url( InquiryMenu::url( FormsPage::SLUG ) ),
				esc_html__( 'Back to Forms', 'gm-product-core' )
			);
			$this->close();

			return;
		}

		$preview_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=gm_inquiry_preview&id=' . (int) $form['id'] ),
			'gm_inquiry_preview_' . (int) $form['id']
		);

		$actions = sprintf(
			'<a class="btn" href="%1$s" target="_blank" rel="noopener">%2$s</a><button type="submit" form="gm-inquiry-builder-form" class="btn primary">%3$s</button>',
			esc_url( $preview_url ),
			esc_html__( 'Preview', 'gm-product-core' ),
			esc_html__( 'Save Form', 'gm-product-core' )
		);

		$this->head(
			__( 'Form Builder', 'gm-product-core' ),
			__( 'Configure fields, validation and display behavior.', 'gm-product-core' ),
			$actions
		);

		$settings   = (array) $form['settings'];
		$submit     = (string) ( $settings['submit_text'] ?? __( 'Submit Inquiry', 'gm-product-core' ) );
		$consent    = (string) ( $settings['consent_text'] ?? '' );
		$privacy    = (string) ( $settings['privacy_url'] ?? '' );
		$types      = FormService::field_types();
		$width_lbl  = array(
			'full' => __( 'Full width', 'gm-product-core' ),
			'half' => __( 'Half width', 'gm-product-core' ),
		);
		$field_list = $form['fields'];

		if ( ! $field_list ) {
			$field_list = array();
		}
		?>
		<form id="gm-inquiry-builder-form" method="post">
			<?php wp_nonce_field( self::NONCE . '_' . (int) $form['id'], 'gm_inquiry_builder_nonce' ); ?>
			<input type="hidden" name="gm_action" value="save">

			<div class="panel">
				<div class="grid">
					<div class="field">
						<label for="gm-inq-form-name"><?php esc_html_e( 'Form Name', 'gm-product-core' ); ?></label>
						<input id="gm-inq-form-name" type="text" name="name" value="<?php echo esc_attr( (string) $form['name'] ); ?>" required>
					</div>
					<div class="field">
						<label for="gm-inq-form-status"><?php esc_html_e( 'Status', 'gm-product-core' ); ?></label>
						<select id="gm-inq-form-status" name="status">
							<option value="published" <?php selected( (string) $form['status'], 'published' ); ?>><?php esc_html_e( 'Published', 'gm-product-core' ); ?></option>
							<option value="draft" <?php selected( (string) $form['status'], 'draft' ); ?>><?php esc_html_e( 'Draft', 'gm-product-core' ); ?></option>
							<option value="disabled" <?php selected( (string) $form['status'], 'disabled' ); ?>><?php esc_html_e( 'Disabled', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field">
						<label for="gm-inq-form-display"><?php esc_html_e( 'Display Mode', 'gm-product-core' ); ?></label>
						<select id="gm-inq-form-display" name="display_mode" data-gm-inq-display>
							<option value="inline" <?php selected( (string) $form['display_mode'], 'inline' ); ?>><?php esc_html_e( 'Inline', 'gm-product-core' ); ?></option>
							<option value="popup" <?php selected( (string) $form['display_mode'], 'popup' ); ?>><?php esc_html_e( 'Popup', 'gm-product-core' ); ?></option>
							<option value="both" <?php selected( (string) $form['display_mode'], 'both' ); ?>><?php esc_html_e( 'Both', 'gm-product-core' ); ?></option>
						</select>
						<div class="help"><?php esc_html_e( 'Popup is triggered by the page CTA buttons. Both shows the inline form and keeps the popup trigger.', 'gm-product-core' ); ?></div>
					</div>
					<div class="field">
						<label for="gm-inq-form-after"><?php esc_html_e( 'After Submit', 'gm-product-core' ); ?></label>
						<select id="gm-inq-form-after" name="after_submit" data-gm-inq-after>
							<option value="success_message" <?php selected( (string) $form['after_submit'], 'success_message' ); ?>><?php esc_html_e( 'Success Message', 'gm-product-core' ); ?></option>
							<option value="redirect" <?php selected( (string) $form['after_submit'], 'redirect' ); ?>><?php esc_html_e( 'Redirect', 'gm-product-core' ); ?></option>
							<option value="thank_you" <?php selected( (string) $form['after_submit'], 'thank_you' ); ?>><?php esc_html_e( 'Thank You Page', 'gm-product-core' ); ?></option>
						</select>
					</div>
					<div class="field" style="grid-column:1/-1" data-gm-inq-success>
						<label for="gm-inq-form-success"><?php esc_html_e( 'Success Message', 'gm-product-core' ); ?></label>
						<textarea id="gm-inq-form-success" name="success_message" rows="2"><?php echo esc_textarea( (string) $form['success_message'] ); ?></textarea>
					</div>
					<div class="field" style="grid-column:1/-1" data-gm-inq-redirect>
						<label for="gm-inq-form-redirect"><?php esc_html_e( 'Redirect URL', 'gm-product-core' ); ?></label>
						<input id="gm-inq-form-redirect" type="url" name="redirect_url" value="<?php echo esc_attr( (string) $form['redirect_url'] ); ?>" placeholder="https://example.com/thank-you/">
					</div>
					<div class="field">
						<label for="gm-inq-form-submit"><?php esc_html_e( 'Submit Button Text', 'gm-product-core' ); ?></label>
						<input id="gm-inq-form-submit" type="text" name="submit_text" value="<?php echo esc_attr( $submit ); ?>">
					</div>
					<div class="field">
						<label for="gm-inq-form-consent"><?php esc_html_e( 'Consent Text', 'gm-product-core' ); ?></label>
						<input id="gm-inq-form-consent" type="text" name="consent_text" value="<?php echo esc_attr( $consent ); ?>">
						<div class="help"><?php esc_html_e( 'Leave empty to hide the consent checkbox (not recommended).', 'gm-product-core' ); ?></div>
					</div>
				</div>
			</div>

			<div class="panel">
				<h2><?php esc_html_e( 'Fields', 'gm-product-core' ); ?></h2>
				<table class="table gm-inq-builder-table">
					<thead>
						<tr>
							<th style="width:36px">#</th>
							<th><?php esc_html_e( 'Label', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Key', 'gm-product-core' ); ?></th>
							<th><?php esc_html_e( 'Type', 'gm-product-core' ); ?></th>
							<th style="width:220px"><?php esc_html_e( 'Required', 'gm-product-core' ); ?></th>
						</tr>
					</thead>
					<tbody data-gm-inq-fields>
						<?php foreach ( $field_list as $index => $field ) : ?>
							<?php $this->field_row( (int) $index, (array) $field, $types, $width_lbl ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<div class="gm-inq-note"><?php esc_html_e( 'Quantity is free text. Product options are queried from Product Management only.', 'gm-product-core' ); ?></div>
				<button type="button" class="btn" data-gm-inq-add-field>＋ <?php esc_html_e( 'Add Field', 'gm-product-core' ); ?></button>
			</div>
		</form>

		<script type="text/html" id="gm-inq-field-row-template">
			<?php $this->field_row( '__i__', FormService::empty_field(), $types, $width_lbl, true ); ?>
		</script>
		<?php
		$this->close();
	}

	/**
	 * 字段编辑行。
	 *
	 * @param int|string           $index    行号。
	 * @param array<string,mixed>  $field    字段。
	 * @param array<string,string> $types    类型。
	 * @param array<string,string> $width_lbl 宽度标签。
	 * @param bool                 $template 是否模板行。
	 */
	private function field_row( int|string $index, array $field, array $types, array $width_lbl, bool $template = false ): void {
		$name      = $template ? 'gm_fields[__i__]' : 'gm_fields[' . $index . ']';
		$field_key = (string) ( $field['key'] ?? '' );
		$type      = (string) ( $field['type'] ?? 'text' );
		$options   = implode( "\n", (array) ( $field['options'] ?? array() ) );
		$max       = (int) ( $field['validation']['max'] ?? 0 );
		?>
		<tr class="gm-inq-field-row" data-gm-inq-field-row>
			<td class="gm-inq-order"><?php echo $template ? '#' : esc_html( (string) ( (int) $index + 1 ) ); ?></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( (string) ( $field['label'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Field label', 'gm-product-core' ); ?>" required></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[key]" value="<?php echo esc_attr( $field_key ); ?>" placeholder="customer_name" pattern="[a-z0-9_]+"></td>
			<td>
				<select name="<?php echo esc_attr( $name ); ?>[type]" data-gm-inq-field-type>
					<?php foreach ( $types as $type_key => $type_label ) : ?>
						<option value="<?php echo esc_attr( (string) $type_key ); ?>" <?php selected( $type, (string) $type_key ); ?>><?php echo esc_html( (string) $type_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td>
				<label class="check" style="margin:0">
					<input type="hidden" name="<?php echo esc_attr( $name ); ?>[required]" value="0">
					<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[required]" value="1" <?php checked( ! empty( $field['required'] ) ); ?>>
					<?php esc_html_e( 'Required', 'gm-product-core' ); ?>
				</label>
				<button type="button" class="gm-inq-linkbtn" data-gm-inq-toggle-details><?php esc_html_e( 'Details', 'gm-product-core' ); ?></button>
				<button type="button" class="gm-inq-linkbtn is-danger" data-gm-inq-remove-field>×</button>
			</td>
		</tr>
		<tr class="gm-inq-field-details" data-gm-inq-field-details hidden>
			<td></td>
			<td colspan="4">
				<div class="grid">
					<div class="field">
						<label><?php esc_html_e( 'Placeholder', 'gm-product-core' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[placeholder]" value="<?php echo esc_attr( (string) ( $field['placeholder'] ?? '' ) ); ?>">
					</div>
					<div class="field">
						<label><?php esc_html_e( 'Help Text', 'gm-product-core' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[help]" value="<?php echo esc_attr( (string) ( $field['help'] ?? '' ) ); ?>">
					</div>
					<div class="field">
						<label><?php esc_html_e( 'Default', 'gm-product-core' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[default]" value="<?php echo esc_attr( (string) ( $field['default'] ?? '' ) ); ?>">
					</div>
					<div class="field">
						<label><?php esc_html_e( 'Width', 'gm-product-core' ); ?></label>
						<select name="<?php echo esc_attr( $name ); ?>[width]">
							<?php foreach ( $width_lbl as $width_key => $width_label ) : ?>
								<option value="<?php echo esc_attr( $width_key ); ?>" <?php selected( (string) ( $field['width'] ?? 'full' ), $width_key ); ?>><?php echo esc_html( $width_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="field">
						<label><?php esc_html_e( 'Options (one per line)', 'gm-product-core' ); ?></label>
						<textarea name="<?php echo esc_attr( $name ); ?>[options]" rows="3"><?php echo esc_textarea( $options ); ?></textarea>
					</div>
					<div class="field">
						<label><?php esc_html_e( 'Max length', 'gm-product-core' ); ?></label>
						<input type="number" min="0" name="<?php echo esc_attr( $name ); ?>[validation][max]" value="<?php echo esc_attr( (string) $max ); ?>">
					</div>
				</div>
			</td>
		</tr>
		<?php
	}
}
