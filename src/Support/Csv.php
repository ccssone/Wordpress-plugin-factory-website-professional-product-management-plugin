<?php
/**
 * CSV 单元格安全处理：防止 Excel / WPS 公式注入。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * CSV 工具。
 */
final class Csv {

	/**
	 * 对以 = + - @ 制表符/回车开头的值前置单引号，避免被表格软件当公式执行。
	 *
	 * @param mixed $value 值。
	 */
	public static function cell( $value ): string {
		$value = (string) $value;

		if ( '' !== $value && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * 整行处理。
	 *
	 * @param array<int,mixed> $row 行。
	 * @return array<int,string>
	 */
	public static function row( array $row ): array {
		return array_map( array( self::class, 'cell' ), $row );
	}
}