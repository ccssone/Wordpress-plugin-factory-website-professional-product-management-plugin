<?php
/**
 * 数据清洗。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Meta 值的统一清洗器。
 *
 * 所有 `register_*_meta()` 的 sanitize_callback 都必须指向这里的方法，
 * 保证「不管从后台表单、REST 还是 WP-CLI 进来」清洗规则完全一致。
 *
 * 约定：外部传入可能是字符串（REST / 表单），一律先做类型兜底再判断，绝不假设类型。
 */
final class Sanitizer {

	/**
	 * 清洗器名称 => callable 映射。
	 *
	 * @return array<string,callable>
	 */
	public static function map(): array {
		return array(
			'text'            => array( self::class, 'text' ),
			'textarea'        => array( self::class, 'textarea' ),
			'url'             => array( self::class, 'url' ),
			'int'             => array( self::class, 'int' ),
			'id'              => array( self::class, 'id' ),
			'id_list'         => array( self::class, 'id_list' ),
			'string_list'     => array( self::class, 'string_list' ),
			'bool'            => array( self::class, 'bool' ),
			'price'           => array( self::class, 'price' ),
			'currency'        => array( self::class, 'currency' ),
			'date'            => array( self::class, 'date' ),
			'language'        => array( self::class, 'language' ),
			'type_key'        => array( self::class, 'type_key' ),
			'type_key_list'   => array( self::class, 'type_key_list' ),
			'field_values'    => array( self::class, 'field_values' ),
			'relations'       => array( self::class, 'relations' ),
			'cta_config'      => array( self::class, 'cta_config' ),
			'seo_robots'      => array( self::class, 'seo_robots' ),
			'service_items'   => array( self::class, 'service_items' ),
			'external_links'  => array( self::class, 'external_links' ),
		);
	}

	/**
	 * 取一个清洗器；未知名称退化为 text 并记日志。
	 *
	 * @param string $name 名称。
	 */
	public static function get( string $name ): callable {
		$map = self::map();

		if ( isset( $map[ $name ] ) ) {
			return $map[ $name ];
		}

		\GMProductCore\Support\Logger::warning( '未知的清洗器，已退化为 text', array( 'sanitizer' => $name ) );

		return $map['text'];
	}

	// ── 基础标量 ─────────────────────────────────────────

	/**
	 * 单行文本。
	 *
	 * @param mixed $value 值。
	 */
	public static function text( mixed $value ): string {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}

