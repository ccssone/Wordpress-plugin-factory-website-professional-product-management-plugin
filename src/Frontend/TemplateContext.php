<?php
/**
 * 前端模板上下文。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Frontend;

use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Repositories\ProductGroupRepository;
use GMProductCore\Security\Sanitizer;
use GMProductCore\Services\CertificateService;
use GMProductCore\Services\DatasheetService;
use GMProductCore\Services\DynamicFieldService;
use GMProductCore\Services\FaqService;
use GMProductCore\Services\ProductService;
use GMProductCore\Services\RelationsService;

defined( 'ABSPATH' ) || exit;

/**
 * 把「服务层数据」整理成模板能直接渲染的数组。
 *
 * 模板因此可以完全不做查询与判断：所有"有没有内容 / 要不要显示"的决定都在这里做完，
 * 模板只负责 `if ( empty( $gm['x'] ) ) return;` 加输出。
 *
 * 结构见 docs/CONTRACT.md §6。
 */
final class TemplateContext {

	/**
	 * 产品详情页上下文。
	 *
	 * @param \WP_Post $product 产品。
	 * @return array<string,mixed>
	 */
	public static function for_product( \WP_Post $product ): array {
		$product_id = (int) $product->ID;
		$products   = new ProductService();
		$fields     = new DynamicFieldService();
		$relations  = new RelationsService();

		$form     = $products->get_form_data( $product_id );
		$type_key = (string) $form['type'];

		$gallery = array();

		foreach ( $form['gallery_ids'] as $attachment_id ) {
			$url = self::attachment_url( (int) $attachment_id );

			if ( '' !== $url ) {
				$gallery[] = array(
					'id'  => (int) $attachment_id,
					'url' => $url,
					'alt' => self::attachment_alt( (int) $attachment_id, $product->post_title ),
				);
			}
		}

		$datasheets = array();

		foreach ( $form['datasheets'] as $row ) {
			if ( 'active' !== $row['status'] ) {
				continue;
			}

			$url = self::attachment_url( (int) $row['attachment_id'] );

			if ( '' === $url ) {
				continue;
			}

			$datasheets[] = array(
				'attachment_id' => (int) $row['attachment_id'],
				'title'         => (string) $row['title'],
				'version'       => (string) $row['version'],
				'language'      => (string) $row['language'],
				'url'           => $url,
			);
		}

		$cta = self::resolve_cta( $form['cta'], (bool) $datasheets );

		return array(
			'kind'         => 'product',
			'product'      => $product,
			'title'        => (string) $product->post_title,
			'short_desc'   => (string) $product->post_excerpt,
			'content'      => (string) $product->post_content,
			'model'        => (string) $form['model'],
			'product_key'  => (string) ( $form['product_key'] ?? '' ),
			'type_key'     => $type_key,
			'type_label'   => (string) ( ProductTypeRegistry::get( $type_key )['label'] ?? '' ),
			'type_link'    => '' !== $type_key ? \GMProductCore\Services\URLService::product_type_link( $type_key ) : '',
			'permalink'    => \GMProductCore\Services\URLService::link( $product ),
			'groups'       => self::terms( $product_id ),
			'gallery'      => $gallery,
			'price'        => $form['price'],
			'cta'          => $cta,
			'features'     => array_values( array_filter( array_map( 'strval', (array) $form['features'] ) ) ),
			'specs'        => $fields->get_frontend_specs( $product_id ),
			'datasheets'   => $datasheets,
			'certificates' => self::simple_list( $relations->get_effective_relations( $product_id, 'certificate' ), 'gm_certificate' ),
			'applications' => self::simple_list( $relations->get_effective_relations( $product_id, 'application' ), 'gm_application' ),
			'services'     => self::simple_list( $relations->get_effective_relations( $product_id, 'service' ), 'gm_service' ),
			'faqs'         => self::sort_faqs_by_type( self::simple_list( $relations->get_effective_relations( $product_id, 'faq' ), 'gm_faq' ), $type_key ),
			'faq_groups'   => self::faq_groups_by_type( self::simple_list( $relations->get_effective_relations( $product_id, 'faq' ), 'gm_faq' ), $type_key ),
			'related'      => self::related_products( $product ),
			'language'     => (string) $form['language'],
		);
	}

