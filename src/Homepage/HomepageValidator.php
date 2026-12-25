<?php
/**
 * Homepage 配置校验。
 *
 * 只做硬性规则（结构、数量、必填、媒体有效性）。业务对象失效属于“警告”而非
 * 保存失败：规格 H05 要求失效对象前端跳过、配置 ID 不自动删除，因此不能因为
 * 产品被转草稿就阻止运营保存其他修改。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 配置校验器。
 */
final class HomepageValidator {

	/**
	 * 校验配置。
	 *
	 * @param array<string,mixed> $settings 已清理配置。
	 * @return true|\WP_Error
	 */
	public static function validate( array $settings ) {
		$errors = array();

		$hero = isset( $settings['hero']['banners'] ) && is_array( $settings['hero']['banners'] ) ? $settings['hero']['banners'] : array();
		$enabled_hero = array_values( array_filter( $hero, static fn( $item ) => ! empty( $item['status'] ) ) );

		if ( ! $enabled_hero ) {
			$errors[] = __( 'At least one enabled Hero banner is required.', 'gm-product-core' );
		}

		if ( count( $enabled_hero ) > 6 ) {
			$errors[] = __( 'At most 6 Hero banners can be enabled.', 'gm-product-core' );
		}

		foreach ( $hero as $index => $banner ) {
			$label = sprintf(
				/* translators: %d: banner number */
				__( 'Hero banner %d', 'gm-product-core' ),
				(int) $index + 1
			);

			if ( ! empty( $banner['status'] ) && '' === trim( (string) ( $banner['heading'] ?? '' ) ) ) {
				$errors[] = sprintf(
					/* translators: %s: banner label */
					__( '%s: Main Heading is required.', 'gm-product-core' ),
					$label
				);
			}

			$errors = array_merge(
				$errors,
				self::validate_image( (int) ( $banner['desktop_image_id'] ?? 0 ), $label . ': ' . __( 'Desktop Image', 'gm-product-core' ) ),
				self::validate_image( (int) ( $banner['mobile_image_id'] ?? 0 ), $label . ': ' . __( 'Mobile Image', 'gm-product-core' ) )
			);
		}

		foreach ( (array) ( $settings['advantages'] ?? array() ) as $index => $item ) {
			if ( ! empty( $item['status'] ) && '' === trim( (string) ( $item['title'] ?? '' ) ) ) {
				$errors[] = sprintf(
					/* translators: %d: item number */
					__( 'Advantage %d: Title is required.', 'gm-product-core' ),
					(int) $index + 1
				);
			}
		}

		foreach ( (array) ( $settings['products']['groups'] ?? array() ) as $index => $group ) {
			$label    = sprintf(
				/* translators: %d: tab number */
				__( 'Product tab %d', 'gm-product-core' ),
				(int) $index + 1
			);
			$group_id = (int) ( $group['group_id'] ?? 0 );

			if ( $group_id <= 0 ) {
				$errors[] = sprintf(
					/* translators: %s: tab label */
					__( '%s: Product Group is required.', 'gm-product-core' ),
					$label
				);
			} elseif ( ! self::group_exists( $group_id ) ) {
				$errors[] = sprintf(
					/* translators: 1: tab label 2: group ID */
					__( '%1$s: Product Group #%2$d no longer exists.', 'gm-product-core' ),
					$label,
					$group_id
				);
			}

			if ( count( (array) ( $group['product_ids'] ?? array() ) ) > 4 ) {
				$errors[] = sprintf(
					/* translators: %s: tab label */
					__( '%s: At most 4 products can be selected.', 'gm-product-core' ),
					$label
				);
			}
		}

		foreach ( array( 'applications', 'certifications' ) as $section ) {
			$ids    = (array) ( $settings[ $section ]['featured_ids'] ?? array() );
			$label  = 'applications' === $section ? __( 'Applications', 'gm-product-core' ) : __( 'Certifications', 'gm-product-core' );

			if ( count( $ids ) > 8 ) {
				$errors[] = sprintf(
					/* translators: %s: section label */
					__( '%s: At most 8 items can be selected.', 'gm-product-core' ),
					$label
				);
			}

			if ( ! empty( $settings[ $section ]['status'] ) && '' === trim( (string) ( $settings[ $section ]['section_heading'] ?? '' ) ) ) {
				$errors[] = sprintf(
					/* translators: %s: section label */
					__( '%s: Section Heading is required.', 'gm-product-core' ),
					$label
				);
			}
		}

		foreach ( (array) ( $settings['customization']['items'] ?? array() ) as $index => $item ) {
			if ( ! empty( $item['status'] ) && '' === trim( (string) ( $item['heading'] ?? '' ) ) ) {
				$errors[] = sprintf(
					/* translators: %d: item number */
					__( 'Customization item %d: Heading is required.', 'gm-product-core' ),
					(int) $index + 1
				);
			}

			$errors = array_merge(
				$errors,
				self::validate_image(
					(int) ( $item['image_id'] ?? 0 ),
					sprintf(
						/* translators: %d: item number */
						__( 'Customization item %d: Image', 'gm-product-core' ),
						(int) $index + 1
					)
				)
			);
		}

		$factory = isset( $settings['factory'] ) && is_array( $settings['factory'] ) ? $settings['factory'] : array();

		if ( '' === trim( (string) ( $factory['section_heading'] ?? '' ) ) ) {
			$errors[] = __( 'Factory section: Section Heading is required.', 'gm-product-core' );
		}

		$errors = array_merge(
			$errors,
			self::validate_image( (int) ( $factory['image_id'] ?? 0 ), __( 'Factory section: Factory Main Image', 'gm-product-core' ) )
		);

		foreach ( (array) ( $factory['capabilities'] ?? array() ) as $index => $capability ) {
			if ( ! empty( $capability['status'] ) && '' === trim( (string) ( $capability['title'] ?? '' ) ) ) {
				$errors[] = sprintf(
					/* translators: %d: item number */
					__( 'Factory capability %d: Title is required.', 'gm-product-core' ),
					(int) $index + 1
				);
			}
		}

		$cta = isset( $settings['cta'] ) && is_array( $settings['cta'] ) ? $settings['cta'] : array();

		if ( ! empty( $cta['status'] ) ) {
			if ( '' === trim( (string) ( $cta['heading'] ?? '' ) ) ) {
				$errors[] = __( 'CTA: Heading is required.', 'gm-product-core' );
			}

			if ( '' === trim( (string) ( $cta['button_text'] ?? '' ) ) ) {
				$errors[] = __( 'CTA: Button Text is required.', 'gm-product-core' );
			}

			if ( '' === trim( (string) ( $cta['button_url'] ?? '' ) ) ) {
				$errors[] = __( 'CTA: Button URL is required.', 'gm-product-core' );
			}
		}

		$seo = isset( $settings['seo'] ) && is_array( $settings['seo'] ) ? $settings['seo'] : array();

		if ( '' === trim( (string) ( $seo['title'] ?? '' ) ) ) {
			$errors[] = __( 'SEO: SEO Title is required.', 'gm-product-core' );
		}

		if ( '' === trim( (string) ( $seo['description'] ?? '' ) ) ) {
			$errors[] = __( 'SEO: Meta Description is required.', 'gm-product-core' );
		}

		$errors = array_merge(
			$errors,
			self::validate_image( (int) ( $seo['og_image_id'] ?? 0 ), __( 'SEO: Open Graph Image', 'gm-product-core' ) )
		);

		if ( $errors ) {
			return new \WP_Error(
				'homepage_validation_failed',
				implode( ' ', $errors ),
				array( 'errors' => $errors )
			);
		}

		return true;
	}

