<?php
/**
 * Homepage 后台字段渲染器。
 *
 * 把重复的 label / input / media / status 结构收在这里，Tab 模板只组合字段。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 后台字段 HTML。
 */
final class HomepageAdminFields {

	/**
	 * 字段标签。
	 *
	 * @param string $label    标签。
	 * @param string $key      配置键。
	 * @param bool   $required 是否必填。
	 * @param string $for      关联的输入 ID。
	 */
	public static function label( string $label, string $key = '', bool $required = false, string $for = '' ): string {
		$html = $for ? '<label for="' . esc_attr( $for ) . '">' : '<label>';

		$html .= esc_html( $label );

		if ( $required ) {
			$html .= ' <span class="req">*</span>';
		}

		if ( '' !== $key ) {
			$html .= '<span class="key">' . esc_html( $key ) . '</span>';
		}

		return $html . '</label>';
	}

	/**
	 * 单行文本。
	 *
	 * @param string              $name  字段名。
	 * @param string              $value 值。
	 * @param array<string,mixed> $args  id / placeholder / required / readonly。
	 */
	public static function text( string $name, string $value, array $args = array() ): string {
		$id = (string) ( $args['id'] ?? self::field_id( $name ) );

		$html = '<input class="input" type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"';

		if ( isset( $args['placeholder'] ) ) {
			$html .= ' placeholder="' . esc_attr( (string) $args['placeholder'] ) . '"';
		}

		if ( ! empty( $args['readonly'] ) ) {
			$html .= ' readonly="readonly"';
		}

		$html .= ' />';

		if ( ! empty( $args['hint'] ) ) {
			$html .= '<div class="hint">' . wp_kses_post( (string) $args['hint'] ) . '</div>';
		}

		return $html;
	}

	/**
	 * 多行文本。
	 *
	 * @param string              $name  字段名。
	 * @param string              $value 值。
	 * @param array<string,mixed> $args  id / rows / placeholder。
	 */
	public static function textarea( string $name, string $value, array $args = array() ): string {
		$id   = (string) ( $args['id'] ?? self::field_id( $name ) );
		$rows = (int) ( $args['rows'] ?? 3 );

		$html = '<textarea class="input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( (string) $rows ) . '"';

		if ( isset( $args['placeholder'] ) ) {
			$html .= ' placeholder="' . esc_attr( (string) $args['placeholder'] ) . '"';
		}

		$html .= '>' . esc_textarea( $value ) . '</textarea>';

		if ( ! empty( $args['hint'] ) ) {
			$html .= '<div class="hint">' . wp_kses_post( (string) $args['hint'] ) . '</div>';
		}

		return $html;
	}

	/**
	 * 下拉。
	 *
	 * @param string               $name    字段名。
	 * @param string|int           $value   当前值。
	 * @param array<string,string> $options 选项 value => label。
	 * @param array<string,mixed>  $args    id / hint。
	 */
	public static function select( string $name, $value, array $options, array $args = array() ): string {
		$id   = (string) ( $args['id'] ?? self::field_id( $name ) );
		$html = '<select class="input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"';

		foreach ( (array) ( $args['attrs'] ?? array() ) as $attr => $attr_value ) {
			$html .= ' ' . sanitize_key( (string) $attr ) . '="' . esc_attr( (string) $attr_value ) . '"';
		}

		$html .= '>';

		foreach ( $options as $option_value => $label ) {
			$html .= '<option value="' . esc_attr( (string) $option_value ) . '"' . selected( (string) $value, (string) $option_value, false ) . '>' . esc_html( (string) $label ) . '</option>';
		}

		$html .= '</select>';

		if ( ! empty( $args['hint'] ) ) {
			$html .= '<div class="hint">' . wp_kses_post( (string) $args['hint'] ) . '</div>';
		}

		return $html;
	}

	/**
	 * 状态下拉（Enabled / Disabled）。
	 *
	 * @param string $name  字段名。
	 * @param bool   $value 当前状态。
	 */
	public static function status_select( string $name, bool $value ): string {
		return self::select(
			$name,
			$value ? '1' : '0',
			array(
				'1' => __( 'Enabled', 'gm-product-core' ),
				'0' => __( 'Disabled', 'gm-product-core' ),
			),
			array( 'attrs' => array( 'data-gm-home-status-select' => '1' ) )
		);
	}

	/**
	 * 复选行（不提交，仅用于和 Status 下拉同步）。
	 *
	 * @param bool   $checked 是否勾选。
	 * @param string $label   文案。
	 */
	public static function sync_checkbox( bool $checked, string $label ): string {
		return '<div class="checkrow"><input type="checkbox" data-gm-home-status-checkbox="1"' . checked( $checked, true, false ) . ' /><label>' . esc_html( $label ) . '</label></div>';
	}

