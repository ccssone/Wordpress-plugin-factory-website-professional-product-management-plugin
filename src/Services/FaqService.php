<?php
/**
 * FAQ 业务层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * FAQ 的保存与读取。
 *
 * 与 Certificate 同构：既可按 Product Type 动态匹配，也可手动关联产品；
 * 都不关联时作为**通用 FAQ** 独立存在（后台与前端都要能看到这一类）。
 */
final class FaqService extends AbstractContentService {

	/**
	 * post type。
	 */
	protected function post_type(): string {
		return 'gm_faq';
	}

	/**
	 * 关系类型。
	 */
	protected function relation_type(): string {
		return 'faq';
	}

	/**
	 * 允许的字段键。
	 *
	 * @return string[]
	 */
	protected function allowed_keys(): array {
		return array( 'type_targets', 'group_targets', 'sort_order' );
	}

	/**
	 * 落库。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_fields( int $post_id, array $data ): void {
		if ( array_key_exists( 'type_targets', $data ) ) {
			$this->save_scalar( $post_id, '_gm_faq_type_targets', Sanitizer::type_key_list( (array) $data['type_targets'] ) );

			// 同上：类型目标变化会影响所有产品页的 FAQ 匹配结果。
			( new RelationsService() )->clear_cache();
		}

		// sort_order 由 AbstractContentService 统一落库（_gm_<content>_sort_order）。

		// 关联产品分组（用于分组归档页 / 运营归类）。
		if ( array_key_exists( 'group_targets', $data ) ) {
			$this->save_scalar( $post_id, '_gm_faq_group_targets', Sanitizer::id_list( (array) $data['group_targets'] ) );
		}
	}

	/**
	 * 后台表单数据。
	 *
	 * @param int $post_id FAQ ID。
	 * @return array<string,mixed>
	 */
	public function get_form_data( int $post_id ): array {
		$relations = new RelationsService();

		// 空 Meta 读出来是 ''，(array) 之后会变成 ['']——必须过滤，否则"通用 FAQ"永远判不出来。
		$type_targets = array_values(
			array_filter(
				array_map( 'strval', (array) get_post_meta( $post_id, '_gm_faq_type_targets', true ) )
			)
		);
		$affected     = $relations->get_affected_products( $post_id, 'faq' );

		$group_targets = array_values(
			array_filter(
				array_map( 'absint', (array) get_post_meta( $post_id, '_gm_faq_group_targets', true ) )
			)
		);

		return array_merge(
			$this->get_common_form_data( $post_id ),
			array(
				'type_targets'  => $type_targets,
				'group_targets' => $group_targets,
				'affected'      => $affected,
				'is_generic'    => empty( $type_targets ) && empty( $affected ),
			)
		);
	}
}
