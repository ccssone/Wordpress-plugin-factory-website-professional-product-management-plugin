<?php
/**
 * Homepage 输入清理。
 *
 * 规则集中在这里，保证后台表单、REST、WP-CLI 走同一条清理路径。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 把任意输入规范化为 Homepage 配置结构。
 */
final class HomepageSanitizer {

	/**
	 * 清理完整配置。
	 *
	 * 缺失的模块保留默认值；列表型模块整体替换（避免用户删掉的默认项“复活”）。
	 *
	 * @param array<string,mixed> $raw 原始提交。
	 * @return array<string,mixed>
	 */
	public static function sanitize_settings( array $raw ): array {
		$defaults = HomepageSettings::defaults();
		$out      = $defaults;

		if ( isset( $raw['hero'] ) && is_array( $raw['hero'] ) ) {
			$out['hero']['eyebrow'] = self::text( $raw['hero']['eyebrow'] ?? ( $defaults['hero']['eyebrow'] ?? '' ) );

			if ( isset( $raw['hero']['banners'] ) && is_array( $raw['hero']['banners'] ) ) {
				$out['hero']['banners'] = self::sanitize_banners( $raw['hero']['banners'] );
			}
		}

		if ( isset( $raw['advantages'] ) && is_array( $raw['advantages'] ) ) {
			$out['advantages'] = self::sanitize_simple_items( $raw['advantages'], 'advantage' );
		}

		if ( isset( $raw['products'] ) && is_array( $raw['products'] ) ) {
			$out['products']['section_eyebrow']     = self::text( $raw['products']['section_eyebrow'] ?? ( $defaults['products']['section_eyebrow'] ?? '' ) );
			$out['products']['section_heading']     = self::text( $raw['products']['section_heading'] ?? ( $defaults['products']['section_heading'] ?? '' ) );
			$out['products']['section_description'] = self::textarea( $raw['products']['section_description'] ?? ( $defaults['products']['section_description'] ?? '' ) );

			if ( isset( $raw['products']['groups'] ) && is_array( $raw['products']['groups'] ) ) {
				$out['products']['groups'] = self::sanitize_product_groups( $raw['products']['groups'] );
			}
		}

		if ( isset( $raw['applications'] ) && is_array( $raw['applications'] ) ) {
			$out['applications'] = self::sanitize_selection_section( $raw['applications'], $defaults['applications'] );
		}

		if ( isset( $raw['customization'] ) && is_array( $raw['customization'] ) ) {
			$out['customization']['section_eyebrow']     = self::text( $raw['customization']['section_eyebrow'] ?? ( $defaults['customization']['section_eyebrow'] ?? '' ) );
			$out['customization']['section_heading']     = self::text( $raw['customization']['section_heading'] ?? ( $defaults['customization']['section_heading'] ?? '' ) );
			$out['customization']['section_description'] = self::textarea( $raw['customization']['section_description'] ?? ( $defaults['customization']['section_description'] ?? '' ) );

			if ( isset( $raw['customization']['items'] ) && is_array( $raw['customization']['items'] ) ) {
				$out['customization']['items'] = self::sanitize_customization( $raw['customization']['items'] );
			}
		}

		if ( isset( $raw['factory'] ) && is_array( $raw['factory'] ) ) {
			$out['factory'] = self::sanitize_factory( $raw['factory'], $defaults['factory'] );
		}

		if ( isset( $raw['certifications'] ) && is_array( $raw['certifications'] ) ) {
			$out['certifications'] = self::sanitize_selection_section( $raw['certifications'], $defaults['certifications'] );

			$out['certifications']['view_all_text'] = self::text( $raw['certifications']['view_all_text'] ?? $defaults['certifications']['view_all_text'] );
		}

		if ( isset( $raw['cta'] ) && is_array( $raw['cta'] ) ) {
			$out['cta'] = self::sanitize_cta( $raw['cta'], $defaults['cta'] );
		}

		if ( isset( $raw['other'] ) && is_array( $raw['other'] ) ) {
			$out['other'] = self::sanitize_other( $raw['other'], (array) ( $defaults['other'] ?? array() ) );
		}

		if ( isset( $raw['seo'] ) && is_array( $raw['seo'] ) ) {
			$out['seo'] = self::sanitize_seo( $raw['seo'], $defaults['seo'] );
		}

		return $out;
	}

