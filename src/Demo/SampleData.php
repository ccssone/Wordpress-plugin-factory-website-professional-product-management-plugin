<?php
/**
 * 示例内容生成器（用于测试与演示）。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Demo;

use GMProductCore\Fields\ProductTypeRegistry;
use GMProductCore\Services\ApplicationService;
use GMProductCore\Services\CertificateService;
use GMProductCore\Services\FaqService;
use GMProductCore\Services\ProductService;
use GMProductCore\Services\ServiceService;

defined( 'ABSPATH' ) || exit;

/**
 * 一次性写入每类内容各一条（或数条）样本，方便直观验证前台。
 *
 * 只创建**不存在**的样本（按 slug 判断），可重复执行。
 */
final class SampleData {

	/**
	 * 执行。
	 *
	 * @return array<string,int> 各类新建数量。
	 */
	public static function seed(): array {
		$stats = array(
			'groups'       => 0,
			'products'     => 0,
			'certificates' => 0,
			'applications' => 0,
			'services'     => 0,
			'faqs'         => 0,
		);

		$groups = self::groups( $stats );

		self::products( $stats, $groups );
		self::certificates( $stats );
		self::applications( $stats );
		self::services( $stats );
		self::faqs( $stats );
		self::relations();

		return $stats;
	}

	/**
	 * 把示例产品与应用/服务/FAQ 关联起来，让产品页的对应区块有内容可看。
	 */
	private static function relations(): void {
		$service = new \GMProductCore\Services\RelationsService();

		$products = get_posts( array( 'post_type' => 'gm_product', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
		$apps     = get_posts( array( 'post_type' => 'gm_application', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
		$svcs     = get_posts( array( 'post_type' => 'gm_service', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
		$faqs     = get_posts( array( 'post_type' => 'gm_faq', 'post_status' => 'publish', 'posts_per_page' => -1 ) );

		foreach ( $products as $product ) {
			foreach ( $apps as $app ) {
				$service->add_relation( (int) $product->ID, (int) $app->ID, 'application' );
			}

			foreach ( $svcs as $svc ) {
				$service->add_relation( (int) $product->ID, (int) $svc->ID, 'service' );
			}

			foreach ( array_slice( $faqs, 0, 3 ) as $faq ) {
				$service->add_relation( (int) $product->ID, (int) $faq->ID, 'faq' );
			}
		}
	}

	/**
	 * 建产品分组。
	 *
	 * @param array<string,int> $stats 计数。
	 * @return array<string,int> slug => term_id
	 */
	private static function groups( array &$stats ): array {
		$map  = array();
		$tree = array(
			'Rechargeable Battery' => array( 'Ni-MH Battery', 'USB Battery Charger' ),
			'Primary Battery'      => array( 'Alkaline Battery' ),
		);

		foreach ( $tree as $parent => $children ) {
			$parent_id = self::ensure_term( $parent, 0, $stats );

			foreach ( $children as $child ) {
				self::ensure_term( $child, $parent_id, $stats );
			}
		}

		foreach ( get_terms( array( 'taxonomy' => 'gm_product_group', 'hide_empty' => false ) ) as $term ) {
			$map[ $term->slug ] = (int) $term->term_id;
		}

		return $map;
	}

	/**
	 * 确保分组存在。
	 *
	 * @param string            $name   名称。
	 * @param int               $parent 父级。
	 * @param array<string,int> $stats  计数。
	 */
	private static function ensure_term( string $name, int $parent, array &$stats ): int {
		$slug = sanitize_title( $name );
		$term = get_term_by( 'slug', $slug, 'gm_product_group' );

		if ( $term instanceof \WP_Term ) {
			return (int) $term->term_id;
		}

		$created = wp_insert_term( $name, 'gm_product_group', array( 'slug' => $slug, 'parent' => $parent ) );

		if ( is_wp_error( $created ) ) {
			return 0;
		}

		++$stats['groups'];

		return (int) $created['term_id'];
	}

	/**
	 * 建产品。
	 *
	 * @param array<string,int> $stats  计数。
	 * @param array<string,int> $groups 分组映射。
	 */
	private static function products( array &$stats, array $groups ): void {
		$samples = array(
			array(
				'slug'     => 'aa-1400mah-nimh-battery',
				'title'    => 'AA 1400mAh NiMH Battery',
				'excerpt'  => 'Rechargeable AA nickel-metal hydride battery for compatible consumer and industrial devices.',
				'type'     => 'cell',
				'model'    => 'AA-1400',
				'price'    => '1.20',
				'group'    => 'ni-mh-battery',
				'features' => array( 'Low self-discharge', 'Stable voltage under load', 'Long cycle life' ),
				'fields'   => array(
					'nominal_voltage' => '1.2',
					'capacity'        => '1400',
					'chemistry'       => 'NiMH',
				),
			),
			array(
				'slug'     => 'aaa-800mah-nimh-battery',
				'title'    => 'AAA 800mAh NiMH Battery',
				'excerpt'  => 'Compact AAA NiMH cell for small portable devices.',
				'type'     => 'cell',
				'model'    => 'AAA-800',
				'price'    => '0.95',
				'group'    => 'ni-mh-battery',
				'features' => array( 'Compact size', 'High cycle count' ),
				'fields'   => array(
					'nominal_voltage' => '1.2',
					'capacity'        => '800',
					'chemistry'       => 'NiMH',
				),
			),
			array(
				'slug'     => 'nimh-battery-pack',
				'title'    => 'NiMH Battery Pack',
				'excerpt'  => 'Configured NiMH pack with connector and wiring options.',
				'type'     => 'battery_pack',
				'model'    => 'PK-2400',
				'price'    => '8.60',
				'group'    => 'rechargeable-battery',
				'features' => array( 'Custom configuration', 'Connector options' ),
				'fields'   => array(
					'nominal_voltage' => '4.8',
					'capacity'        => '2400',
					'configuration'   => '4S1P',
				),
			),
		);

		$service = new ProductService();

		foreach ( $samples as $sample ) {
			$existing = get_page_by_path( $sample['slug'], OBJECT, 'gm_product' );

			if ( $existing ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'gm_product',
					'post_title'   => $sample['title'],
					'post_name'    => $sample['slug'],
					'post_status'  => 'publish',
					'post_excerpt' => $sample['excerpt'],
					'post_content' => '<p>' . esc_html( $sample['excerpt'] ) . '</p><h2>Designed for Rechargeable Applications</h2><p>Sample content created by the plugin for layout review.</p>',
				)
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			$service->save(
				(int) $post_id,
				array(
					'type'           => $sample['type'],
					// 新建产品时类型从空变为具体值，且同时带了参数值，
					// 必须显式确认，否则会被 "confirmation_required" 拦下、整单不保存。
					'type_confirmed' => true,
					'model'          => $sample['model'],
					'price'          => $sample['price'],
					'currency'       => 'USD',
					'price_visible'  => true,
					'features'       => $sample['features'],
					'field_values'   => $sample['fields'],
				)
			);

			if ( isset( $groups[ $sample['group'] ] ) ) {
				wp_set_object_terms( (int) $post_id, array( $groups[ $sample['group'] ] ), 'gm_product_group' );
			}

			++$stats['products'];
		}
	}

	/**
	 * 建认证。
	 *
	 * @param array<string,int> $stats 计数。
	 */
	private static function certificates( array &$stats ): void {
		$samples = array(
			array( 'slug' => 'ce-certification', 'title' => 'CE Certification', 'number' => 'CE-2026-0001', 'issuer' => 'TUV Rheinland', 'types' => array( 'cell', 'battery_pack' ) ),
			array( 'slug' => 'rohs-compliance', 'title' => 'RoHS Compliance', 'number' => 'RoHS-2026-0002', 'issuer' => 'SGS', 'types' => array( 'cell' ) ),
			array( 'slug' => 'iso-9001', 'title' => 'ISO 9001', 'number' => 'ISO-2026-0003', 'issuer' => 'Bureau Veritas', 'types' => array() ),
		);

		$service = new CertificateService();

		foreach ( $samples as $sample ) {
			$existing = get_page_by_path( $sample['slug'], OBJECT, 'gm_certificate' );

			if ( $existing ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'gm_certificate',
					'post_title'   => $sample['title'],
					'post_name'    => $sample['slug'],
					'post_status'  => 'publish',
					'post_excerpt' => 'Sample certification record for layout review.',
					'post_content' => '<p>Sample certification description. Replace with the actual scope from the uploaded certificate.</p>',
				)
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			$service->save(
				(int) $post_id,
				array(
					'number'       => $sample['number'],
					'issuer'       => $sample['issuer'],
					'type_targets' => $sample['types'],
				)
			);

			++$stats['certificates'];
		}
	}

	/**
	 * 建应用。
	 *
	 * @param array<string,int> $stats 计数。
	 */
	private static function applications( array &$stats ): void {
		$samples = array(
			array( 'slug' => 'household-electronics', 'title' => 'Household Electronics', 'types' => array( 'NiMH AA', 'NiMH AAA' ), 'voltages' => array( '1.2V', '2.4V' ) ),
			array( 'slug' => 'personal-devices', 'title' => 'Personal Devices', 'types' => array( 'NiMH AAA' ), 'voltages' => array( '1.2V' ) ),
			array( 'slug' => 'industrial-equipment', 'title' => 'Industrial Equipment', 'types' => array( 'NiMH pack' ), 'voltages' => array( '4.8V', '12V' ) ),
		);

		$service = new ApplicationService();

		foreach ( $samples as $sample ) {
			$existing = get_page_by_path( $sample['slug'], OBJECT, 'gm_application' );

			if ( $existing ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'gm_application',
					'post_title'   => $sample['title'],
					'post_name'    => $sample['slug'],
					'post_status'  => 'publish',
					'post_excerpt' => 'Sample application description for layout review.',
					'post_content' => '<p>Describe how batteries are used in this application and what to consider when selecting one.</p>',
				)
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			$service->save(
				(int) $post_id,
				array(
					'battery_types' => $sample['types'],
					'voltages'      => $sample['voltages'],
				)
			);

			++$stats['applications'];
		}
	}

	/**
	 * 建定制服务。
	 *
	 * @param array<string,int> $stats 计数。
	 */
	private static function services( array &$stats ): void {
		$samples = array(
			array( 'slug' => 'battery-pack-design', 'title' => 'Battery Pack Design', 'items' => array( 'Battery configuration', 'Voltage requirements', 'Physical dimensions' ) ),
			array( 'slug' => 'capacity-voltage-customization', 'title' => 'Capacity & Voltage Customization', 'items' => array( 'Capacity tuning', 'Voltage matching' ) ),
			array( 'slug' => 'battery-packaging', 'title' => 'Battery Packaging', 'items' => array( 'Retail packaging', 'Label design' ) ),
		);

		$service = new ServiceService();

		foreach ( $samples as $sample ) {
			$existing = get_page_by_path( $sample['slug'], OBJECT, 'gm_service' );

			if ( $existing ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'gm_service',
					'post_title'   => $sample['title'],
					'post_name'    => $sample['slug'],
					'post_status'  => 'publish',
					'post_excerpt' => 'Sample customization service for layout review.',
					'post_content' => '<p>Explain what can be customized and what information the customer needs to provide.</p>',
				)
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			$items = array();

			foreach ( $sample['items'] as $label ) {
				$items[] = array( 'label' => $label );
			}

			$service->save( (int) $post_id, array( 'items' => $items ) );

			++$stats['services'];
		}
	}

	/**
	 * 建 FAQ 与分类。
	 *
	 * @param array<string,int> $stats 计数。
	 */
	private static function faqs( array &$stats ): void {
		$samples = array(
			array( 'cat' => 'Company FAQs', 'q' => 'Who are we?', 'a' => 'We are a battery manufacturer providing cells, packs and customization services.' ),
			array( 'cat' => 'Company FAQs', 'q' => 'Do you support private label?', 'a' => 'Yes, private label and packaging customization are available.' ),
			array( 'cat' => 'Product FAQs', 'q' => 'Can this battery be used in my device?', 'a' => 'Check the device requirement against the product specifications.' ),
			array( 'cat' => 'Product FAQs', 'q' => 'Where can I download the datasheet?', 'a' => 'Use the datasheet section on the product page when a file is available.' ),
			array( 'cat' => 'Application FAQs', 'q' => 'Which battery suits household electronics?', 'a' => 'NiMH AA and AAA cells are commonly used in household devices.' ),
			array( 'cat' => 'OEM & ODM FAQs', 'q' => 'What is your minimum order quantity?', 'a' => 'MOQ depends on the product and customization scope.' ),
		);

		$service = new FaqService();

		foreach ( $samples as $index => $sample ) {
			$slug = sanitize_title( $sample['q'] );

			if ( get_page_by_path( $slug, OBJECT, 'gm_faq' ) ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'gm_faq',
					'post_title'   => $sample['q'],
					'post_name'    => $slug,
					'post_status'  => 'publish',
					'post_excerpt' => $sample['a'],
					'post_content' => '<p>' . esc_html( $sample['a'] ) . '</p>',
					'menu_order'   => $index * 10,
				)
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			$term = get_term_by( 'slug', sanitize_title( $sample['cat'] ), 'gm_faq_category' );

			if ( ! $term ) {
				$created = wp_insert_term( $sample['cat'], 'gm_faq_category' );
				$term_id = is_wp_error( $created ) ? 0 : (int) $created['term_id'];
			} else {
				$term_id = (int) $term->term_id;
			}

			if ( $term_id > 0 ) {
				wp_set_object_terms( (int) $post_id, array( $term_id ), 'gm_faq_category' );
			}

			$service->save( (int) $post_id, array( 'sort_order' => $index * 10 ) );

			++$stats['faqs'];
		}
	}
}
