<?php
/**
 * Form Templates。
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
 * 三种起点：标准模板、复制现有、完全自定义。
 */
final class TemplatesPage extends BasePage {

	/**
	 * slug。
	 */
	public const SLUG = 'gm-inquiry-templates';

	/**
	 * Nonce。
	 */
	private const NONCE = 'gm_inquiry_templates';

	/**
	 * 标题。
	 */
	public function title(): string {
		return __( 'Form Templates', 'gm-product-core' );
	}

	/**
	 * 权限。
	 */
	public function capability(): string {
		return 'manage_gm_forms';
	}

	/**
	 * 处理。
	 */
	protected function handle(): void {
		if ( ! isset( $_POST['gm_inquiry_templates_nonce'] ) ) {
			return;
		}

		if ( ! $this->verify_nonce( self::NONCE, 'gm_inquiry_templates_nonce' ) ) {
			$this->flash( 'error', __( 'Security check failed.', 'gm-product-core' ) );
			$this->redirect();

			return;
		}

		$action = sanitize_key( (string) $this->post( 'gm_action' ) );
		$repo   = new FormRepository();
		$new_id = 0;

		if ( 'standard' === $action ) {
			$definition         = FormService::standard_definition();
			$definition['name'] = __( 'Standard Inquiry Form', 'gm-product-core' ) . ' (Copy)';
			$definition['status'] = 'draft';
			$new_id             = $repo->insert( $definition );
		} elseif ( 'duplicate' === $action ) {
			$new_id = ( new FormService() )->duplicate( absint( (string) $this->post( 'form_id' ) ) );
		} elseif ( 'custom' === $action ) {
			$new_id = $repo->insert(
				array(
					'name'         => __( 'Custom Inquiry Form', 'gm-product-core' ),
					'status'       => 'draft',
					'display_mode' => 'inline',
					'after_submit' => 'success_message',
					'fields'       => array(
						array(
							'key'         => 'customer_name',
							'label'       => __( 'Customer Name', 'gm-product-core' ),
							'type'        => 'text',
							'placeholder' => '',
							'help'        => '',
							'required'    => true,
							'default'     => '',
							'options'     => array(),
							'width'       => 'half',
							'validation'  => array( 'max' => 190 ),
						),
						array(
							'key'         => 'customer_email',
							'label'       => __( 'Customer Email', 'gm-product-core' ),
							'type'        => 'email',
							'placeholder' => '',
							'help'        => '',
							'required'    => true,
							'default'     => '',
							'options'     => array(),
							'width'       => 'half',
							'validation'  => array( 'max' => 190 ),
						),
					),
					'settings'     => array(
						'submit_text'  => __( 'Submit Inquiry', 'gm-product-core' ),
						'consent_text' => __( 'I agree to be contacted about this inquiry.', 'gm-product-core' ),
					),
				)
			);
		}

		if ( $new_id > 0 ) {
			wp_safe_redirect( InquiryMenu::url( BuilderPage::SLUG, array( 'id' => $new_id ) ) );
			exit;
		}

		$this->flash( 'error', __( 'The form could not be created.', 'gm-product-core' ) );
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
			__( 'Form Templates', 'gm-product-core' ),
			__( 'Choose a starting point.', 'gm-product-core' )
		);

		$forms = ( new FormRepository() )->all( array( 'include_disabled' => true ) );
		?>
		<div class="grid">
			<div class="panel">
				<h2><?php esc_html_e( 'Standard Inquiry Form', 'gm-product-core' ); ?></h2>
				<p><?php esc_html_e( 'Prebuilt lead form with standard fields.', 'gm-product-core' ); ?></p>
				<form method="post">
					<?php wp_nonce_field( self::NONCE, 'gm_inquiry_templates_nonce' ); ?>
					<input type="hidden" name="gm_action" value="standard">
					<button type="submit" class="btn primary"><?php esc_html_e( 'Use Template', 'gm-product-core' ); ?></button>
				</form>
			</div>
			<div class="panel">
				<h2><?php esc_html_e( 'Duplicate Existing Form', 'gm-product-core' ); ?></h2>
				<p><?php esc_html_e( 'Creates a new Form ID and independent settings.', 'gm-product-core' ); ?></p>
				<form method="post">
					<?php wp_nonce_field( self::NONCE, 'gm_inquiry_templates_nonce' ); ?>
					<input type="hidden" name="gm_action" value="duplicate">
					<div class="field">
						<label for="gm-inq-template-source"><?php esc_html_e( 'Select Form', 'gm-product-core' ); ?></label>
						<select id="gm-inq-template-source" name="form_id">
							<?php foreach ( $forms as $form ) : ?>
								<option value="<?php echo esc_attr( (string) $form['id'] ); ?>"><?php echo esc_html( (string) $form['name'] . ' (#' . (int) $form['id'] . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="btn"><?php esc_html_e( 'Select Form', 'gm-product-core' ); ?></button>
				</form>
			</div>
			<div class="panel">
				<h2><?php esc_html_e( 'Create Custom Form', 'gm-product-core' ); ?></h2>
				<p><?php esc_html_e( 'Build from supported field types.', 'gm-product-core' ); ?></p>
				<form method="post">
					<?php wp_nonce_field( self::NONCE, 'gm_inquiry_templates_nonce' ); ?>
					<input type="hidden" name="gm_action" value="custom">
					<button type="submit" class="btn"><?php esc_html_e( 'Create', 'gm-product-core' ); ?></button>
				</form>
			</div>
		</div>
		<?php
		$this->close();
	}
}
