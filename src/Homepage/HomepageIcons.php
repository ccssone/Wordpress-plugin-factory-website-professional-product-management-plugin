<?php
/**
 * Homepage 图标。
 *
 * 后台只存图标键（factory / boxes / ...），前台统一输出内联 SVG。
 * 不加载任何图标库，避免首页多一个请求。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Homepage;

defined( 'ABSPATH' ) || exit;

/**
 * 图标键 → SVG。
 */
final class HomepageIcons {

	/**
	 * SVG 内部路径。
	 *
	 * @return array<string,string>
	 */
	private static function paths(): array {
		return array(
			'factory'       => '<path d="M3 21V8l9-4 9 4v13"/><path d="M3 21h18"/><path d="M7 21v-6h4v6"/><path d="M13 21v-6h4v6"/><path d="M7 10h.01"/><path d="M12 10h.01"/><path d="M17 10h.01"/>',
			'boxes'         => '<path d="M21 8l-9-4-9 4 9 4 9-4z"/><path d="M3 8v8l9 4 9-4V8"/><path d="M12 12v8"/>',
			'settings'      => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.1-1.55 1.7 1.7 0 0 0-1.88.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.34-1.88l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.88-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.4 9c.1.6.6 1 1.2 1H21a2 2 0 1 1 0 4h-.09c-.6 0-1.1.4-1.51 1z"/>',
			'shield-check'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
			'flask-conical' => '<path d="M9 3h6"/><path d="M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.5L14 9V3"/><path d="M7 15h10"/>',
			'microscope'    => '<path d="M6 18h12"/><path d="M9 18V9a3 3 0 0 1 3-3h1"/><path d="M13 6l4 4"/><path d="M16 3l3 3"/><path d="M4 21h16"/><path d="M9 14h6"/>',
			'battery'       => '<rect x="2" y="7" width="18" height="10" rx="2"/><path d="M22 11v2"/><path d="M6 10v4"/><path d="M10 10v4"/>',
			'zap'           => '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>',
			'watch'         => '<circle cx="12" cy="12" r="6"/><path d="M9 3h6"/><path d="M9 21h6"/><path d="M12 9v3l2 1"/>',
			'medical'       => '<path d="M12 3v18"/><path d="M3 12h18"/><circle cx="12" cy="12" r="9"/>',
			'home'          => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/>',
			'security'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
			'lightbulb'     => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V18h8v-3.3A7 7 0 0 0 12 2z"/>',
			'gamepad'       => '<rect x="2" y="7" width="20" height="12" rx="5"/><path d="M7 12h4"/><path d="M9 10v4"/><path d="M16 12h.01"/><path d="M18 14h.01"/>',
			'sun'           => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="M4.9 4.9l1.4 1.4"/><path d="M17.7 17.7l1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="M4.9 19.1l1.4-1.4"/><path d="M17.7 6.3l1.4-1.4"/>',
			'award'         => '<circle cx="12" cy="8" r="5"/><path d="M8.2 12.3L7 22l5-3 5 3-1.2-9.7"/>',
			'globe'         => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/>',
			'wrench'        => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.8 2.8-3-3 2.8-2.8z"/>',
			'truck'         => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
			'check'         => '<path d="M20 6L9 17l-5-5"/>',
			'users'         => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
			'user'          => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
			'briefcase'     => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
			'handshake'     => '<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
			'headset'       => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3z"/><path d="M3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
			'service'       => '<path d="M3 20h18"/><path d="M5 20a7 7 0 0 1 14 0"/><path d="M12 13V9"/><circle cx="12" cy="7" r="2"/>',
			'mail'          => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/>',
			'phone'         => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
			'building'      => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>',
			'calendar'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
			'file-check'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/>',
			'chart'         => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
			'package'       => '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M3 11h18"/><path d="M9 7V4h6v3"/>',
			'clock'         => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'badge-check'   => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/><path d="M9.5 9l1.8 1.8L15 7.5"/>',
			'leaf'          => '<path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z"/><path d="M4 20c3-3 6-6 12-8"/>',
			'map-pin'       => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
			'voltage'       => '<rect x="2" y="7" width="18" height="10" rx="2"/><path d="M22 11v2"/><path d="M11 9l-3 5h3l-1 4 4-6h-3l1-3z"/>',
			'energy'        => '<path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8z"/>',
			'battery-charging' => '<path d="M15 7h1a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2h-2"/><path d="M6 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h1"/><path d="m11 7-3 5h4l-3 5"/><path d="M22 11v2"/>',
			'temperature'   => '<path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0z"/>',
			'gauge'         => '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
			'computer'      => '<rect x="2" y="4" width="20" height="14" rx="2"/><path d="M2 20h20"/>',
			'chemistry'     => '<circle cx="12" cy="12" r="2"/><circle cx="5" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="M7 7l3 3"/><path d="M17 7l-3 3"/><path d="M7 17l3-3"/><path d="M17 17l-3-3"/>',
			'experiment'    => '<path d="M14.5 2v17.5a2.5 2.5 0 0 1-5 0V2"/><path d="M8.5 2h8"/><path d="M14.5 16h-5"/>',
			'scientist'     => '<circle cx="9" cy="7" r="3.5"/><path d="M2 21v-1a7 7 0 0 1 13-3.5"/><path d="M15 12h5"/><path d="M16.5 12v4l-2 4h7l-2-4v-4"/>',
			'server'        => '<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/>',
		);
	}