	/**
	 * 媒体上传框。
	 *
	 * @param string $name          隐藏字段名。
	 * @param int    $attachment_id 附件 ID。
	 * @param string $placeholder   占位文案（可含 <br>）。
	 * @param string $hint          提示（可含 HTML）。
	 * @param array<string,mixed> $args title / button。
	 */
	public static function media( string $name, int $attachment_id, string $placeholder, string $hint = '', array $args = array() ): string {
		$id      = (string) ( $args['id'] ?? self::field_id( $name ) );
		$title   = (string) ( $args['title'] ?? __( 'Select image', 'gm-product-core' ) );
		$button  = (string) ( $args['button'] ?? __( 'Select / Replace Image', 'gm-product-core' ) );
		$preview = '';

		if ( $attachment_id > 0 ) {
			$preview = HomepageMedia::img(
				$attachment_id,
				'medium',
				array(
					'alt'     => HomepageMedia::alt( $attachment_id, '' ),
					'loading' => 'lazy',
				)
			);
		}

		$html  = '<div class="upload" data-gm-home-media data-gm-media-title="' . esc_attr( $title ) . '">';
		$html .= '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $attachment_id ) . '" />';
		$html .= '<div class="placeholder" data-gm-home-media-preview data-gm-placeholder-html="' . esc_attr( $placeholder ) . '">';

		if ( '' !== $preview ) {
			$html .= $preview;
		} else {
			$html .= wp_kses_post( $placeholder );
		}

		$html .= '</div>';
		$html .= '<div class="upload-actions">';
		$html .= '<button type="button" class="btn small" data-gm-home-media-select>' . esc_html( $button ) . '</button>';
		$html .= '<button type="button" class="btn small" data-gm-home-media-clear>' . esc_html__( 'Remove', 'gm-product-core' ) . '</button>';

		if ( '' !== $hint ) {
			$html .= '<span class="hint">' . wp_kses_post( $hint ) . '</span>';
		}

		$html .= '</div></div>';

		return $html;
	}

	/**
	 * 图标选择字段：预览 + 网格选择 + 自定义字符。
	 *
	 * @param string              $name  字段名。
	 * @param string              $value 当前值（图标键，或 1–2 个字符）。
	 * @param array<string,mixed> $args  id / hint。
	 */
	public static function icon_picker( string $name, string $value, array $args = array() ): string {
		$id        = (string) ( $args['id'] ?? self::field_id( $name ) );
		$value     = (string) $value;
		$is_custom = HomepageIcons::is_text_icon( $value );
		$label     = '' !== $value ? $value : __( 'battery (default)', 'gm-product-core' );
		$hint      = (string) (
			$args['hint']
			?? __( 'Choose a built-in icon from the grid, or use a single character (e.g. ★ or ⚡) as a text icon. Unknown icon names fall back to the battery icon.', 'gm-product-core' )
		);

		$html  = '<div class="gm-icon-field" data-gm-icon-field>';
		$html .= '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-gm-icon-input />';
		$html .= '<div class="gm-icon-field__row">';
		$html .= '<span class="gm-icon-field__preview" data-gm-icon-preview>' . HomepageIcons::svg( $value ) . '</span>';
		$html .= '<span class="gm-icon-field__meta">';
		$html .= '<code class="gm-icon-field__key" data-gm-icon-key>' . esc_html( $label ) . '</code>';
		$html .= '<span class="gm-icon-field__actions">';
		$html .= '<button type="button" class="btn small" data-gm-icon-choose>' . esc_html__( 'Choose Icon', 'gm-product-core' ) . '</button>';
		$html .= '<button type="button" class="btn small" data-gm-icon-custom-toggle>' . esc_html__( 'Custom Character', 'gm-product-core' ) . '</button>';
		$html .= '</span>';
		$html .= '</span>';
		$html .= '</div>';
		$html .= '<input type="text" class="input gm-icon-field__custom" maxlength="2" value="' . esc_attr( $is_custom ? $value : '' ) . '" placeholder="' . esc_attr( '★' ) . '" data-gm-icon-custom-input' . ( $is_custom ? '' : ' hidden' ) . ' />';
		$html .= '<div class="hint">' . wp_kses_post( $hint ) . '</div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * 由字段名生成合法 id。
	 *
	 * @param string $name 字段名。
	 */
	public static function field_id( string $name ): string {
		return 'gm-home-' . sanitize_key( str_replace( array( '[', ']', '__INDEX__' ), array( '-', '', 'new' ), $name ) );
	}

	/**
	 * 提示框。
	 *
	 * @param string $html 允许的 HTML。
	 * @param string $type notice|warn。
	 */
	public static function helpbox( string $html, string $type = '' ): string {
		return '<div class="helpbox' . ( 'warn' === $type ? ' is-warn' : '' ) . '">' . wp_kses_post( $html ) . '</div>';
	}

	/**
	 * 小标签。
	 *
	 * @param string $text 文案。
	 * @param string $type good|warn|。
	 */
	public static function tag( string $text, string $type = '' ): string {
		return '<span class="tag' . ( '' !== $type ? ' ' . esc_attr( $type ) : '' ) . '">' . esc_html( $text ) . '</span>';
	}
}