	/**
	 * Hero Banner 列表。
	 *
	 * @param array<int,mixed> $rows 原始行。
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_banners( array $rows ): array {
		$out  = array();
		$seen = array();

		foreach ( array_values( $rows ) as $index => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$desktop = self::image_id( $row['desktop_image_id'] ?? 0 );
			$mobile  = self::image_id( $row['mobile_image_id'] ?? 0 );
			$name    = self::text( $row['name'] ?? '' );
			$heading = self::text( $row['heading'] ?? '' );

			$has_content = '' !== $name || '' !== $heading || $desktop > 0 || $mobile > 0
				|| '' !== self::textarea( $row['subheading'] ?? '' )
				|| '' !== self::text( $row['button_text'] ?? '' )
				|| '' !== self::link( $row['button_url'] ?? '' )
				|| '' !== self::text( $row['image_alt'] ?? '' );

			if ( ! $has_content ) {
				continue;
			}

			$out[] = array(
				'id'               => self::unique_id( $row['id'] ?? '', 'banner', $seen ),
				'name'             => $name,
				'desktop_image_id' => $desktop,
				'mobile_image_id'  => $mobile,
				'image_alt'        => self::text( $row['image_alt'] ?? '' ),
				'heading'          => $heading,
				'subheading'       => self::textarea( $row['subheading'] ?? '' ),
				'button_text'      => self::text( $row['button_text'] ?? '' ),
				'button_url'       => self::link( $row['button_url'] ?? '' ),
				'sort_order'       => self::sort_order( $row['sort_order'] ?? 0, count( $out ) + 1 ),
				'status'           => self::status( $row['status'] ?? true ),
			);
		}

		return $out;
	}

	/**
	 * Advantages / Capabilities 共用结构。
	 *
	 * @param array<int,mixed> $rows   原始行。
	 * @param string           $prefix ID 前缀。
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_simple_items( array $rows, string $prefix ): array {
		$out  = array();
		$seen = array();

		foreach ( array_values( $rows ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$icon        = self::text( $row['icon'] ?? '' );
			$title       = self::text( $row['title'] ?? '' );
			$description = self::textarea( $row['description'] ?? '' );
			$link        = self::link( $row['link_url'] ?? '' );

			if ( '' === $icon && '' === $title && '' === $description && '' === $link ) {
				continue;
			}

			$out[] = array(
				'id'          => self::unique_id( $row['id'] ?? '', $prefix, $seen ),
				'icon'        => $icon,
				'title'       => $title,
				'description' => $description,
				'link_url'    => $link,
				'sort_order'  => self::sort_order( $row['sort_order'] ?? 0, count( $out ) + 1 ),
				'status'      => self::status( $row['status'] ?? true ),
			);
		}

		return $out;
	}

	/**
	 * 产品分组 Tab。
	 *
	 * @param array<int,mixed> $rows 原始行。
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_product_groups( array $rows ): array {
		$out  = array();
		$seen = array();

		foreach ( array_values( $rows ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$group_id = self::int( $row['group_id'] ?? 0 );
			$label    = self::text( $row['tab_label'] ?? '' );
			$ids      = self::id_list( $row['product_ids'] ?? array() );

			if ( $group_id <= 0 && '' === $label && ! $ids ) {
				continue;
			}

			$out[] = array(
				'id'            => self::unique_id( $row['id'] ?? '', 'group', $seen ),
				'group_id'      => $group_id,
				'tab_label'     => $label,
				'view_all_text' => self::text( $row['view_all_text'] ?? '' ),
				'view_all_url'  => self::link( $row['view_all_url'] ?? '' ),
				'product_ids'   => $ids,
				'sort_order'    => self::sort_order( $row['sort_order'] ?? 0, count( $out ) + 1 ),
				'status'        => self::status( $row['status'] ?? true ),
			);
		}

		return $out;
	}

	/**
	 * Applications / Certifications 精选区块。
	 *
	 * @param array<string,mixed> $raw      原始模块。
	 * @param array<string,mixed> $defaults 默认模块。
	 * @return array<string,mixed>
	 */
	public static function sanitize_selection_section( array $raw, array $defaults ): array {
		return array(
			'featured_ids'        => self::id_list( $raw['featured_ids'] ?? array() ),
			'section_eyebrow'     => self::text( $raw['section_eyebrow'] ?? ( $defaults['section_eyebrow'] ?? '' ) ),
			'section_heading'     => self::text( $raw['section_heading'] ?? ( $defaults['section_heading'] ?? '' ) ),
			'section_description' => self::textarea( $raw['section_description'] ?? ( $defaults['section_description'] ?? '' ) ),
			'status'              => self::status( $raw['status'] ?? ( $defaults['status'] ?? true ) ),
		);
	}

