<?php
/**
 * 字段控件渲染。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * 根据字段定义输出后台输入控件。
 *
 * 只负责"画出控件"，不负责保存与校验。
 * 所有输出都经过转义；控件命名默认 `gm_field_values[<key>]`。
 */
final class FieldRenderer {

	/**
	 * 渲染一个控件。
	 *
	 * @param array<string,mixed> $definition 字段定义。
	 * @param mixed               $value      当前值。
	 * @param array<string,mixed> $args       name / id / disabled / placeholder。
	 */
	public static function control( array $definition, mixed $value = '', array $args = array() ): string {
		$key      = (string) ( $definition['key'] ?? '' );
		$type     = (string) ( $definition['type'] ?? 'text' );
		$name     = (string) ( $args['name'] ?? 'gm_field_values[' . $key . ']' );
		$id       = (string) ( $args['id'] ?? 'gm-field-' . $key );
		$disabled = ! empty( $args['disabled'] );
		$current  = FieldValidator::to_string( $value );
		$attrs    = '';

		if ( $disabled ) {
			$attrs .= ' disabled="disabled"';
		}

		if ( ! empty( $args['placeholder'] ) && is_scalar( $args['placeholder'] ) ) {
			$attrs .= ' placeholder="' . esc_attr( (string) $args['placeholder'] ) . '"';
		}

		switch ( $type ) {
			case 'textarea':
				return sprintf(
					'<textarea id="%1$s" name="%2$s" rows="3" class="gm-input gm-input--textarea"%3$s>%4$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					$attrs,
					esc_textarea( $current )
				);

			case 'select':
				$options = (array) ( $definition['options'] ?? array() );
				$out     = sprintf(
					'<select id="%1$s" name="%2$s" class="gm-input gm-input--select"%3$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					$attrs
				);
				$out    .= '<option value="">' . esc_html__( '— Select —', 'gm-product-core' ) . '</option>';

				foreach ( $options as $option ) {
					$out .= sprintf(
						'<option value="%1$s"%2$s>%3$s</option>',
						esc_attr( (string) $option ),
						selected( $current, (string) $option, false ),
						esc_html( (string) $option )
					);
				}

				return $out . '</select>';

			case 'boolean':
				$checked = self::is_truthy( $current ) || self::is_truthy( $value );
				$hidden  = $disabled ? '' : sprintf(
					'<input type="hidden" name="%1$s" value="0" />',
					esc_attr( $name )
				);

				return $hidden . sprintf(
					'<label class="gm-switch"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s /><span class="gm-switch__track"></span></label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( $checked, true, false ),
					$attrs
				);

			case 'number':
				return sprintf(
					'<input type="text" inputmode="decimal" id="%1$s" name="%2$s" value="%3$s" class="gm-input gm-input--number"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $current ),
					$attrs
				);

			case 'text':
			default:
				return sprintf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="gm-input" maxlength="220"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $current ),
					$attrs
				);
		}
	}

	/**
	 * 渲染"标签 + 控件 + 单位 + 说明"一整行。
	 *
	 * @param array<string,mixed> $definition 字段定义。
	 * @param mixed               $value      当前值。
	 * @param array<string,mixed> $args       透传参数。
	 */
	public static function row( array $definition, mixed $value = '', array $args = array() ): string {
		$label = (string) ( $definition['label'] ?? $definition['key'] ?? '' );
		$unit  = (string) ( $definition['unit'] ?? '' );
		$desc  = (string) ( $definition['description'] ?? '' );

		$out  = '<div class="gm-field">';
		$out .= '<label class="gm-field__label" for="' . esc_attr( (string) ( $args['id'] ?? 'gm-field-' . ( $definition['key'] ?? '' ) ) ) . '">';
		$out .= esc_html( $label );

		if ( ! empty( $definition['required'] ) ) {
			$out .= ' <span class="gm-required">*</span>';
		}

		$out .= '</label>';
		$out .= self::control( $definition, $value, $args );

		if ( '' !== $unit ) {
			$out .= ' <span class="gm-field__unit">' . esc_html( $unit ) . '</span>';
		}

		if ( '' !== $desc ) {
			$out .= '<div class="gm-field__help">' . esc_html( $desc ) . '</div>';
		}

		$out .= '</div>';

		return $out;
	}

	/**
	 * 真值判断。
	 *
	 * @param mixed $value 值。
	 */
	private static function is_truthy( mixed $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_scalar( $value ) ) {
			return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return false;
	}
}
