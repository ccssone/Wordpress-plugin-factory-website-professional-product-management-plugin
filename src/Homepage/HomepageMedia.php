<?php
/**
 * Homepage 媒体辅助。
 *
 * 统一 attachment 图片输出与内置占位图回退，避免模板里散落 wp_get_attachment_* 调用。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 图片 / 背景图工具。
 */
final class HomepageMedia {

	/**
	 * 内置占位图目录。
	 */
	private const DIR = 'assets/homepage/images/';

	/**
	 * 内置占位图 URL。
	 *
	 * @param string $name 文件名。
	 */
	public static function default_url( string $name ): string {
		return GM_CORE_URL . self::DIR . ltrim( $name, '/' );
	}

	/**
	 * 附件 URL（不是图片时返回空串）。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $size          尺寸。
	 */
	public static function url( int $attachment_id, string $size = 'full' ): string {
		if ( $attachment_id <= 0 || ! function_exists( 'wp_get_attachment_image_url' ) ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, $size );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * 附件 alt；为空时用兜底文本。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $fallback      兜底。
	 */
	public static function alt( int $attachment_id, string $fallback = '' ): string {
		if ( $attachment_id <= 0 ) {
			return $fallback;
		}

		$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		return '' !== $alt ? $alt : $fallback;
	}

	/**
	 * 附件 srcset。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $size          尺寸。
	 */
	public static function srcset( int $attachment_id, string $size = 'full' ): string {
		if ( $attachment_id <= 0 || ! function_exists( 'wp_get_attachment_image_srcset' ) ) {
			return '';
		}

		$srcset = wp_get_attachment_image_srcset( $attachment_id, $size );

		return is_string( $srcset ) ? $srcset : '';
	}

	/**
	 * 附件 sizes。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $size          尺寸。
	 */
	public static function sizes( int $attachment_id, string $size = 'full' ): string {
		if ( $attachment_id <= 0 || ! function_exists( 'wp_get_attachment_image_sizes' ) ) {
			return '';
		}

		$sizes = wp_get_attachment_image_sizes( $attachment_id, $size );

		return is_string( $sizes ) ? $sizes : '';
	}

	/**
	 * 输出 <img>：有附件用 WordPress 的 srcset/sizes，没有则用内置占位图。
	 *
	 * @param int                 $attachment_id 附件 ID。
	 * @param string              $size          尺寸。
	 * @param array<string,mixed> $attr          额外属性。
	 * @param string              $fallback_url  占位图 URL。
	 * @param string              $fallback_alt  占位图 alt。
	 * @param bool                $eager         是否立即加载。
	 */
	public static function img(
		int $attachment_id,
		string $size = 'full',
		array $attr = array(),
		string $fallback_url = '',
		string $fallback_alt = '',
		bool $eager = false
	): string {
		$attr = array_merge(
			array(
				'loading'  => $eager ? 'eager' : 'lazy',
				'decoding' => 'async',
			),
			$attr
		);

		if ( $attachment_id > 0 && function_exists( 'wp_get_attachment_image' ) ) {
			$html = wp_get_attachment_image( $attachment_id, $size, false, $attr );

			if ( is_string( $html ) && '' !== $html ) {
				return $html;
			}
		}

		if ( '' === $fallback_url ) {
			return '';
		}

		$alt = '' !== (string) ( $attr['alt'] ?? '' ) ? (string) $attr['alt'] : $fallback_alt;

		unset( $attr['alt'] );

		$attributes = '';

		foreach ( $attr as $key => $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}

			$attributes .= ' ' . sanitize_key( (string) $key ) . '="' . esc_attr( (string) $value ) . '"';
		}

		return sprintf(
			'<img src="%1$s" alt="%2$s"%3$s />',
			esc_url( $fallback_url ),
			esc_attr( $alt ),
			$attributes
		);
	}

	/**
	 * 背景图 URL：有附件用附件，没有用内置占位图。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $size          尺寸。
	 * @param string $fallback      占位图 URL。
	 */
	public static function background_url( int $attachment_id, string $size, string $fallback ): string {
		$url = self::url( $attachment_id, $size );

		return '' !== $url ? $url : $fallback;
	}

	/**
	 * 附件尺寸。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $size          尺寸。
	 * @return array{0:int,1:int}|null
	 */
	public static function dimensions( int $attachment_id, string $size = 'full' ): ?array {
		if ( $attachment_id <= 0 || ! function_exists( 'wp_get_attachment_image_src' ) ) {
			return null;
		}

		$src = wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! is_array( $src ) ) {
			return null;
		}

		return array( (int) ( $src[1] ?? 0 ), (int) ( $src[2] ?? 0 ) );
	}
}