	/**
	 * OEM 定制图文项。
	 *
	 * @param array<int,mixed> $rows 原始行。
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_customization( array $rows ): array {
		$out  = array();
		$seen = array();

		foreach ( array_values( $rows ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$heading = self::text( $row['heading'] ?? '' );
			$image   = self::image_id( $row['image_id'] ?? 0 );
			$desc    = self::textarea( $row['description'] ?? '' );

			if ( '' === $heading && 0 === $image && '' === $desc ) {
				continue;
			}

			$out[] = array(
				'id'             => self::unique_id( $row['id'] ?? '', 'customization', $seen ),
				'image_id'       => $image,
				'image_alt'      => self::text( $row['image_alt'] ?? '' ),
				'category_label' => self::text( $row['category_label'] ?? '' ),
				'heading'        => $heading,
				'description'    => $desc,
				'button_text'    => self::text( $row['button_text'] ?? '' ),
				'button_url'     => self::link( $row['button_url'] ?? '' ),
				'sort_order'     => self::sort_order( $row['sort_order'] ?? 0, count( $out ) + 1 ),
				'status'         => self::status( $row['status'] ?? true ),
			);
		}

		return $out;
	}

	/**
	 * Factory 模块。
	 *
	 * @param array<string,mixed> $raw      原始模块。
	 * @param array<string,mixed> $defaults 默认模块。
	 * @return array<string,mixed>
	 */
	public static function sanitize_factory( array $raw, array $defaults ): array {
		$out = array(
			'image_id'            => self::image_id( $raw['image_id'] ?? ( $defaults['image_id'] ?? 0 ) ),
			'image_alt'           => self::text( $raw['image_alt'] ?? ( $defaults['image_alt'] ?? '' ) ),
			'image_caption'       => self::text( $raw['image_caption'] ?? ( $defaults['image_caption'] ?? '' ) ),
			'section_eyebrow'     => self::text( $raw['section_eyebrow'] ?? ( $defaults['section_eyebrow'] ?? '' ) ),
			'section_heading'     => self::text( $raw['section_heading'] ?? ( $defaults['section_heading'] ?? '' ) ),
			'section_description' => self::textarea( $raw['section_description'] ?? ( $defaults['section_description'] ?? '' ) ),
			'factory_page_url'    => self::link( $raw['factory_page_url'] ?? ( $defaults['factory_page_url'] ?? '' ) ),
			'capabilities'        => array(),
		);

		if ( isset( $raw['capabilities'] ) && is_array( $raw['capabilities'] ) ) {
			$out['capabilities'] = self::sanitize_simple_items( $raw['capabilities'], 'capability' );
		} elseif ( isset( $defaults['capabilities'] ) && is_array( $defaults['capabilities'] ) ) {
			$out['capabilities'] = $defaults['capabilities'];
		}

		return $out;
	}

	/**
	 * CTA 模块。
	 *
	 * @param array<string,mixed> $raw      原始模块。
	 * @param array<string,mixed> $defaults 默认模块。
	 * @return array<string,mixed>
	 */
	public static function sanitize_cta( array $raw, array $defaults ): array {
		return array(
			'heading'     => self::text( $raw['heading'] ?? ( $defaults['heading'] ?? '' ) ),
			'description' => self::textarea( $raw['description'] ?? ( $defaults['description'] ?? '' ) ),
			'button_text' => self::text( $raw['button_text'] ?? ( $defaults['button_text'] ?? '' ) ),
			'button_url'  => self::link( $raw['button_url'] ?? ( $defaults['button_url'] ?? '' ) ),
			'status'      => self::status( $raw['status'] ?? ( $defaults['status'] ?? true ) ),
		);
	}