	/**
	 * 单个内容对象（证书 / 应用 / 服务 / FAQ）的上下文。
	 *
	 * @param \WP_Post $post 内容对象。
	 * @return array<string,mixed>
	 */
	public static function for_content( \WP_Post $post ): array {
		$post_id  = (int) $post->ID;
		$relations = new RelationsService();

		$relation_type = match ( $post->post_type ) {
			'gm_certificate' => 'certificate',
			'gm_application' => 'application',
			'gm_service'     => 'service',
			'gm_faq'         => 'faq',
			default          => '',
		};

		$short_desc = (string) $post->post_excerpt;

		// Applications / Services 优先用后台「摘要」字段，未填则回退 WordPress 摘要。
		$summary_meta = array(
			'gm_application' => '_gm_application_summary',
			'gm_service'     => '_gm_service_summary',
		);

		if ( isset( $summary_meta[ $post->post_type ] ) ) {
			$summary = trim( (string) get_post_meta( $post_id, $summary_meta[ $post->post_type ], true ) );

			if ( '' !== $summary ) {
				$short_desc = $summary;
			}
		}

		$context = array(
			'kind'        => 'content',
			'post_type'   => $post->post_type,
			'post'        => $post,
			'title'       => (string) $post->post_title,
			'short_desc'  => $short_desc,
			'content'     => (string) $post->post_content,
			'permalink'   => \GMProductCore\Services\URLService::link( $post ),
			'products'    => array(),
			'language'    => (string) get_post_meta( $post_id, '_gm_language', true ),
			'icon_url'    => '',
			'image_url'   => '',
			'pdf_url'     => '',
		);

		if ( '' !== $relation_type ) {
			$ids = $relations->get_related_products( $post_id, $relation_type );

			foreach ( $ids as $product_id ) {
				$product = get_post( (int) $product_id );

				if ( ! $product instanceof \WP_Post || 'gm_product' !== $product->post_type ) {
					continue;
				}

				$context['products'][] = array(
					'id'        => (int) $product->ID,
					'title'     => (string) $product->post_title,
					'permalink' => \GMProductCore\Services\URLService::link( $product ),
					'thumb_url' => self::thumbnail_url( $product ),
					'excerpt'   => (string) $product->post_excerpt,
				);
			}
		}

		switch ( $post->post_type ) {
			case 'gm_certificate':
				$service = new CertificateService();
				$form    = $service->get_form_data( $post_id );

				$context['icon_url']  = self::attachment_url( (int) $form['icon_id'] );
				$context['image_url'] = self::attachment_url( (int) $form['image_id'] );
				$context['pdf_url']   = self::attachment_url( (int) $form['pdf_id'] );
				$context['number']    = (string) $form['number'];
				$context['issuer']    = (string) $form['issuer'];
				// 有效期按文档要求**不**输出到前端，这里刻意不带出去。
				break;

			case 'gm_application':
				$form = ( new \GMProductCore\Services\ApplicationService() )->get_form_data( $post_id );

				$context['icon_url']      = self::attachment_url( (int) $form['icon_id'] );
				$context['battery_types'] = array_values( array_filter( array_map( 'strval', (array) $form['battery_types'] ) ) );
				$context['voltages']      = array_values( array_filter( array_map( 'strval', (array) $form['voltages'] ) ) );
				break;

			case 'gm_service':
				$form = ( new \GMProductCore\Services\ServiceService() )->get_form_data( $post_id );

				$context['icon_url'] = self::attachment_url( (int) $form['icon_id'] );
				$context['items']    = array_values(
					array_filter(
						array_map(
							static fn( $item ) => (string) ( $item['label'] ?? '' ),
							(array) $form['items']
						)
					)
				);
				break;

			case 'gm_faq':
				$form = ( new FaqService() )->get_form_data( $post_id );

				$context['short_answer'] = (string) $post->post_excerpt;
				$context['sort_order']   = (int) $form['sort_order'];
				break;
		}

		return $context;
	}

	/**
	 * 渲染后台编辑器内容，兼容经典编辑器与古腾堡区块。
	 *
	 * 使用 WordPress 标准的 `the_content` 过滤器：区块会被 do_blocks 展开，
	 * 短代码会执行，段落会按 wpautop 处理。这里不再二次 wp_kses_post，
	 * 因为那会剥掉管理员在 Custom HTML 区块中写入的 `<style>` 与
	 * `<script type="application/ld+json">`，导致编辑器正常、前台样式全丢。
	 * 内容在保存时已由 WordPress 按当前用户权限做过 KSES 过滤。
	 *
	 * @param string $content 原始 post_content。
	 * @return string 可直接输出的 HTML。
	 */
	public static function content_html( string $content ): string {
		if ( '' === trim( $content ) ) {
			return '';
		}

		return (string) apply_filters( 'the_content', $content );
	}

	/**
	 * 某个 Product Type 关联的 FAQ。
	 *
	 * 先按"_gm_faq_type_targets 命中该类型"取；没有再按"同名 FAQ 分类"取。
	 * （分类在新建类型时会自动创建，见 ProductTypeRegistry::create）
	 *
	 * @param string $type_key 类型 Key。
	 * @param string $label    类型名称。
	 * @return array<int,array<string,mixed>>
	 */
	private static function type_faqs( string $type_key, string $label ): array {
		$base = array(
			'post_type'      => 'gm_faq',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		);

		$posts = get_posts(
			array_merge(
				$base,
				array(
					'meta_query' => array(
						array(
							'key'     => '_gm_faq_type_targets',
							'value'   => '"' . $type_key . '"',
							'compare' => 'LIKE',
						),
					),
				)
			)
		);

		if ( ! $posts && '' !== $label ) {
			$term = get_term_by( 'name', $label, 'gm_faq_category' );

			if ( $term instanceof \WP_Term ) {
				$posts = get_posts(
					array_merge(
						$base,
						array(
							'tax_query' => array(
								array(
									'taxonomy' => 'gm_faq_category',
									'field'    => 'term_id',
									'terms'    => array( (int) $term->term_id ),
								),
							),
						)
					)
				);
			}
		}

		return self::cards( is_array( $posts ) ? $posts : array() );
	}

	/**
	 * FAQ 答案的渲染结果（供手风琴直接展开显示）。
	 *
	 * 优先用**正文富文本**（保留段落与格式），正文为空才回退摘要，
	 * 两者都有内容就不再输出 "Read more" 之类的跳转链接。
	 *
	 * @param array<string,mixed> $item FAQ 条目（cards()/simple_list() 的产物）。
	 */
	public static function faq_answer( array $item ): string {
		$content = trim( (string) ( $item['content'] ?? '' ) );

		if ( '' !== $content ) {
			return wp_kses_post( wpautop( strip_shortcodes( do_shortcode( $content ) ) ) );
		}

		$excerpt = trim( (string) ( $item['excerpt'] ?? '' ) );

		if ( '' !== $excerpt ) {
			return nl2br( esc_html( $excerpt ) );
		}

		return '';
	}

