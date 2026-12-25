<?php
/**
 * 动态字段校验。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * 按字段定义校验单个值。
 *
 * 只做**格式与类型**校验；跨对象业务校验（关联对象是否存在、类型是否启用等）
 * 属于 Service 层职责。
 */
final class FieldValidator {

	/**
	 * 字段值最大长度。
	 *
	 * 按产品需求：参数值只需要一行短文本，超过 220 字符一律截断而非报错，
	 * 避免运营在粘贴时被卡住。
	 */
	public const MAX_TEXT_LENGTH = 220;

	/**
	 * 校验一个值。
	 *
	 * @param array<string,mixed> $definition 字段定义。
	 * @param mixed               $value      待校验值。
	 * @return string|null 错误信息；null 表示通过。
	 */
	public static function validate( array $definition, mixed $value ): ?string {
		$type  = (string) ( $definition['type'] ?? 'text' );
		$label = (string) ( $definition['label'] ?? $definition['key'] ?? '' );
		$raw   = self::to_string( $value );

		// 必填校验：boolean 类型的 false 视为"有值"，不能用空字符串判断。
		if ( 'boolean' === $type ) {
			return null;
		}

		if ( '' === $raw ) {
			if ( ! empty( $definition['required'] ) ) {
				return sprintf(
					/* translators: %s: 字段名称 */
					__( '「%s」为必填项。', 'gm-product-core' ),
					$label
				);
			}

			return null;
		}

		switch ( $type ) {
			case 'number':
				if ( ! is_numeric( $raw ) ) {
					return sprintf(
						/* translators: %s: 字段名称 */
						__( '「%s」必须是数字。', 'gm-product-core' ),
						$label
					);
				}
				break;

			case 'select':
				$options = (array) ( $definition['options'] ?? array() );

				if ( $options && ! in_array( $raw, $options, true ) ) {
					return sprintf(
						/* translators: 1: 字段名称 2: 允许的选项 */
						__( '「%1$s」的值必须是以下选项之一：%2$s。', 'gm-product-core' ),
						$label,
						implode( ' / ', $options )
					);
				}
				break;

			case 'textarea':
			case 'text':
			default:
				if ( self::length( $raw ) > self::MAX_TEXT_LENGTH ) {
					return sprintf(
						/* translators: 1: 字段名称 2: 最大长度 */
						__( '「%1$s」超过最大长度 %2$d。', 'gm-product-core' ),
						$label,
						self::MAX_TEXT_LENGTH
					);
				}
				break;
		}

		return null;
	}

	/**
	 * 把任意值转成字符串（数组/对象视为空）。
	 *
	 * @param mixed $value 值。
	 */
	public static function to_string( mixed $value ): string {
		if ( is_bool( $value ) ) {
			return $value ? '1' : '';
		}

		if ( is_scalar( $value ) ) {
			return trim( (string) $value );
		}

		return '';
	}

	/**
	 * 字符串长度。
	 *
	 * 优先用 mb_strlen（多字节正确），缺 mbstring 时退化为字符计数 ——
	 * 本插件不强制 mbstring（见 CONTRACT §0.1）。
	 *
	 * @param string $text 文本。
	 */
	public static function length( string $text ): int {
		if ( function_exists( 'mb_strlen' ) ) {
			return (int) mb_strlen( $text, 'UTF-8' );
		}

		$count = preg_match_all( '/./us', $text );

		return false === $count ? strlen( $text ) : (int) $count;
	}
}