	/**
	 * 栏目页 Banner / 文案（10. Other Control）。
	 *
	 * @param array<string,mixed> $raw      原始模块。
	 * @param array<string,mixed> $defaults 默认模块。
	 * @return array<string,mixed>
	 */
	public static function sanitize_other( array $raw, array $defaults ): array {
		$out = array();

		foreach ( array( 'certificates', 'services', 'applications', 'faqs' ) as $key ) {
			$row = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
			$def = isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) ? $defaults[ $key ] : array();

			$out[ $key ] = array(
				'banner_id'   => self::image_id( $row['banner_id'] ?? ( $def['banner_id'] ?? 0 ) ),
				'title'       => self::text( $row['title'] ?? ( $def['title'] ?? '' ) ),
				'description' => self::textarea( $row['description'] ?? ( $def['description'] ?? '' ) ),
			);
		}

		return $out;
	}

	/**
	 * SEO 模块。
	 *
	 * @param array<string,mixed> $raw      原始模块。
	 * @param array<string,mixed> $defaults 默认模块。
	 * @return array<string,mixed>
	 */
	public static function sanitize_seo( array $raw, array $defaults ): array {
		$archive_defaults = isset( $defaults['archives'] ) && is_array( $defaults['archives'] ) ? $defaults['archives'] : array();
		$archive_raw      = isset( $raw['archives'] ) && is_array( $raw['archives'] ) ? $raw['archives'] : array();
		$archives         = array();

		foreach ( HomepageData::archive_seo_keys() as $key => $meta ) {
			$def = isset( $archive_defaults[ $key ] ) && is_array( $archive_defaults[ $key ] ) ? $archive_defaults[ $key ] : array();
			$row = isset( $archive_raw[ $key ] ) && is_array( $archive_raw[ $key ] ) ? $archive_raw[ $key ] : array();

			$index  = self::bool( $row['robots_index'] ?? ( $def['robots_index'] ?? true ) );
			$follow = self::bool( $row['robots_follow'] ?? ( $def['robots_follow'] ?? true ) );

			// 后台用一个下拉提交 "index,follow" 组合；兼容单独字段。
			if ( isset( $row['robots'] ) && is_string( $row['robots'] ) ) {
				$robots = array_map( 'trim', explode( ',', strtolower( $row['robots'] ) ) );
				$index  = ! in_array( 'noindex', $robots, true );
				$follow = ! in_array( 'nofollow', $robots, true );
			}

			$archives[ $key ] = array(
				'title'         => self::text( $row['title'] ?? ( $def['title'] ?? '' ) ),
				'description'   => self::textarea( $row['description'] ?? ( $def['description'] ?? '' ) ),
				'canonical_url' => self::canonical( $row['canonical_url'] ?? '' ),
				'robots_index'  => $index,
				'robots_follow' => $follow,
			);
		}

		return array(
			'title'         => self::text( $raw['title'] ?? ( $defaults['title'] ?? '' ) ),
			'description'   => self::textarea( $raw['description'] ?? ( $defaults['description'] ?? '' ) ),
			'canonical_url' => self::canonical( $raw['canonical_url'] ?? '' ),
			'og_image_id'   => self::image_id( $raw['og_image_id'] ?? 0 ),
			'robots_index'  => self::bool( $raw['robots_index'] ?? ( $defaults['robots_index'] ?? true ) ),
			'archives'      => $archives,
		);
	}

	// ── 基础类型 ─────────────────────────────────────────

	/**
	 * 单行文本。
	 *
	 * @param mixed $value 值。
	 */
	public static function text( mixed $value ): string {
		return \GMProductCore\Security\Sanitizer::text( $value );
	}

	/**
	 * 多行文本（保留换行）。
	 *
	 * @param mixed $value 值。
	 */
	public static function textarea( mixed $value ): string {
		return \GMProductCore\Security\Sanitizer::textarea( $value );
	}

	/**
	 * 整数。
	 *
	 * @param mixed $value 值。
	 */
	public static function int( mixed $value ): int {
		return \GMProductCore\Security\Sanitizer::int( $value );
	}

	/**
	 * 正整数 ID。
	 *
	 * @param mixed $value 值。
	 */
	public static function image_id( mixed $value ): int {
		return \GMProductCore\Security\Sanitizer::id( $value );
	}

	/**
	 * 布尔值。
	 *
	 * @param mixed $value 值。
	 */
	public static function bool( mixed $value ): bool {
		return \GMProductCore\Security\Sanitizer::bool( $value );
	}

	/**
	 * 状态：接受 bool / enabled / disabled / 1 / 0。
	 *
	 * @param mixed $value   值。
	 * @param bool  $default 缺省值。
	 */
	public static function status( mixed $value, bool $default = true ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			$normalized = strtolower( trim( $value ) );

			if ( in_array( $normalized, array( 'enabled', 'active', '1', 'true', 'yes', 'on' ), true ) ) {
				return true;
			}

			if ( in_array( $normalized, array( 'disabled', 'inactive', '0', 'false', 'no', 'off' ), true ) ) {
				return false;
			}
		}

		if ( is_numeric( $value ) ) {
			return (int) $value > 0;
		}

		return $default;
	}

	/**
	 * 排序值：空值按当前顺序补齐。
	 *
	 * @param mixed $value   原值。
	 * @param int   $default 缺省排序。
	 */
	public static function sort_order( mixed $value, int $default ): int {
		if ( is_numeric( $value ) ) {
			return (int) $value;
		}

		return $default;
	}

	/**
	 * 正整数列表（去重、保序）。
	 *
	 * @param mixed $value 值。
	 * @return int[]
	 */
	public static function id_list( mixed $value ): array {
		return \GMProductCore\Security\Sanitizer::id_list( $value );
	}

	/**
	 * 生成唯一 ID。
	 *
	 * @param mixed                $value  原始 ID。
	 * @param string               $prefix 前缀。
	 * @param array<string,bool>   $seen   已用 ID（引用）。
	 */
	public static function unique_id( mixed $value, string $prefix, array &$seen ): string {
		$id = sanitize_key( (string) $value );

		if ( '' === $id ) {
			$id = $prefix . '-' . substr( wp_generate_uuid4(), 0, 8 );
		}

		$base = $id;
		$n    = 2;

		while ( isset( $seen[ $id ] ) ) {
			$id = $base . '-' . $n;
			++$n;
		}

		$seen[ $id ] = true;

		return $id;
	}

	/**
	 * 链接：允许绝对 URL、站内相对路径、mailto / tel 与锚点。
	 *
	 * 注意：不能用 Security\Sanitizer::url()，它只接受 http/https，
	 * 会把后台常见的 `/contact/` 与 `mailto:` 清成空串。
	 *
	 * @param mixed $value 原值。
	 */
	public static function link( mixed $value ): string {
		$raw = trim( (string) self::text( $value ) );

		if ( '' === $raw || preg_match( '/[\r\n]/', $raw ) ) {
			return '';
		}

		if ( preg_match( '#^(https?://|mailto:|tel:)#i', $raw ) ) {
			return esc_url_raw( $raw, array( 'http', 'https', 'mailto', 'tel' ) );
		}

		if ( str_starts_with( $raw, '//' ) ) {
			return esc_url_raw( 'https:' . $raw, array( 'http', 'https' ) );
		}

		// 纯锚点（#products / #contact）：esc_url_raw() 会把它清空，单独处理。
		if ( str_starts_with( $raw, '#' ) ) {
			return preg_match( '/^#[A-Za-z0-9_-]+$/', $raw ) ? $raw : '';
		}

		if ( preg_match( '~^[/?\#]~', $raw ) ) {
			return esc_url_raw( $raw, array( 'http', 'https' ) );
		}

		// 允许运营直接填 www.example.com 这类域名。
		if ( preg_match( '~^[a-z0-9.\-]+\.[a-z]{2,}(?:[/:?\#]|$)~i', $raw ) ) {
			return esc_url_raw( 'https://' . $raw, array( 'http', 'https' ) );
		}

		return '';
	}

	/**
	 * Canonical：只接受绝对 http(s) URL。
	 *
	 * @param mixed $value 原值。
	 */
	public static function canonical( mixed $value ): string {
		$raw = trim( (string) self::text( $value ) );

		if ( '' === $raw || ! preg_match( '#^https?://#i', $raw ) ) {
			return '';
		}

		return esc_url_raw( $raw, array( 'http', 'https' ) );
	}
}