	/**
	 * 可选图标清单（后台选择器用）。
	 *
	 * @return array<string,string> 图标键 => 显示名。
	 */
	public static function groups(): array {
		return array(
			'business' => array(
				'label' => __( 'Business & Service', 'gm-product-core' ),
				'icons' => array(
					'users'      => __( 'Users', 'gm-product-core' ),
					'user'       => __( 'User', 'gm-product-core' ),
					'briefcase'  => __( 'Briefcase', 'gm-product-core' ),
					'handshake'  => __( 'Handshake', 'gm-product-core' ),
					'headset'    => __( 'Headset', 'gm-product-core' ),
					'service'    => __( 'Service', 'gm-product-core' ),
					'mail'       => __( 'Mail', 'gm-product-core' ),
					'phone'      => __( 'Phone', 'gm-product-core' ),
					'building'   => __( 'Building', 'gm-product-core' ),
					'calendar'   => __( 'Calendar', 'gm-product-core' ),
					'file-check' => __( 'File Check', 'gm-product-core' ),
					'chart'      => __( 'Chart', 'gm-product-core' ),
					'truck'      => __( 'Truck', 'gm-product-core' ),
					'package'    => __( 'Package', 'gm-product-core' ),
					'clock'      => __( 'Clock', 'gm-product-core' ),
					'map-pin'    => __( 'Map Pin', 'gm-product-core' ),
				),
			),
			'battery' => array(
				'label' => __( 'Battery & Applications', 'gm-product-core' ),
				'icons' => array(
					'battery'          => __( 'Battery', 'gm-product-core' ),
					'zap'              => __( 'Zap', 'gm-product-core' ),
					'voltage'          => __( 'Voltage', 'gm-product-core' ),
					'energy'           => __( 'Energy', 'gm-product-core' ),
					'battery-charging' => __( 'Charging', 'gm-product-core' ),
					'temperature'      => __( 'Temperature', 'gm-product-core' ),
					'gauge'            => __( 'Gauge', 'gm-product-core' ),
					'watch'            => __( 'Watch', 'gm-product-core' ),
					'medical'          => __( 'Medical', 'gm-product-core' ),
					'home'             => __( 'Home', 'gm-product-core' ),
					'security'         => __( 'Security', 'gm-product-core' ),
					'gamepad'          => __( 'Gamepad', 'gm-product-core' ),
					'sun'              => __( 'Sun', 'gm-product-core' ),
				),
			),
			'rnd'     => array(
				'label' => __( 'R&D & Manufacturing', 'gm-product-core' ),
				'icons' => array(
					'factory'       => __( 'Factory', 'gm-product-core' ),
					'boxes'         => __( 'Boxes', 'gm-product-core' ),
					'settings'      => __( 'Settings', 'gm-product-core' ),
					'flask-conical' => __( 'Flask', 'gm-product-core' ),
					'chemistry'     => __( 'Chemistry', 'gm-product-core' ),
					'experiment'    => __( 'Experiment', 'gm-product-core' ),
					'microscope'    => __( 'Microscope', 'gm-product-core' ),
					'scientist'     => __( 'Scientist', 'gm-product-core' ),
					'computer'      => __( 'Computer', 'gm-product-core' ),
					'server'        => __( 'Server', 'gm-product-core' ),
					'shield-check'  => __( 'Shield Check', 'gm-product-core' ),
					'badge-check'   => __( 'Badge Check', 'gm-product-core' ),
					'award'         => __( 'Award', 'gm-product-core' ),
					'wrench'        => __( 'Wrench', 'gm-product-core' ),
					'leaf'          => __( 'Leaf', 'gm-product-core' ),
				),
			),
			'general' => array(
				'label' => __( 'General', 'gm-product-core' ),
				'icons' => array(
					'check'     => __( 'Check', 'gm-product-core' ),
					'globe'     => __( 'Globe', 'gm-product-core' ),
					'lightbulb' => __( 'Lightbulb', 'gm-product-core' ),
				),
			),
		);
	}