		return sanitize_text_field( (string) $value );
	}

	/**
	 * 截断到指定字符数（按字符而非字节，缺 mbstring 时退化）。
	 *
	 * @param string $text  文本。
	 * @param int    $limit 上限。
	 */
	public static function clip( string $text, int $limit ): string {
		if ( $limit <= 0 || '' === $text ) {
			return $text;
		}

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $limit, 'UTF-8' );
		}

		return substr( $text, 0, $limit );
	}

	/**
	 * 多行文本（保留换行，去掉标签）。
	 *
	 * @param mixed $value 值。
	 */
	public static function textarea( mixed $value ): string {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}

		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * URL（只允许 http/https/相对路径）。
	 *
	 * @param mixed $value 值。
	 */
	public static function url( mixed $value ): string {
		$raw = self::text( $value );

		if ( '' === $raw ) {
			return '';
		}

		$raw = esc_url_raw( $raw, array( 'http', 'https' ) );

		return $raw;
	}

	/**
	 * 整数。
	 *
	 * @param mixed $value 值。
	 */
	public static function int( mixed $value ): int {
		return (int) $value;
	}

	/**
	 * 附件 / 文章 ID（正整数，0 表示未选）。
	 *
	 * 负数一律归零而不是取绝对值：`absint(-5)` 会变成 5，
	 * 等于把一个非法输入悄悄变成另一个合法 ID —— 那比直接丢弃更危险。
	 *
	 * @param mixed $value 值。
	 */
	public static function id( mixed $value ): int {
		$id = is_scalar( $value ) ? (int) $value : 0;

		return $id > 0 ? $id : 0;
	}

	/**
	 * 布尔值。接受 true/false/1/0/'true'/'1'/'yes'/'on'。
	 *
	 * @param mixed $value 值。
	 */
	public static function bool( mixed $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			return in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return (bool) $value;
	}

	/**
	 * 日期 Y-m-d。非法值返回空字符串（不返回今天，避免静默改数据）。
	 *
	 * @param mixed $value 值。
	 */
	public static function date( mixed $value ): string {
		$raw = self::text( $value );

		if ( '' === $raw ) {
			return '';
		}

		$ts = strtotime( $raw );

		if ( false === $ts ) {
			return '';
		}

		return gmdate( 'Y-m-d', $ts );
	}

	/**
	 * 参考价格：非负十进制字符串。
	 *
	 * @param mixed $value 值。
	 */
	public static function price( mixed $value ): string {
		$raw = self::text( $value );

		if ( '' === $raw ) {
			return '';
		}

		$raw = str_replace( array( ',', ' ' ), '', $raw );

		if ( ! is_numeric( $raw ) || (float) $raw < 0 ) {
			return '';
		}

		return (string) round( (float) $raw, 4 );
	}

	/**
	 * ISO 4217 货币代码（三位大写字母）。
	 *
	 * @param mixed $value 值。
	 */
	public static function currency( mixed $value ): string {
		$raw = strtoupper( self::text( $value ) );

		return preg_match( '/^[A-Z]{3}$/', $raw ) ? $raw : '';
	}

	/**
	 * 语言标识：en / zh-CN / pt-BR 之类。
	 *
	 * @param mixed $value 值。
	 */
	public static function language( mixed $value ): string {
		$raw = self::text( $value );

		if ( '' === $raw ) {
			return '';
		}

		return preg_match( '/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/', $raw ) ? $raw : '';
	}

	/**
	 * Product Type Key：小写字母、数字、下划线。
	 *
	 * @param mixed $value 值。
	 */
	public static function type_key( mixed $value ): string {
		$raw = strtolower( self::text( $value ) );

		return preg_match( '/^[a-z0-9_]+$/', $raw ) ? $raw : '';
	}

	// ── 列表 ─────────────────────────────────────────────

	/**
	 * 正整数列表（去重、去 0、重排索引）。
	 *
	 * @param mixed $value 值。
	 * @return int[]
	 */
	public static function id_list( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array_map( array( self::class, 'id' ), $value );
		$ids = array_values( array_unique( array_filter( $ids ) ) );

		return $ids;
	}

	/**
	 * 文本列表（去空、重排索引，保留顺序与重复语义由调用方决定）。
	 *
	 * @param mixed $value 值。
	 * @return string[]
	 */
	public static function string_list( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $item ) {
			$text = self::text( $item );

			if ( '' !== $text ) {
				$out[] = $text;
			}
		}

		// 去重但保留首次出现的顺序。
		return array_values( array_unique( $out ) );
	}

	/**
	 * Product Type Key 列表。
	 *
	 * @param mixed $value 值。
	 * @return string[]
	 */
	public static function type_key_list( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $item ) {
			$key = self::type_key( $item );

			if ( '' !== $key ) {
				$out[] = $key;
			}
		}

		return array_values( array_unique( $out ) );
	}

	// ── 结构化 ───────────────────────────────────────────

	/**
	 * 动态参数值：{ field_key: { value, unit } }
	 *
	 * 只保留有值的项；field_key 必须符合命名规范。
	 *
	 * @param mixed $value 值。
	 * @return array<string,array{value:string,unit:string}>
	 */
	public static function field_values( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $key => $item ) {
			$field_key = self::type_key( $key );

			if ( '' === $field_key ) {
				continue;
			}

			$val  = '';
			$unit = '';

			if ( is_array( $item ) ) {
				$val  = self::clip( self::text( $item['value'] ?? '' ), 220 );
				$unit = self::text( $item['unit'] ?? '' );
			} elseif ( is_scalar( $item ) ) {
				$val = self::clip( self::text( $item ), 220 );
			}

			if ( '' === $val ) {
				continue;
			}

			$out[ $field_key ] = array(
				'value' => $val,
				'unit'  => $unit,
			);
		}

		return $out;
	}

	/**
	 * 关系记录：[{relation_type,target_id,source,sort_order,status}]
	 *
	 * @param mixed $value 值。
	 * @return array<int,array<string,mixed>>
	 */
	public static function relations( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$allowed_types   = array( 'certificate', 'application', 'service', 'faq', 'datasheet' );
		$allowed_sources = array( 'manual', 'product_type', 'system' );
		$allowed_status  = array( 'active', 'archived' );

		$out  = array();
		$seen = array();

		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$type = strtolower( self::text( $row['relation_type'] ?? '' ) );
			$tid  = self::id( $row['target_id'] ?? 0 );

			if ( ! in_array( $type, $allowed_types, true ) || $tid <= 0 ) {
				continue;
			}

			// 去重键：relation_type + target_id
			$dedupe = $type . ':' . $tid;

			if ( isset( $seen[ $dedupe ] ) ) {
				continue;
			}

			$seen[ $dedupe ] = true;

			$source = strtolower( self::text( $row['source'] ?? 'manual' ) );
			$status = strtolower( self::text( $row['status'] ?? 'active' ) );

			$out[] = array(
				'relation_type' => $type,
				'target_id'     => $tid,
				'source'        => in_array( $source, $allowed_sources, true ) ? $source : 'manual',
				'sort_order'    => self::int( $row['sort_order'] ?? 0 ),
				'status'        => in_array( $status, $allowed_status, true ) ? $status : 'active',
			);
		}

		return $out;
	}

	/**
	 * CTA 配置。
	 *
	 * @param mixed $value 值。
	 * @return array<string,array<string,mixed>>
	 */
	public static function cta_config( mixed $value ): array {
		$defaults = array(
			'datasheet'              => array( 'enabled' => true, 'label' => 'Download Datasheet', 'url' => '' ),
			'technical_consultation' => array( 'enabled' => true, 'label' => 'Online Technical Support', 'url' => '' ),
		);

		if ( ! is_array( $value ) ) {
			return $defaults;
		}

		$out = array();

		foreach ( $defaults as $key => $default ) {
			$row = is_array( $value[ $key ] ?? null ) ? $value[ $key ] : array();

			$out[ $key ] = array(
				'enabled' => array_key_exists( 'enabled', $row ) ? self::bool( $row['enabled'] ) : $default['enabled'],
				'label'   => '' !== self::text( $row['label'] ?? '' ) ? self::text( $row['label'] ) : $default['label'],
				'url'     => self::url( $row['url'] ?? '' ),
			);
		}

		return $out;
	}

	/**
	 * SEO Robots。
	 *
	 * @param mixed $value 值。
	 * @return array{index:bool,follow:bool}
	 */
	public static function seo_robots( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array(
				'index'  => true,
				'follow' => true,
			);
		}

		return array(
			'index'  => array_key_exists( 'index', $value ) ? self::bool( $value['index'] ) : true,
			'follow' => array_key_exists( 'follow', $value ) ? self::bool( $value['follow'] ) : true,
		);
	}

	/**
	 * 服务内容条目。
	 *
	 * @param mixed $value 值。
	 * @return array<int,array{label:string,sort_order:int}>
	 */
	public static function service_items( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $index => $row ) {
			$label = is_array( $row ) ? self::text( $row['label'] ?? '' ) : self::text( $row );

			if ( '' === $label ) {
				continue;
			}

			$out[] = array(
				'label'      => $label,
				'sort_order' => is_array( $row ) ? self::int( $row['sort_order'] ?? ( ( $index + 1 ) * 10 ) ) : ( ( $index + 1 ) * 10 ),
			);
		}

		return $out;
	}

	/**
	 * 外部对象关联（为未来 WooCommerce Integration 预留）。
	 *
	 * @param mixed $value 值。
	 * @return array<int,array<string,mixed>>
	 */
	public static function external_links( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$provider = self::type_key( $row['provider'] ?? '' );
			$object   = self::type_key( $row['object_type'] ?? '' );
			$ext_id   = self::id( $row['external_object_id'] ?? 0 );

			if ( '' === $provider || $ext_id <= 0 ) {
				continue;
			}

			$status = strtolower( self::text( $row['status'] ?? 'inactive' ) );

			$out[] = array(
				'provider'           => $provider,
				'object_type'        => $object,
				'external_object_id' => $ext_id,
				'status'             => in_array( $status, array( 'active', 'inactive' ), true ) ? $status : 'inactive',
			);
		}

		return $out;
	}
}
