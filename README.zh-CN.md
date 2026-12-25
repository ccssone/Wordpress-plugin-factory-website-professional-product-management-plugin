# 专业工业产品管理插件（Professional Industrial Product Management）

面向工业与制造企业的 WordPress 插件：管理产品、认证、应用、服务、FAQ、首页模块与询盘表单，不依赖 WooCommerce、Elementor、SEO 插件或多语言插件。

适合需要结构化产品目录与可配置企业官网首页的 B2B 制造 / 工贸企业，数据、模板与 SEO 都由自己掌控。

## 功能

- **产品目录**：独立的 `gm_product` 内容类型（与 WooCommerce 产品互不影响）、产品分组（最多三级）、动态产品类型与可复用技术参数字段。
- **关联内容**：认证（`gm_certificate`）、应用（`gm_application`）、定制服务（`gm_service`）、FAQ（`gm_faq`），统一由关联服务管理。
- **首页搭建**：十个后台 Tab、八个前台 Section、Hero 轮播、产品分组 Tab、响应式 CSS/JS、首页 SEO/Schema 与缓存支持。
- **询盘与表单**：表单管理、Form Builder、模板复制、前台短代码与弹窗、内容级表单关联、询盘跟进、SMTP 发信、异步邮件队列与日志、Consent 门控访客追踪。
- **SEO**：内容级 SEO 字段、canonical/robots 控制、Schema 输出，兼容常见 SEO 插件的适配层，也可由插件自己输出 SEO 标签。
- **URL 控制**：可配置 URL Base，并带冲突检测。
- **默认模板**：不装 Elementor 也能完整展示；Elementor 动态标签与短代码为可选集成。
- **导入 / 导出**：产品 CSV 导入与导出。
- **可选后台署名**：在本插件后台页面底部显示一行“Powered by GMCELL”。**默认开启**，可在设置中关闭，前台永远不显示。详见[可选署名](#可选署名)。

## 环境要求

- WordPress 6.5 或更高
- PHP 8.1 或更高
- WordPress 所需的 MySQL / MariaDB
- 不需要 Composer，也没有构建步骤

## 安装

1. 下载发布包 `professional-industrial-product-manager-1.1.0.zip`。
2. 在 WordPress 后台进入 **插件 → 安装新插件 → 上传插件**，选择 ZIP，点击 **现在安装**，然后 **启用**。
3. 也可以把 `professional-industrial-product-manager` 文件夹复制到 `wp-content/plugins/`，再到 **插件** 页面启用。
4. 进入 **Product Management → 概览**，确认环境检查通过。
5. 如果产品页或归档页出现 404，到 **设置 → 固定链接** 点一次 **保存更改**。

插件不修改 WordPress 核心，不覆盖 WooCommerce 现有 URL；停用或卸载时默认保留全部业务数据。

## 快速上手

启用后，**Product Management** 菜单包含：

- **概览**：环境与模块状态
- **首页**：首页 Section、Hero 轮播、产品 Tab、SEO 与 Schema
- **产品 / 产品分组 / 产品类型**
- **应用 / 认证 / 服务 / FAQ**
- **导入 / 导出**
- **通用设置**：品牌名称、联系链接、移动端吸底操作、可选署名
- **URL 设置**
- **Inquiry & Forms**：表单、Form Builder、模板、询盘、邮件设置、通知、邮件日志、追踪与设置

## 短代码

| 短代码 | 用途 |
| --- | --- |
| `[gm_product_title]` | 当前产品标题 |
| `[gm_product_field]` | 产品字段值（属性见编辑器内说明） |
| `[gm_product_specs]` | 产品技术参数 |
| `[gm_product_features]` | 产品卖点 / 特性 |
| `[gm_product_datasheets]` | 产品规格书 |
| `[gm_product_relations]` | 关联的认证、FAQ、应用与服务 |
| `[gm_products]` | 产品列表 |
| `[gm_inquiry_form]` | 询盘表单 |
| `[gm_inquiry_popup]` | 询盘弹窗触发 |

短代码属性与行为以后台界面和源码为准。

## 可选署名

插件会在后台页脚输出一行小字：

> Powered by [GMCELL](https://www.gmcelltech.com/)

- **默认开启**。
- **只在本插件的后台页面显示**，前台不显示，因此不影响 SEO。
- 可在 **Product Management → 通用设置 → 署名** 中关闭。
- 开发者也可以用过滤器移除或替换：

```php
add_filter( 'gm_product_credit_html', '__return_empty_string' );
```

署名是可选的，不影响插件功能。Fork 或二次分发时，可以保留、修改或移除。

## 隐私与数据

- 插件**不发送遥测、使用统计或远程请求**，也不调用更新服务器。
- 内容、设置、询盘、邮件日志与追踪数据保存在你自己的 WordPress 数据库中。
- 上传文件（如询盘附件、规格书）保存在 WordPress uploads 目录。
- SMTP 凭据保存在数据库中；SMTP 密码使用由 WordPress 盐值派生的密钥加密。请在 `wp-config.php` 中使用强且唯一的盐值。
- 访客追踪受 Consent 门控，可关闭；IP 地址可在追踪设置中按保留期自动匿名化。

安全问题请按 [SECURITY.md](SECURITY.md) 报告。

## 开发

- PHP 8.1+；遵循 WordPress 编码规范（输出转义、输入清洗、nonce 与权限检查）。
- 无构建步骤。可对所有 PHP 文件做语法检查：

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

- GitHub Actions 会在 push 和 Pull Request 时运行同样的 PHP 语法检查。
- 翻译模板：`languages/gm-product-core.pot`；文本域为 `gm-product-core`。

贡献指南见 [CONTRIBUTING.md](CONTRIBUTING.md)。

## 许可证

GPL-2.0-or-later，见 [LICENSE](LICENSE)。

本项目与 WordPress、WooCommerce、Elementor 及任何 SEO / 多语言插件厂商无关联，也未获得其背书。
