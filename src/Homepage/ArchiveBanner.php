<?php
/**
 * 栏目页 Banner 配置。
 *
 * 数据来自 Homepage Settings → 10. Other Control，按栏目 key 读取。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 归档栏目页的 Banner 图与文案。
 */
final class ArchiveBanner {

	/**
	 * 读取某个栏目页的 Banner 配置。
	 *
	 * @param string $key                 栏目键：certificates / services / applications / faqs。
	 * @param string $default_title       未配置标题时的回退。
	 * @param string $default_description 未配置描述时的回退。
	 * @return array{image:string,title:string,description:string}
	 */
	public static function get( string $key, string $default_title, string $default_description ): array {
		$other = HomepageSettings::section( 'other' );
		$row   = isset( $other[ $key ] ) && is_array( $other[ $key ] ) ? $other[ $key ] : array();

		$image_id  = (int) ( $row['banner_id'] ?? 0 );
		$image_url = '';

		if ( $image_id > 0 ) {
			$image_url = (string) wp_get_attachment_image_url( $image_id, 'full' );

			if ( '' === $image_url ) {
				$image_url = (string) wp_get_attachment_image_url( $image_id, 'large' );
			}
		}

		$title = trim( (string) ( $row['title'] ?? '' ) );

		return array(
			'image'       => $image_url,
			'title'       => '' !== $title ? $title : $default_title,
			'description' => (string) ( $row['description'] ?? $default_description ),
		);
	}
}