	/**
	 * 判断某个 FAQ 是否命中给定产品类型。
	 *
	 * @param array<string,mixed> $item     FAQ 条目。
	 * @param string              $type_key 产品类型 Key。
	 */
	private static function faq_hits_type( array $item, string $type_key ): bool {
		if ( '' === $type_key ) {
			return false;
		}

		$targets = (array) get_post_meta( (int) ( $item['id'] ?? 0 ), '_gm_faq_type_targets', true );

		return in_array( $type_key, array_map( 'strval', $targets ), true );
	}

	/**
	 * FAQ 排序：命中当前产品类型的排前面，其余按标题。
	 *
	 * @param array<int,array<string,mixed>> $items    FAQ 条目。
	 * @param string                         $type_key 产品类型 Key。
	 * @return array<int,array<string,mixed>>
	 */
	public static function sort_faqs_by_type( array $items, string $type_key ): array {
		usort(
			$items,
			static function ( $a, $b ) use ( $type_key ) {
				$ha = self::faq_hits_type( (array) $a, $type_key );
				$hb = self::faq_hits_type( (array) $b, $type_key );

				if ( $ha !== $hb ) {
					return $ha ? -1 : 1;
				}

				// 其次按后台设定的顺序（Order），最后才按标题。
				$oa = (int) ( $a['menu_order'] ?? 0 );
				$ob = (int) ( $b['menu_order'] ?? 0 );

				if ( $oa !== $ob ) {
					return $oa <=> $ob;
				}

				return strcasecmp( (string) ( $a['title'] ?? '' ), (string) ( $b['title'] ?? '' ) );
			}
		);

		return $items;
	}

	/**
	 * 按 FAQ 分类分组（组内同样「同类型优先」）。
	 *
	 * @param array<int,array<string,mixed>> $items    FAQ 条目。
	 * @param string                         $type_key 产品类型 Key。
	 * @return array<int,array<string,mixed>>
	 */
	public static function faq_groups_by_type( array $items, string $type_key ): array {
		$groups = array();

		foreach ( $items as $item ) {
			$terms = get_the_terms( (int) ( $item['id'] ?? 0 ), 'gm_faq_category' );
			$name  = ( is_array( $terms ) && $terms ) ? (string) $terms[0]->name : __( 'General', 'gm-product-core' );
			$key   = sanitize_title( $name );

			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'name'  => $name,
					'slug'  => $key,
					'hit'   => false,
					'items' => array(),
				);
			}

			if ( self::faq_hits_type( (array) $item, $type_key ) ) {
				$groups[ $key ]['hit'] = true;
			}

