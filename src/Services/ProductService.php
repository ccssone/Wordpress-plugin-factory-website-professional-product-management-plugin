<?php
/**
 * 产品业务层。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Fields\FieldDefinitionManager;
use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Repositories\ProductRepository;
use GMProductCore\Security\Sanitizer;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 产品保存的**唯一业务入口**。
 *
 * 后台 Metabox、REST Controller、WP-CLI 都必须调用本类，不许各自写一套保存逻辑。
 * （《插件代码结构与模块开发规范》§7.1）
 *
 * 顺序很重要：先校验 Product Type（可能要管理员确认），再校验动态参数，
 * 全部通过后才落库；避免"参数存了一半、类型没改"的中间态。
 */
final class ProductService {

	/**
	 * 产品仓储。
	 */
	private ProductRepository $products;

	/**
	 * 动态参数服务。
	 */
	private DynamicFieldService $fields;

	/**
	 * 关系服务。
	 */
	private RelationsService $relations;

	/**
	 * 类型服务。
	 */
	private ProductTypeService $types;

	/**
	 * 规格书服务。
	 */
	private DatasheetService $datasheets;

	/**
	 * 构造。
	 *
	 * @param ProductRepository|null   $products   产品仓储。
	 * @param DynamicFieldService|null $fields     动态参数。
	 * @param RelationsService|null    $relations  关系。
	 * @param ProductTypeService|null  $types      类型。
	 * @param DatasheetService|null    $datasheets 规格书。
	 */
	public function __construct(
		?ProductRepository $products = null,
		?DynamicFieldService $fields = null,
		?RelationsService $relations = null,
		?ProductTypeService $types = null,
		?DatasheetService $datasheets = null
	) {
		$this->products   = $products ?? new ProductRepository();
		$this->fields     = $fields ?? new DynamicFieldService();
		$this->relations  = $relations ?? new RelationsService();
		$this->types      = $types ?? new ProductTypeService();
		$this->datasheets = $datasheets ?? new DatasheetService();
	}

