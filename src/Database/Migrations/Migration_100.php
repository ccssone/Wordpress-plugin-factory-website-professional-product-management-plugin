<?php
/**
 * 迁移 100：初始化受控 Product Type 与字段定义。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database\Migrations;

use GMProductCore\Database\MigrationInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 全新安装时写入默认类型与字段模板。
 *
 * 幂等：已存在的 Option 不覆盖，保证升级时不冲掉运营已维护的配置。
 */
final class Migration_100 implements MigrationInterface {

	/**
	 * 迁移编号。
	 */
	public function id(): string {
		return '100';
	}

	/**
	 * 说明。
	 */
	public function description(): string {
		return '初始化 Product Type 与动态字段定义';
	}

	/**
	 * 执行。
	 */
	public function up(): void {
		if ( false === get_option( 'gm_core_product_types', false ) ) {
			add_option( 'gm_core_product_types', $this->product_types() );
		}

		if ( false === get_option( 'gm_core_field_definitions', false ) ) {
			add_option( 'gm_core_field_definitions', $this->field_definitions() );
		}
	}

	/**
	 * 初始 Product Type。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function product_types(): array {
		return array(
			'cell'         => array(
				'label'          => 'Cell',
				'status'         => 'active',
				'sort_order'     => 10,
				'field_template' => array( 'nominal_voltage', 'capacity', 'chemistry' ),
			),
			'battery_pack' => array(
				'label'          => 'Battery Pack',
				'status'         => 'active',
				'sort_order'     => 20,
				'field_template' => array( 'nominal_voltage', 'capacity', 'configuration' ),
			),
			'charger'      => array(
				'label'          => 'Charger',
				'status'         => 'active',
				'sort_order'     => 30,
				'field_template' => array( 'input_voltage', 'output_voltage', 'output_current' ),
			),
		);
	}

	/**
	 * 初始字段定义。
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function field_definitions(): array {
		return array(
			'nominal_voltage' => array(
				'label'         => 'Nominal Voltage',
				'type'          => 'text',
				'unit'          => 'V',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 10,
				'required'      => false,
				'allowed_types' => array( 'cell', 'battery_pack' ),
				'options'       => array(),
			),
			'capacity'        => array(
				'label'         => 'Capacity',
				'type'          => 'text',
				'unit'          => 'mAh',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 20,
				'required'      => false,
				'allowed_types' => array( 'cell', 'battery_pack' ),
				'options'       => array(),
			),
			'chemistry'       => array(
				'label'         => 'Chemistry',
				'type'          => 'select',
				'unit'          => '',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 30,
				'required'      => false,
				'allowed_types' => array( 'cell' ),
				'options'       => array( 'NiMH', 'NiCd', 'Li-ion', 'LiFePO4', 'Alkaline', 'Lithium Manganese' ),
			),
			'configuration'   => array(
				'label'         => 'Configuration',
				'type'          => 'text',
				'unit'          => '',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 30,
				'required'      => false,
				'allowed_types' => array( 'battery_pack' ),
				'options'       => array(),
			),
			'input_voltage'   => array(
				'label'         => 'Input Voltage',
				'type'          => 'text',
				'unit'          => 'V',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 10,
				'required'      => false,
				'allowed_types' => array( 'charger' ),
				'options'       => array(),
			),
			'output_voltage'  => array(
				'label'         => 'Output Voltage',
				'type'          => 'text',
				'unit'          => 'V',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 20,
				'required'      => false,
				'allowed_types' => array( 'charger' ),
				'options'       => array(),
			),
			'output_current'  => array(
				'label'         => 'Output Current',
				'type'          => 'text',
				'unit'          => 'A',
				'status'        => 'active',
				'show_frontend' => true,
				'sort_order'    => 30,
				'required'      => false,
				'allowed_types' => array( 'charger' ),
				'options'       => array(),
			),
		);
	}
}
