<?php
/**
 * 内容 → 表单关联。
 *
 * 关联值存放在内容自己的 Meta 中（文章 meta / term meta / Product Type option），
 * 空值表示回退到「标准表单」，因此存量内容无需任何数据迁移即可立即接入。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Services;

use GMProductCore\Inquiry\Repositories\FormRepository;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 表单关联解析。
 */
final class AssociationService {

	/**
	 * 文章 / 分类项的 Meta Key。
	 */
	public const META_KEY = '_gm_inquiry_form_id';

	/**
	 * 关联生效：表单必须存在且已发布，否则回退。
	 *
	 * @param int $form_id 候选表单 ID。
	 */
	public static function effective( int $form_id ): int {
		$repo = new FormRepository();

		if ( $form_id > 0 ) {
			$form = $repo->find( $form_id );

			if ( is_array( $form ) && 'published' === (string) $form['status'] && $form['fields'] ) {
				return (int) $form['id'];
			}
		}

		$default = Settings::default_form_id();
		$form    = $default > 0 ? $repo->find( $default ) : null;

		if ( is_array( $form ) && 'published' === (string) $form['status'] && $form['fields'] ) {
			return (int) $form['id'];
		}

		return FormService::ensure_standard_form();
	}

	/**
	 * 文章关联。
	 *
	 * @param int $post_id 文章 ID。
	 */
	public static function get_for_post( int $post_id ): int {
		return max( 0, (int) get_post_meta( $post_id, self::META_KEY, true ) );
	}

	/**
	 * 保存文章关联。
	 *
	 * @param int $post_id 文章 ID。
	 * @param int $form_id 表单 ID（0 = 继承标准表单）。
	 */
	public static function set_for_post( int $post_id, int $form_id ): void {
		if ( $form_id > 0 ) {
			update_post_meta( $post_id, self::META_KEY, $form_id );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	/**
	 * 分类项关联（产品分组）。
	 *
	 * @param int $term_id 分类项 ID。
	 */
	public static function get_for_term( int $term_id ): int {
		return max( 0, (int) get_term_meta( $term_id, self::META_KEY, true ) );
	}

	/**
	 * 保存分类项关联。
	 *
	 * @param int $term_id 分类项 ID。
	 * @param int $form_id 表单 ID。
	 */
	public static function set_for_term( int $term_id, int $form_id ): void {
		if ( $form_id > 0 ) {
			update_term_meta( $term_id, self::META_KEY, $form_id );
		} else {
			delete_term_meta( $term_id, self::META_KEY );
		}
	}

	/**
	 * Product Type 关联。
	 *
	 * @param string $type_key 类型 Key。
	 */
	public static function get_for_type( string $type_key ): int {
		return (int) ( Settings::type_forms()[ $type_key ] ?? 0 );
	}

	/**
	 * 保存 Product Type 关联。
	 *
	 * @param string $type_key 类型 Key。
	 * @param int    $form_id  表单 ID。
	 */
	public static function set_for_type( string $type_key, int $form_id ): void {
		Settings::set_type_form( $type_key, $form_id );
	}

	/**
	 * 当前请求对应的关联表单（未经回退）。
	 */
	public static function resolve_current(): int {
		if ( is_singular( array( 'gm_product', 'gm_certificate', 'gm_application', 'gm_service', 'gm_faq' ) ) ) {
			return self::get_for_post( (int) get_queried_object_id() );
		}

		if ( is_tax( 'gm_product_group' ) ) {
			$term = get_queried_object();

			return $term instanceof \WP_Term ? self::get_for_term( (int) $term->term_id ) : 0;
		}

		$type_key = (string) get_query_var( 'gm_product_type' );

		if ( '' !== $type_key ) {
			return self::get_for_type( $type_key );
		}

		return 0;
	}

	/**
	 * 当前请求最终使用的表单 ID。
	 */
	public static function resolve_current_effective(): int {
		return self::effective( self::resolve_current() );
	}

	/**
	 * 关联编辑器选项。
	 *
	 * @return array<int,string>
	 */
	public static function form_options(): array {
		return FormService::choices( true );
	}
}