	/**
	 * 保存产品。
	 *
	 * @param int                 $product_id 产品 ID。
	 * @param array<string,mixed> $data       见下方结构说明。
	 * @return true|\WP_Error
	 *
	 * $data 结构：
	 *   model, type, price, currency, price_visible,
	 *   features[], gallery_ids[], field_values[], cta[],
	 *   seo[title,description,canonical,robots[]],
	 *   datasheets[][attachment_id,title,version,language,status],
	 *   relations[certificate[],application[],service[],faq[]],
	 *   type_confirmed (bool)
	 */
	public function save( int $product_id, array $data ) {
		$product = $this->products->find( $product_id );

		if ( null === $product ) {
			return new \WP_Error( 'product_not_found', __( '产品不存在或不是产品类型。', 'gm-product-core' ) );
		}

		// ── 1. Product Type（可能需要确认）─────────────────
		$current_type = $this->types->current_type( $product_id );
		$new_type     = isset( $data['type'] ) ? Sanitizer::type_key( (string) $data['type'] ) : $current_type;

		if ( '' === $new_type ) {
			return new \WP_Error( 'missing_product_type', __( '必须选择 Product Type。', 'gm-product-core' ) );
		}

		if ( $new_type !== $current_type ) {
			$preview = $this->types->preview_switch( $product_id, $new_type );

			if ( is_wp_error( $preview ) ) {
				return $preview;
			}

			$confirmed = ! empty( $data['type_confirmed'] );

			if ( ! empty( $preview['requires_confirmation'] ) && ! $confirmed ) {
				return new \WP_Error(
					'confirmation_required',
					__( '切换 Product Type 会使部分已填参数不再显示，请确认后再保存。', 'gm-product-core' ),
					$preview
				);
			}
		}

		// ── 2. 动态参数校验（先校验后落库）─────────────────
		$field_values = is_array( $data['field_values'] ?? null ) ? $data['field_values'] : array();
		$errors       = $this->fields->validate_field_values( $new_type, $field_values );

		if ( $errors ) {
			return new \WP_Error(
				'field_validation_failed',
				__( '动态参数校验未通过。', 'gm-product-core' ),
				$errors
			);
		}

		// ── 3. 标量字段 ────────────────────────────────────
		if ( array_key_exists( 'product_key', $data ) ) {
			$this->products->save_meta(
				$product_id,
				'_gm_product_key',
				mb_substr( Sanitizer::text( (string) $data['product_key'] ), 0, 120 )
			);
		}

		if ( array_key_exists( 'model', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_model', Sanitizer::text( $data['model'] ) );
		}

		if ( array_key_exists( 'price', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_price', Sanitizer::price( $data['price'] ) );
		}

		if ( array_key_exists( 'currency', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_currency', Sanitizer::currency( $data['currency'] ) );
		}

		if ( array_key_exists( 'price_visible', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_price_visible', Sanitizer::bool( $data['price_visible'] ) );
		}

		if ( array_key_exists( 'features', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_features', Sanitizer::string_list( (array) $data['features'] ) );
		}

		if ( array_key_exists( 'gallery_ids', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_gallery_ids', Sanitizer::id_list( (array) $data['gallery_ids'] ) );
		}

		if ( array_key_exists( 'cta', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_product_cta_config', Sanitizer::cta_config( (array) $data['cta'] ) );
		}

		// ── 4. SEO ─────────────────────────────────────────
		if ( isset( $data['seo'] ) && is_array( $data['seo'] ) ) {
			$seo = $data['seo'];

			$this->products->save_meta( $product_id, '_gm_seo_title', Sanitizer::text( $seo['title'] ?? '' ) );
			$this->products->save_meta( $product_id, '_gm_seo_description', Sanitizer::textarea( $seo['description'] ?? '' ) );
			$this->products->save_meta( $product_id, '_gm_seo_canonical', Sanitizer::url( $seo['canonical'] ?? '' ) );
			$this->products->save_meta( $product_id, '_gm_seo_robots', Sanitizer::seo_robots( $seo['robots'] ?? array() ) );
		}

		// ── 5. 语言（自管，D3）─────────────────────────────
		if ( array_key_exists( 'language', $data ) ) {
			$this->products->save_meta( $product_id, '_gm_language', Sanitizer::language( (string) $data['language'] ) );
		}

		// ── 6. 动态参数值 ──────────────────────────────────
		// 显式传 $new_type：新建产品首次保存时 _gm_product_type 尚未落库。
		$this->fields->save_field_values( $product_id, $field_values, $new_type );

		// ── 7. 规格书 ──────────────────────────────────────
		if ( array_key_exists( 'datasheets', $data ) && is_array( $data['datasheets'] ) ) {
			$this->datasheets->save_for_product( $product_id, $data['datasheets'] );
		}

		// ── 8. 关联内容 ────────────────────────────────────
		if ( isset( $data['relations'] ) && is_array( $data['relations'] ) ) {
			foreach ( array( 'certificate', 'application', 'service', 'faq' ) as $relation_type ) {
				if ( ! array_key_exists( $relation_type, $data['relations'] ) ) {
					continue;
				}

				$this->sync_relations( $product_id, $relation_type, (array) $data['relations'][ $relation_type ] );
			}
		}

		// ── 9. 最后写类型（前面的校验都过了才动它）────────
		if ( $new_type !== $current_type ) {
			$result = $this->types->switch_type( $product_id, $new_type, true );

			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		Logger::info(
			'产品已保存',
			array(
				'product_id' => $product_id,
				'type'       => $new_type,
			)
		);

		/**
		 * 产品保存完成。
		 *
		 * @param int   $product_id 产品 ID。
		 * @param array $data       提交数据。
		 */
		do_action( 'gm_product_saved', $product_id, $data );

		return true;
	}

	/**
	 * 读取产品的完整后台数据（供 Metabox 回填与 REST 输出）。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<string,mixed>
	 */
	public function get_form_data( int $product_id ): array {
		$relations = array();

		foreach ( array( 'certificate', 'application', 'service', 'faq' ) as $type ) {
			$relations[ $type ] = array_map(
				static fn( $relation ) => (int) $relation['target_id'],
				$this->relations->get_relations( $product_id, $type )
			);
		}

		return array(
			'model'         => $this->products->model( $product_id ),
			'product_key'   => (string) $this->products->get_meta( $product_id, '_gm_product_key', '' ),
			'type'          => $this->types->current_type( $product_id ),
			'price'         => $this->products->price( $product_id ),
			'features'      => $this->products->features( $product_id ),
			'gallery_ids'   => $this->products->gallery_ids( $product_id ),
			'field_values'  => $this->fields->get_field_values( $product_id ),
			'cta'           => Sanitizer::cta_config( (array) $this->products->get_meta( $product_id, '_gm_product_cta_config', array() ) ),
			'datasheets'    => $this->datasheets->get_for_product( $product_id ),
			'relations'     => $relations,
			'language'      => (string) $this->products->get_meta( $product_id, '_gm_language', '' ),
			'seo'           => array(
				'title'       => (string) $this->products->get_meta( $product_id, '_gm_seo_title', '' ),
				'description' => (string) $this->products->get_meta( $product_id, '_gm_seo_description', '' ),
				'canonical'   => (string) $this->products->get_meta( $product_id, '_gm_seo_canonical', '' ),
				'robots'      => Sanitizer::seo_robots( (array) $this->products->get_meta( $product_id, '_gm_seo_robots', array() ) ),
			),
		);
	}

	/**
	 * 同步某类型的手动关联（提交为准）。
	 *
	 * @param int    $product_id    产品 ID。
	 * @param string $relation_type 关系类型。
	 * @param int[]  $submitted_ids 提交的目标 ID。
	 */
	private function sync_relations( int $product_id, string $relation_type, array $submitted_ids ): void {
		$submitted = Sanitizer::id_list( $submitted_ids );

		$current = array_map(
			static fn( $relation ) => (int) $relation['target_id'],
			$this->relations->get_relations( $product_id, $relation_type )
		);

		foreach ( array_diff( $current, $submitted ) as $target_id ) {
			$this->relations->remove_relation( $product_id, (int) $target_id, $relation_type );
		}

		foreach ( array_diff( $submitted, $current ) as $target_id ) {
			$this->relations->add_relation( $product_id, (int) $target_id, $relation_type );
		}

		$this->relations->sync_relation_order( $product_id, $relation_type, $submitted );
	}

	/**
	 * 该产品可选的字段定义（按模板顺序）。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<string,array<string,mixed>>
	 */
	public function get_editable_fields( int $product_id ): array {
		$type_key = $this->types->current_type( $product_id );

		if ( '' === $type_key ) {
			return array();
		}

		return $this->fields->get_fields_by_type( $type_key );
	}

	/**
	 * 后台下拉用的类型列表。
	 *
	 * @param string $current_type 当前类型（即使已停用也要能显示）。
	 * @return array<string,array<string,mixed>>
	 */
	public function get_type_choices( string $current_type = '' ): array {
		$choices = ProductTypeRegistry::active();

		if ( '' !== $current_type && ! isset( $choices[ $current_type ] ) && ProductTypeRegistry::exists( $current_type ) ) {
			$choices[ $current_type ] = ProductTypeRegistry::get( $current_type );
		}

		return $choices;
	}

	/**
	 * 字段定义全量（供类型切换提示用）。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_all_field_definitions(): array {
		return FieldDefinitionManager::all();
	}
}