			$groups[ $key ]['items'][] = $item;
		}

		// 组内排序
		foreach ( $groups as $key => $group ) {
			$groups[ $key ]['items'] = self::sort_faqs_by_type( $group['items'], $type_key );
		}

		// 组间排序：包含命中类型的组优先，其次按名称
		$list = array_values( $groups );

		usort(
			$list,
			static function ( $a, $b ) {
				if ( $a['hit'] !== $b['hit'] ) {
					return $a['hit'] ? -1 : 1;
				}

				return strcasecmp( (string) $a['name'], (string) $b['name'] );
			}
		);

		return $list;
	}

	/**
	 * 把卡片列表按「类型」或「分组」分成楼层。
	 *
	 * 每层只在前台默认显示 $visible 个，其余输出到 DOM 但用 CSS 折叠（`.is-extra`），
	 * 这样既能保持版面干净，又不损失内链与收录。
	 *
	 * @param array<int,array<string,mixed>> $items   卡片列表。
	 * @param string                         $by      type|group。
	 * @param int                            $visible 每层默认显示数量。
	 * @return array<int,array<string,mixed>>
	 */
	public static function floors( array $items, string $by, int $visible = 15 ): array {
		$floors = array();

		foreach ( $items as $item ) {
			$id   = (int) ( $item['id'] ?? 0 );
			$name = '';
			$link = '';
			$sort = 0;

			if ( 'type' === $by ) {
				$key  = (string) get_post_meta( $id, '_gm_product_type', true );
				$type = '' !== $key ? ProductTypeRegistry::get( $key ) : null;

				$name = (string) ( $type['label'] ?? __( 'Other', 'gm-product-core' ) );
				$link = '' !== $key ? \GMProductCore\Services\URLService::product_type_link( $key ) : '';
				$sort = (int) ( $type['sort_order'] ?? 0 );
			} elseif ( 'certificate_group' === $by ) {
				$terms = get_the_terms( $id, 'gm_certificate_group' );

				if ( is_array( $terms ) && $terms ) {
					$name = (string) $terms[0]->name;
					$sort = (int) get_term_meta( (int) $terms[0]->term_id, '_gm_certificate_group_sort_order', true );
				} else {
					// 未分组证书单独一层，固定排在最后。
					$name = __( 'Other certifications', 'gm-product-core' );
					$sort = PHP_INT_MAX;
				}
			} else {
				$terms = get_the_terms( $id, 'gm_product_group' );

				if ( is_array( $terms ) && $terms ) {
					$name = (string) $terms[0]->name;
					$link = (string) get_term_link( $terms[0] );
					$sort = (int) get_term_meta( (int) $terms[0]->term_id, '_gm_group_sort_order', true );
				} else {
					$name = __( 'Other products', 'gm-product-core' );
					$sort = PHP_INT_MAX;
				}
			}

			$slug = sanitize_title( $name );

			if ( ! isset( $floors[ $slug ] ) ) {
				$floors[ $slug ] = array(
					'name'    => $name,
					'slug'    => $slug,
					'link'    => $link,
					'sort'    => $sort,
					'items'   => array(),
					'visible' => $visible,
				);
			}

			$floors[ $slug ]['items'][] = $item;
		}

		// 楼层顺序 = 分组 / 类型的排序字段（从低到高），同序按名称。
		uasort(
			$floors,
			static function ( $a, $b ) {
				if ( (int) $a['sort'] !== (int) $b['sort'] ) {
					return (int) $a['sort'] <=> (int) $b['sort'];
				}

				return strcasecmp( (string) $a['name'], (string) $b['name'] );
			}
		);

		foreach ( $floors as $slug => $floor ) {
			$floors[ $slug ]['has_more'] = count( $floor['items'] ) > $floor['visible'];
		}

		return array_values( $floors );
	}

	/**
	 * 认证归档楼层：电池类型目标自动成组 + 自定义 Certificate Groups。
	 *
	 * - 每张证书按 `_gm_certificate_type_targets` 自动进入对应电池类型组；
	 * - 同时保留 `gm_certificate_group` 自定义分组（可多选）；
	 * - 两者都没有的证书归入 “Other certifications”。
	 *
	 * @param array<int,array<string,mixed>> $items   认证卡片。
	 * @param int                            $visible 每层默认显示数量。
	 * @return array<int,array<string,mixed>>
	 */
	public static function certificate_floors( array $items, int $visible = 10 ): array {
		$floors = array();

		foreach ( $items as $item ) {
			$id          = (int) ( $item['id'] ?? 0 );
			$assignments = array();

			foreach ( (array) ( $item['type_targets'] ?? array() ) as $type_key ) {
				$type = ProductTypeRegistry::get( (string) $type_key );

				if ( null === $type ) {
					continue;
				}

				$assignments[] = array(
					'name' => (string) ( $type['label'] ?? '' ),
					'link' => \GMProductCore\Services\URLService::product_type_link( (string) $type_key ),
					'sort' => 1000 + (int) ( $type['sort_order'] ?? 0 ),
				);
			}

			$terms = get_the_terms( $id, 'gm_certificate_group' );

			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$assignments[] = array(
						'name' => (string) $term->name,
						'link' => (string) get_term_link( $term ),
						'sort' => (int) get_term_meta( (int) $term->term_id, '_gm_certificate_group_sort_order', true ),
					);
				}
			}

			if ( ! $assignments ) {
				$assignments[] = array(
					'name' => __( 'Other certifications', 'gm-product-core' ),
					'link' => '',
					'sort' => PHP_INT_MAX,
				);
			}

			$seen = array();

			foreach ( $assignments as $assignment ) {
				$name = trim( (string) $assignment['name'] );

				if ( '' === $name ) {
					continue;
				}

				$slug = sanitize_title( $name );

				if ( '' === $slug || isset( $seen[ $slug ] ) ) {
					continue;
				}

				$seen[ $slug ] = true;

				if ( ! isset( $floors[ $slug ] ) ) {
					$floors[ $slug ] = array(
						'name'    => $name,
						'slug'    => $slug,
						'link'    => (string) $assignment['link'],
						'sort'    => (int) $assignment['sort'],
						'items'   => array(),
						'visible' => $visible,
					);
				}

				$floors[ $slug ]['items'][] = $item;
			}
		}

		uasort(
			$floors,
			static function ( $a, $b ) {
				if ( (int) $a['sort'] !== (int) $b['sort'] ) {
					return (int) $a['sort'] <=> (int) $b['sort'];
				}

				return strcasecmp( (string) $a['name'], (string) $b['name'] );
			}
		);

		foreach ( $floors as $slug => $floor ) {
			$floors[ $slug ]['has_more'] = count( $floor['items'] ) > $floor['visible'];
		}

		return array_values( $floors );
	}

	/**
	 * 按页切片（楼层分页用）。
	 *
	 * @param array<int,mixed> $items   待切片列表。
	 * @param int              $per_page 每页数量。
	 * @param int              $paged    当前页（从 1 开始）。
	 * @return array{items:array<int,mixed>,paged:int,max_pages:int,total:int}
	 */
	public static function paginate_items( array $items, int $per_page, int $paged = 1 ): array {
		$per_page  = max( 1, $per_page );
		$total     = count( $items );
		$max_pages = max( 1, (int) ceil( $total / $per_page ) );
		$paged     = min( max( 1, $paged ), $max_pages );

		return array(
			'items'     => array_slice( $items, ( $paged - 1 ) * $per_page, $per_page ),
			'paged'     => $paged,
			'max_pages' => $max_pages,
			'total'     => $total,
		);
	}

	/**
	 * 楼层分页：每页固定数量的楼层。
	 *
	 * @param array<int,array<string,mixed>> $floors   楼层列表。
	 * @param int                            $per_page 每页楼层数。
	 * @param int                            $paged    当前页。
	 * @return array{floors:array<int,array<string,mixed>>,paged:int,max_pages:int,total:int}
	 */
	public static function paginate_floors( array $floors, int $per_page = 10, int $paged = 1 ): array {
		$paged_items = self::paginate_items( $floors, $per_page, $paged );

		return array(
			'floors'    => $paged_items['items'],
			'paged'     => $paged_items['paged'],
			'max_pages' => $paged_items['max_pages'],
			'total'     => $paged_items['total'],
		);
	}

	/**
	 * 归档页上下文。
	 *
	 * @param \WP_Post[]           $posts  文章列表。
	 * @param array<string,mixed>  $args   title / description / kind。
	 * @return array<string,mixed>
	 */
	public static function for_archive( array $posts, array $args = array() ): array {
		return array(
			'kind'        => (string) ( $args['kind'] ?? 'archive' ),
			'title'       => (string) ( $args['title'] ?? '' ),
			'description' => (string) ( $args['description'] ?? '' ),
			'items'       => self::cards( $posts ),
			'empty_text'  => (string) ( $args['empty_text'] ?? __( 'Nothing here yet.', 'gm-product-core' ) ),
			'side_nav'    => (array) ( $args['side_nav'] ?? array() ),
		);
	}

	/**
	 * 卡片列表（各归档页共用）。
	 *
	 * @param \WP_Post[] $posts 文章列表。
	 * @return array<int,array<string,mixed>>
	 */
	public static function cards( array $posts ): array {
		$items = array();

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$excerpt = (string) $post->post_excerpt;

			// Applications / Services 卡片描述优先取后台摘要字段。
			$summary_meta = array(
				'gm_application' => '_gm_application_summary',
				'gm_service'     => '_gm_service_summary',
			);

			if ( isset( $summary_meta[ $post->post_type ] ) ) {
				$summary = trim( (string) get_post_meta( (int) $post->ID, $summary_meta[ $post->post_type ], true ) );

				if ( '' !== $summary ) {
					$excerpt = $summary;
				}
			}

			$items[] = array(
				'id'           => (int) $post->ID,
				'post_type'    => $post->post_type,
				'title'        => (string) $post->post_title,
				'excerpt'      => $excerpt,
				'content'      => (string) $post->post_content,
				'permalink'    => \GMProductCore\Services\URLService::link( $post ),
				'thumb_url'    => self::thumbnail_url( $post ),
				'icon_url'     => self::content_icon( $post ),
				'icon_only'    => '' === self::thumbnail_url( $post ) && '' !== self::content_icon( $post ),
				'model'        => (string) get_post_meta( (int) $post->ID, '_gm_product_model', true ),
				'menu_order'   => (int) $post->menu_order,
				'type_targets' => array_values(
					array_filter(
						array_map( 'strval', (array) get_post_meta( (int) $post->ID, '_gm_certificate_type_targets', true ) )
					)
				),
			);
		}

		return $items;
	}

	/**
	 * Product Type 列表页上下文。
	 *
	 * @return array<string,mixed>
	 */
	public static function for_product_types(): array {
		$items = array();

		foreach ( ProductTypeRegistry::sort( ProductTypeRegistry::all() ) as $key => $type ) {
			if ( 'active' !== $type['status'] ) {
				continue;
			}

			$items[] = array(
				'key'         => (string) $key,
				'label'       => (string) $type['label'],
				'description' => (string) $type['description'],
				'intro'       => (string) ( $type['intro'] ?? '' ),
				// 列表卡片介绍：只取 Intro text，按固定字数截断；Intro 为空则不显示。
				'excerpt'     => self::type_intro_excerpt( (string) ( $type['intro'] ?? '' ) ),
				'permalink'   => \GMProductCore\Services\URLService::product_type_link( (string) $key ),
				'count'       => ProductTypeRegistry::product_count( (string) $key ),
				'hero_url'    => (int) ( $type['hero_image_id'] ?? 0 ) > 0
					? (string) wp_get_attachment_image_url( (int) $type['hero_image_id'], 'medium' )
					: '',
				'fields'      => array_column( ProductTypeRegistry::fields( (string) $key ), 'label' ),
			);
		}

		return array(
			'kind'        => 'type_archive',
			'title'       => __( 'Battery Product Types', 'gm-product-core' ),
			'description' => __( 'Each type is a controlled specification template. Pick a type to see its products.', 'gm-product-core' ),
			'items'       => $items,
		);
	}

	/**
	 * 类型卡片介绍文字。
	 *
	 * 规则：只取后台「Intro text」（纯文本短段）；Intro 为空时**不显示**介绍（返回空字符串，
	 * 不再回退 Description）。去掉多余空白与 HTML 实体，并按固定字数在单词边界截断、
	 * 补省略号，保证每张卡片介绍的篇幅一致。
	 *
	 * @param string $intro Intro text 原文。
	 * @param int    $limit 固定显示字数；<=0 时取过滤钩子默认值（默认 90）。
	 */
	public static function type_intro_excerpt( string $intro, int $limit = 0 ): string {
		if ( $limit <= 0 ) {
			/**
			 * 过滤类型列表卡片介绍的固定字数。
			 *
			 * @param int $length 字数上限。
			 */
			$limit = (int) apply_filters( 'gm_product_type_card_excerpt_length', 90 );

			if ( $limit <= 0 ) {
				$limit = 90;
			}
		}

		$text = trim( wp_strip_all_tags( strip_shortcodes( $intro ) ) );

		// 折叠换行与多空格为一个空格，避免截断后出现大段空白。
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );

		if ( '' === $text ) {
			return '';
		}

		// 先还原常见 HTML 实体，避免把 &amp; 之类当成多个字符计数/显示。
		$text = (string) html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return self::truncate_words( $text, $limit );
	}

	/**
	 * 按字符数截断，尽量在单词边界断开（中文无空格时按字符硬截）。
	 *
	 * @param string $text  文本。
	 * @param int    $limit 字数上限。
	 */
	private static function truncate_words( string $text, int $limit ): string {
		$length = mb_strlen( $text, 'UTF-8' );

		if ( $length <= $limit ) {
			return $text;
		}

		$cut   = mb_substr( $text, 0, $limit, 'UTF-8' );
		$space = mb_strrpos( $cut, ' ', 0, 'UTF-8' );

		// 只有当空格离上限不太远时才回退到空格，避免截得太短。
		if ( false !== $space && $space >= (int) ( $limit * 0.7 ) ) {
			$cut = mb_substr( $cut, 0, (int) $space, 'UTF-8' );
		}

		// 去掉截断处残留的标点与空白，再补省略号。
		$cut = rtrim( $cut, " \t\n\r\0\x0B.,;:-–—" );

		return $cut . '…';
	}

	/**
	 * 单个 Product Type 的上下文（含该类型下的产品）。
	 *
	 * @param string $type_key 类型 Key。
	 * @return array<string,mixed>|null
	 */
	public static function for_product_type( string $type_key ): ?array {
		$type = ProductTypeRegistry::get( $type_key );

		if ( null === $type ) {
			return null;
		}

		$posts = get_posts(
			array(
				'post_type'      => 'gm_product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
				'meta_query'     => array(
					array(
						'key'   => '_gm_product_type',
						'value' => $type_key,
					),
				),
			)
		);

		return array(
			'kind'        => 'type',
			'key'         => $type_key,
			'label'       => (string) $type['label'],
			'faqs'        => self::type_faqs( $type_key, (string) $type['label'] ),
			'description' => (string) $type['description'],
			'intro'       => (string) ( $type['intro'] ?? '' ),
			// 详情页通栏 Banner：优先 Banner，没设时退回缩略图。
			'hero_url'    => (int) ( $type['banner_image_id'] ?? 0 ) > 0
				? (string) wp_get_attachment_image_url( (int) $type['banner_image_id'], 'full' )
				: ( (int) ( $type['hero_image_id'] ?? 0 ) > 0 ? (string) wp_get_attachment_image_url( (int) $type['hero_image_id'], 'full' ) : '' ),
			'permalink'   => \GMProductCore\Services\URLService::product_type_link( $type_key ),
			'fields'      => array_column( ProductTypeRegistry::fields( $type_key ), 'label' ),
			'items'       => self::cards( is_array( $posts ) ? $posts : array() ),
			'knowledge'       => self::knowledge_for_type( $type_key ),
			'knowledge_title' => self::knowledge_heading( (string) $type['label'] ),
		);
	}

	/**
	 * FAQ 归档上下文：按 FAQ 分类分组，未分类归入 General。
	 *
	 * 设计约定（原型 README #12）：FAQ 没有单条详情页，只有归档页的折叠面板。
	 *
	 * @return array<string,mixed>
	 */
	public static function for_faq_archive(): array {
		$groups = array();
		$term_ids = array();

		$terms = get_terms(
			array(
				'taxonomy'   => 'gm_faq_category',
				'hide_empty' => false,
			)
		);

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( ! $term instanceof \WP_Term ) {
					continue;
				}

				$term_ids[] = (int) $term->term_id;

				$posts = get_posts(
					array(
						'post_type'      => 'gm_faq',
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'orderby'        => 'menu_order title',
						'order'          => 'ASC',
						'tax_query'      => array(
							array(
								'taxonomy' => 'gm_faq_category',
								'field'    => 'term_id',
								'terms'    => array( (int) $term->term_id ),
							),
						),
					)
				);

				if ( $posts ) {
					$groups[] = array(
						'name'  => (string) $term->name,
						'slug'  => (string) $term->slug,
						'items' => self::cards( $posts ),
					);
				}
			}
		}

		// 未归类的 FAQ
		$loose_args = array(
			'post_type'      => 'gm_faq',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		);

		if ( $term_ids ) {
			$loose_args['tax_query'] = array(
				array(
					'taxonomy' => 'gm_faq_category',
					'operator' => 'NOT IN',
					'terms'    => $term_ids,
				),
			);
		}

		$loose = get_posts( $loose_args );

		if ( $loose ) {
			$groups[] = array(
				'name'  => __( 'General', 'gm-product-core' ),
				'slug'  => 'general',
				'items' => self::cards( $loose ),
			);
		}

		return array(
			'kind'        => 'faq_archive',
			'title'       => __( 'Hot FAQ', 'gm-product-core' ),
			'description' => '',
			'groups'      => $groups,
			'empty_text'  => __( 'No questions found.', 'gm-product-core' ),
		);
	}

	/**
	 * 计算 CTA 的最终可显示状态。
	 *
	 * 规则（CONTRACT §2.10）：
	 * - 规格书按钮只在真的有 active 规格书时出现；
	 * - 技术咨询 / 询价按钮在未配置 URL 时**不输出**（不猜别的站的页面）。
	 *
	 * @param array<string,mixed> $cta          原始配置。
	 * @param bool                $has_datasheet 是否有可用规格书。
	 * @return array<string,array<string,mixed>>
	 */
	public static function resolve_cta( array $cta, bool $has_datasheet ): array {
		$out = array();

		$datasheet = $cta['datasheet'] ?? array();

		if ( ! empty( $datasheet['enabled'] ) && $has_datasheet ) {
			$out['datasheet'] = array(
				'label' => (string) ( $datasheet['label'] ?? __( 'Download Datasheet', 'gm-product-core' ) ),
				'url'   => '',
			);
		}

		foreach ( array( 'technical_consultation' ) as $key ) {
			$row = $cta[ $key ] ?? array();

			if ( empty( $row['enabled'] ) || '' === (string) ( $row['url'] ?? '' ) ) {
				continue;
			}

			$out[ $key ] = array(
				'label' => (string) ( $row['label'] ?? '' ),
				'url'   => (string) $row['url'],
			);
		}

		return $out;
	}

	/**
	 * 关系结果转成模板用的精简列表。
	 *
	 * @param array<int,array<string,mixed>> $relations   生效关联。
	 * @param string                         $post_type   目标类型。
	 * @return array<int,array<string,mixed>>
	 */
	private static function simple_list( array $relations, string $post_type ): array {
		$out = array();

		foreach ( $relations as $relation ) {
			$post = $relation['post'] ?? null;

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$out[] = array(
				'id'        => (int) $post->ID,
				'title'     => (string) $post->post_title,
				'excerpt'   => (string) $post->post_excerpt,
				'content'   => (string) $post->post_content,
				'menu_order' => (int) $post->menu_order,
				'permalink' => \GMProductCore\Services\URLService::link( $post ),
				'icon_url'  => self::content_icon( $post ),
				'source'    => (string) ( $relation['source'] ?? 'manual' ),
				'post_type' => $post_type,
			);
		}

		return $out;
	}

	/**
	 * 内容对象的图标：证书/应用/服务各用自己的 icon 字段。
	 *
	 * @param \WP_Post $post 对象。
	 */
	private static function content_icon( \WP_Post $post ): string {
		$post_id = (int) $post->ID;

		$meta_key = match ( $post->post_type ) {
			'gm_certificate' => '_gm_certificate_icon_id',
			'gm_application' => '_gm_application_icon_id',
			'gm_service'     => '_gm_service_icon_id',
			default          => '',
		};

		if ( '' !== $meta_key ) {
			$icon = self::attachment_url( (int) get_post_meta( $post_id, $meta_key, true ) );

			if ( '' !== $icon ) {
				return $icon;
			}
		}

		return self::thumbnail_url( $post );
	}

	/**
	 * 相关产品：同分组下的其他产品（**不含子级分组**，符合"不自动继承"）。
	 *
	 * @param \WP_Post $product 当前产品。
	 * @param int      $limit   数量。
	 * @return array<int,array<string,mixed>>
	 */
	public static function related_products( \WP_Post $product, int $limit = 4 ): array {
		$terms = self::terms( (int) $product->ID );

		if ( ! $terms ) {
			return array();
		}

		$term_ids = array_column( $terms, 'id' );
		$type_key = (string) get_post_meta( (int) $product->ID, '_gm_product_type', true );

		$args = array(
			'post_type'      => 'gm_product',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'post__not_in'   => array( (int) $product->ID ),
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array(
				array(
					'taxonomy'         => ProductGroupRepository::TAXONOMY,
					'field'            => 'term_id',
					'terms'            => $term_ids,
					'include_children' => false,
				),
			),
		);

		// 只关联「同 Product Type」的产品（与分组条件同时成立）。
		if ( '' !== $type_key ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_gm_product_type',
					'value' => $type_key,
				),
			);
		}

		$query = new \WP_Query( $args );

		$out = array();

		foreach ( (array) $query->posts as $item ) {
			if ( ! $item instanceof \WP_Post ) {
				continue;
			}

			$out[] = array(
				'id'        => (int) $item->ID,
				'title'     => (string) $item->post_title,
				'permalink' => \GMProductCore\Services\URLService::link( $item ),
				'thumb_url' => self::thumbnail_url( $item ),
				'model'     => (string) get_post_meta( (int) $item->ID, '_gm_product_model', true ),
			);
		}

		return $out;
	}

	/**
	 * 产品所属分组。
	 *
	 * @param int $product_id 产品 ID。
	 * @return array<int,array{id:int,name:string,permalink:string}>
	 */
	public static function terms( int $product_id ): array {
		$terms = wp_get_object_terms( $product_id, ProductGroupRepository::TAXONOMY );

		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		$out = array();

		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			$out[] = array(
				'id'        => (int) $term->term_id,
				'name'      => (string) $term->name,
				'permalink' => \GMProductCore\Services\URLService::term_link( $term ),
			);
		}

		return $out;
	}

	/**
	 * 某个 Product Type 关联的「知识科普」文章（WordPress 自带文章 post）。
	 *
	 * 关联规则：后台在文章的「知识科普关联」框里勾选该类型，存进
	 * `_gm_knowledge_type_targets`；这里用元数据 LIKE 精确匹配 `"key"`。
	 *
	 * @param string $type_key 类型 Key。
	 * @return array<int,array<string,mixed>>
	 */
	private static function knowledge_for_type( string $type_key ): array {
		if ( '' === $type_key ) {
			return array();
		}

		return self::knowledge_query(
			array(
				array(
					'key'     => '_gm_knowledge_type_targets',
					'value'   => '"' . $type_key . '"',
					'compare' => 'LIKE',
				),
			)
		);
	}

	/**
	 * 某个产品分组关联的「知识科普」文章（WordPress 自带文章 post）。
	 *
	 * 关联规则：存进 `_gm_knowledge_group_targets`；用 `"term_id"` 匹配。
	 *
	 * @param int $term_id 产品分组 term_id。
	 * @return array<int,array<string,mixed>>
	 */
	public static function knowledge_for_group( int $term_id ): array {
		if ( $term_id <= 0 ) {
			return array();
		}

		return self::knowledge_query(
			array(
				array(
					'key'     => '_gm_knowledge_group_targets',
					'value'   => '"' . $term_id . '"',
					'compare' => 'LIKE',
				),
			)
		);
	}

	/**
	 * 知识科普文章查询的公共逻辑。
	 *
	 * @param array<int,array<string,mixed>> $meta_query 元数据查询条件。
	 * @return array<int,array<string,mixed>>
	 */
	private static function knowledge_query( array $meta_query ): array {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => -1,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'meta_query'          => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- 关联查询，量小
		);

		// 多语言站点：只取当前语言的文章（Polylang 存在时）。
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language();

			if ( is_string( $lang ) && '' !== $lang ) {
				$args['lang'] = $lang;
			}
		}

		$posts = get_posts( $args );
		$items = self::cards( is_array( $posts ) ? $posts : array() );

		// 文章经常没填摘要：用正文自动截一段，卡片才不至于只剩标题。
		// 同时补上排序权重、发布时间与高清缩略图（large + srcset）。
		$dates = array();

		foreach ( is_array( $posts ) ? $posts : array() as $post ) {
			if ( $post instanceof \WP_Post ) {
				$dates[ (int) $post->ID ] = (int) strtotime( (string) $post->post_date );
			}
		}

		foreach ( $items as $i => $item ) {
			$post_id = (int) ( $item['id'] ?? 0 );

			$items[ $i ]['weight']     = (int) get_post_meta( $post_id, '_gm_knowledge_weight', true );
			$items[ $i ]['date_ts']    = (int) ( $dates[ $post_id ] ?? 0 );
			$items[ $i ]['thumb_html'] = self::knowledge_thumb_html( $post_id );

			if ( '' === trim( (string) ( $item['excerpt'] ?? '' ) ) ) {
				$plain = wp_strip_all_tags( strip_shortcodes( (string) ( $item['content'] ?? '' ) ) );
				$items[ $i ]['excerpt'] = wp_trim_words( $plain, 30, '…' );
			}
		}

		// 排序：权重从高到低；权重相同按发布时间从新到旧。
		usort(
			$items,
			static function ( $a, $b ) {
				$wa = (int) ( $a['weight'] ?? 0 );
				$wb = (int) ( $b['weight'] ?? 0 );

				if ( $wa !== $wb ) {
					return $wb <=> $wa;
				}

				return (int) ( $b['date_ts'] ?? 0 ) <=> (int) ( $a['date_ts'] ?? 0 );
			}
		);

		// 版面限制：最多展示 6 篇。
		return array_slice( $items, 0, 6 );
	}

	/**
	 * 知识科普卡片的高清缩略图 HTML。
	 *
	 * 用 large（默认 1024 宽）生成，并带 srcset/sizes，浏览器按容器实际宽度
	 * 选择合适的图源，等比缩小显示而不模糊。
	 *
	 * 注意：WordPress 6.7+ 会自动给 lazy 图片的 sizes 前面加 `auto`，浏览器于是
	 * 按布局宽度（这里只有 300px）去挑 300w 小图，再被卡片 object-fit:cover
	 * 放大到 300×190，看起来就发虚。这里本次调用临时关掉 auto，让 sizes 生效：
	 * 桌面 600px（1x 取 600w、2x 取 1200w），手机按 100vw 取图。
	 *
	 * @param int $post_id 文章 ID。
	 */
	private static function knowledge_thumb_html( int $post_id ): string {
		if ( $post_id <= 0 || ! function_exists( 'get_the_post_thumbnail' ) ) {
			return '';
		}

		add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

		$html = get_the_post_thumbnail(
			$post_id,
			'large',
			array(
				'loading'  => 'lazy',
				'decoding' => 'async',
				'class'    => 'knowledge-thumb',
				'sizes'    => '(max-width: 640px) 100vw, 600px',
			)
		);

		remove_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

		return is_string( $html ) ? $html : '';
	}

	/**
	 * 知识科普区块标题（随当前语言切换中文「知识科普」/ 英文）。
	 *
	 * @param string $label 类型或分组名称。
	 */
	public static function knowledge_heading( string $label ): string {
		$word  = self::knowledge_heading_word();
		$label = trim( $label );

		return '' !== $label ? $label . ' ' . $word : $word;
	}

	/**
	 * 标题用词：中文站「知识科普」，默认英文 Knowledge Center。
	 */
	private static function knowledge_heading_word(): string {
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language();

			if ( 0 === strpos( $lang, 'zh' ) ) {
				return '知识科普';
			}
		}

		/**
		 * 过滤知识科普区块的标题用词。
		 *
		 * @param string $word 标题用词。
		 */
		return (string) apply_filters( 'gm_knowledge_heading_word', __( 'Knowledge Center', 'gm-product-core' ) );
	}

	/**
	 * 特色图 URL。
	 *
	 * @param \WP_Post $post 对象。
	 */
	public static function thumbnail_url( \WP_Post $post ): string {
		$thumb_id = (int) get_post_meta( (int) $post->ID, '_thumbnail_id', true );

		// 产品没有特色图时，退回图库第一张（产品头图）。
		if ( $thumb_id <= 0 && 'gm_product' === $post->post_type ) {
			$gallery = get_post_meta( (int) $post->ID, '_gm_product_gallery_ids', true );
			$gallery = is_array( $gallery ) ? array_filter( array_map( 'absint', $gallery ) ) : array();

			if ( $gallery ) {
				$thumb_id = (int) reset( $gallery );
			}
		}

		if ( $thumb_id <= 0 ) {
			return '';
		}

		// 列表卡片只需要 200×200 级别的图，优先取 medium。
		if ( function_exists( 'wp_get_attachment_image_url' ) ) {
			$medium = wp_get_attachment_image_url( $thumb_id, 'medium' );

			if ( is_string( $medium ) && '' !== $medium ) {
				return $medium;
			}
		}

		return self::attachment_url( $thumb_id );
	}

	/**
	 * 附件 URL。
	 *
	 * @param int $attachment_id 附件 ID。
	 */
	public static function attachment_url( int $attachment_id ): string {
		if ( $attachment_id <= 0 || ! function_exists( 'wp_get_attachment_url' ) ) {
			return '';
		}

		$url = wp_get_attachment_url( $attachment_id );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * 附件 alt。
	 *
	 * @param int    $attachment_id 附件 ID。
	 * @param string $fallback      兜底文本。
	 */
	private static function attachment_alt( int $attachment_id, string $fallback ): string {
		$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		return '' !== $alt ? $alt : $fallback;
	}
}