	/**
	 * 业务对象警告：不阻止保存，只在后台提示运营。
	 *
	 * @param array<string,mixed> $settings 已清理配置。
	 * @return string[]
	 */
	public static function warnings( array $settings ): array {
		$warnings = array();

		foreach ( (array) ( $settings['hero']['banners'] ?? array() ) as $index => $banner ) {
			if ( ! empty( $banner['status'] ) && (int) ( $banner['desktop_image_id'] ?? 0 ) <= 0 ) {
				$warnings[] = sprintf(
					/* translators: %d: banner number */
					__( 'Hero banner %d has no Desktop Image. The built-in fallback image will be used until a real image is selected.', 'gm-product-core' ),
					(int) $index + 1
				);
			}
		}

		foreach ( (array) ( $settings['products']['groups'] ?? array() ) as $index => $group ) {
			$group_id = (int) ( $group['group_id'] ?? 0 );
			$label    = sprintf(
				/* translators: %d: tab number */
				__( 'Product tab %d', 'gm-product-core' ),
				(int) $index + 1
			);

			if ( $group_id <= 0 || ! self::group_exists( $group_id ) ) {
				continue;
			}

			$status = (string) get_term_meta( $group_id, '_gm_group_status', true );

			if ( 'inactive' === $status ) {
				$warnings[] = sprintf(
					/* translators: %s: tab label */
					__( '%s: this Product Group is inactive and will be hidden on the frontend.', 'gm-product-core' ),
					$label
				);
			}

			foreach ( (array) ( $group['product_ids'] ?? array() ) as $product_id ) {
				$product_id = (int) $product_id;
				$product    = get_post( $product_id );

				if ( ! $product instanceof \WP_Post || 'gm_product' !== $product->post_type ) {
					$warnings[] = sprintf(
						/* translators: 1: tab label 2: product ID */
						__( '%1$s: product #%2$d no longer exists and will be skipped.', 'gm-product-core' ),
						$label,
						$product_id
					);
					continue;
				}

				if ( 'publish' !== $product->post_status ) {
					$warnings[] = sprintf(
						/* translators: 1: product title 2: tab label */
						__( '“%1$s” is not published and will be hidden from %2$s.', 'gm-product-core' ),
						(string) $product->post_title,
						$label
					);
				}

				if ( ! self::product_in_group( $product_id, $group_id ) ) {
					$warnings[] = sprintf(
						/* translators: 1: product title 2: tab label */
						__( '“%1$s” is no longer explicitly linked to %2$s and will be skipped.', 'gm-product-core' ),
						(string) $product->post_title,
						$label
					);
				}
			}
		}

		$checks = array(
			'applications'   => array(
				'ids'   => (array) ( $settings['applications']['featured_ids'] ?? array() ),
				'type'  => 'gm_application',
				'label' => __( 'Application', 'gm-product-core' ),
			),
			'certifications' => array(
				'ids'   => (array) ( $settings['certifications']['featured_ids'] ?? array() ),
				'type'  => 'gm_certificate',
				'label' => __( 'Certificate', 'gm-product-core' ),
			),
		);

		foreach ( $checks as $check ) {
			foreach ( $check['ids'] as $id ) {
				$post = get_post( (int) $id );

				if ( ! $post instanceof \WP_Post || $post->post_type !== $check['type'] ) {
					$warnings[] = sprintf(
						/* translators: 1: object label 2: object ID */
						__( '%1$s #%2$d no longer exists and will be skipped.', 'gm-product-core' ),
						$check['label'],
						(int) $id
					);
					continue;
				}

				if ( 'publish' !== $post->post_status ) {
					$warnings[] = sprintf(
						/* translators: 1: object label 2: object title */
						__( '%1$s “%2$s” is not published and will be skipped.', 'gm-product-core' ),
						$check['label'],
						(string) $post->post_title
					);
				}
			}
		}

		return array_values( array_unique( $warnings ) );
	}