	/**
	 * 可选图标清单（扁平，按分组顺序汇总）。
	 *
	 * @return array<string,string> 图标键 => 显示名。
	 */
	public static function choices(): array {
		$choices = array();

		foreach ( self::groups() as $group ) {
			foreach ( (array) ( $group['icons'] ?? array() ) as $key => $label ) {
				$choices[ $key ] = $label;
			}
		}

		return $choices;
	}

	/**
	 * 是否为「文字图标」输入：最多两个字符，且含非 ASCII 字符。
	 *
	 * 纯 ASCII 的 1–2 个字符（例如误填的 ab）仍按未知键处理，避免把拼写错误显示出来。
	 *
	 * @param string $value 原始输入。
	 */
	public static function is_text_icon( string $value ): bool {
		$value = trim( $value );

		if ( '' === $value ) {
			return false;
		}

		// 按字符数判断（不依赖 mbstring，环境里不一定启用）。
		if ( 1 !== preg_match( '/^.{1,2}$/us', $value ) ) {
			return false;
		}

		return 1 === preg_match( '/[^\x20-\x7E]/u', $value );
	}

	/**
	 * 输出图标。
	 *
	 * @param string $key 图标键。
	 */
	public static function svg( string $key ): string {
		$raw   = trim( $key );
		$key   = sanitize_key( $raw );
		$paths = self::paths();

		if ( isset( $paths[ $key ] ) ) {
			return '<svg class="gm-home-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $key ] . '</svg>';
		}

		// 运营直接填了单个字符（例如 ★ / ▦ / ⚡）时保留它，避免所有图标都被吃掉。
		if ( self::is_text_icon( $raw ) ) {
			return '<span class="gm-home-icon gm-home-icon--text" aria-hidden="true">' . esc_html( $raw ) . '</span>';
		}

		return '<svg class="gm-home-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths['battery'] . '</svg>';
	}

	/**
	 * 根据 Application 标题推断一个兜底图标。
	 *
	 * @param string $title 标题。
	 */
	public static function for_application( string $title ): string {
		$title = strtolower( $title );

		$map = array(
			'watch'      => 'watch',
			'wearable'   => 'watch',
			'medical'    => 'medical',
			'health'     => 'medical',
			'security'   => 'security',
			'alarm'      => 'security',
			'home'       => 'home',
			'house'      => 'home',
			'industrial' => 'settings',
			'instrument' => 'settings',
			'remote'     => 'gamepad',
			'toy'        => 'gamepad',
			'game'       => 'gamepad',
			'light'      => 'lightbulb',
			'power'      => 'zap',
			'energy'     => 'zap',
			'car'        => 'truck',
			'vehicle'    => 'truck',
		);

		foreach ( $map as $needle => $icon ) {
			if ( str_contains( $title, $needle ) ) {
				return $icon;
			}
		}

		return 'battery';
	}

	/**
	 * 证书图标的缩写（无图标附件时使用）。
	 *
	 * @param string $title 证书名称。
	 */
	public static function abbreviation( string $title ): string {
		$title = trim( wp_strip_all_tags( $title ) );

		if ( '' === $title ) {
			return '?';
		}

		$parts = preg_split( '/\s+/', $title ) ?: array( $title );
		$first = (string) ( $parts[0] ?? $title );

		if ( strlen( $first ) <= 4 ) {
			return strtoupper( $first );
		}

		return strtoupper( function_exists( 'mb_substr' ) ? mb_substr( $first, 0, 4 ) : substr( $first, 0, 4 ) );
	}
}
