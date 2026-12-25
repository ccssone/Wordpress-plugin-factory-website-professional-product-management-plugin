<?php
/**
 * Elementor「Inquiry Form」组件。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Integrations\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use GMProductCore\Inquiry\Services\AssociationService;
use GMProductCore\Inquiry\Services\FormService;
use GMProductCore\Inquiry\Services\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * 在 Elementor 中插入询盘表单或弹窗触发器。
 */
final class InquiryFormWidget extends Widget_Base {

	/**
	 * 组件名。
	 */
	public function get_name(): string {
		return 'gm-inquiry-form';
	}

	/**
	 * 组件标题。
	 */
	public function get_title(): string {
		return __( 'Inquiry Form', 'gm-product-core' );
	}

	/**
	 * 图标。
	 */
	public function get_icon(): string {
		return 'eicon-form-horizontal';
	}

	/**
	 * 分类。
	 *
	 * @return string[]
	 */
	public function get_categories(): array {
		return array( 'gm-inquiry' );
	}

	/**
	 * 关键词。
	 *
	 * @return string[]
	 */
	public function get_keywords(): array {
		return array( 'gm', 'inquiry', 'form', 'quote', 'contact' );
	}

	/**
	 * 控件。
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'content',
			array( 'label' => __( 'Form', 'gm-product-core' ) )
		);

		$options = array( '0' => __( 'Current page association / standard form', 'gm-product-core' ) );

		foreach ( FormService::choices( true ) as $id => $label ) {
			$options[ (string) $id ] = $label;
		}

		$this->add_control(
			'form_id',
			array(
				'label'   => __( 'Form', 'gm-product-core' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $options,
				'default' => '0',
			)
		);

		$this->add_control(
			'display',
			array(
				'label'   => __( 'Display', 'gm-product-core' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'inline' => __( 'Inline', 'gm-product-core' ),
					'popup'  => __( 'Button + Popup', 'gm-product-core' ),
				),
				'default' => 'inline',
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'gm-product-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Request a Quote', 'gm-product-core' ),
				'condition' => array( 'display' => 'popup' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * 渲染。
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$form_id  = (int) ( $settings['form_id'] ?? 0 );

		if ( $form_id <= 0 ) {
			$form_id = AssociationService::resolve_current();
		}

		$form_id = AssociationService::effective( $form_id );
		$form    = ( new FormService() )->find_published( $form_id );

		if ( ! is_array( $form ) ) {
			return;
		}

		\GMProductCore\Inquiry\Frontend\InquiryFrontend::enqueue_assets();

		if ( 'popup' === (string) ( $settings['display'] ?? 'inline' ) ) {
			printf(
				'<button type="button" class="btn" data-gm-inquiry-open="%1$s">%2$s</button>%3$s',
				esc_attr( (string) $form_id ),
				esc_html( (string) ( $settings['button_text'] ?? __( 'Request a Quote', 'gm-product-core' ) ) ),
				Renderer::popup_html( $form, array( 'title' => (string) ( $settings['button_text'] ?? '' ) ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);

			return;
		}

		echo Renderer::form_html( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