	/**
	 * 校验附件是图片。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $label         字段标签。
	 * @return string[]
	 */
	private static function validate_image( int $attachment_id, string $label ): array {
		if ( $attachment_id <= 0 ) {
			return array();
		}

		$is_image = function_exists( 'wp_attachment_is_image' )
			? wp_attachment_is_image( $attachment_id )
			: str_starts_with( (string) get_post_mime_type( $attachment_id ), 'image/' );

		if ( ! $is_image ) {
			return array(
				sprintf(
					/* translators: %s: field label */
					__( '%s: the selected attachment is not a valid image.', 'gm-product-core' ),
					$label
				),
			);
		}

		return array();
	}

	/**
	 * 分组是否存在。
	 *
	 * @param int $group_id 分组 ID。
	 */
	private static function group_exists( int $group_id ): bool {
		if ( $group_id <= 0 || ! function_exists( 'get_term' ) ) {
			return false;
		}

		return get_term( $group_id, 'gm_product_group' ) instanceof \WP_Term;
	}

	/**
	 * 产品是否明确关联该分组（不含子级）。
	 *
	 * @param int $product_id 产品 ID。
	 * @param int $group_id   分组 ID。
	 */
	private static function product_in_group( int $product_id, int $group_id ): bool {
		if ( ! function_exists( 'has_term' ) ) {
			return false;
		}

		return (bool) has_term( $group_id, 'gm_product_group', $product_id );
	}
}
