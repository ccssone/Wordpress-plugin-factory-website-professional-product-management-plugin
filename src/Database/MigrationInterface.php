<?php
/**
 * 迁移契约。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database;

defined( 'ABSPATH' ) || exit;

/**
 * 每个迁移类实现本接口。
 *
 * 硬要求：up() 必须幂等——重复执行不得产生重复数据或破坏已有数据。
 */
interface MigrationInterface {

	/**
	 * 迁移编号（纯数字字符串，递增，例如 '100' '101'）。
	 */
	public function id(): string;

	/**
	 * 人类可读说明。
	 */
	public function description(): string;

	/**
	 * 执行迁移。
	 */
	public function up(): void;
}
