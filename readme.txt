=== Professional Industrial Product Management ===
Contributors: product-management-plugin
Tags: enterprise website, homepage, product management, cpt, catalog, b2b, product specifications
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

企业官网内容管理插件。不依赖 WooCommerce、Elementor、任何 SEO 插件或多语言插件。

== Description ==

Professional Industrial Product Management 为企业官网提供一套独立的「产品内容 + 首页运营」管理体系：

* **Homepage 首页模块（V1.1）**——十个后台 Tab（新增 10. Other Control 栏目 Banner）、统一保存、安全 Preview、八个前台 Section、
  Hero Slider、Product Group Tabs、响应式 CSS/JS、首页 SEO/Schema 与缓存
* **Inquiry & Forms（V1.0）**——表单管理 / Form Builder / 模板复制、前台短代码与弹窗、
  内容级表单关联（产品 / 分组 / 类型 / 认证 / 应用 / 服务 / FAQ）、Inquiries 跟进、SMTP 发信、
  异步邮件队列与日志、Consent 门控访客追踪
* 产品（gm_product）—— 与 WooCommerce 的 product 完全独立
* 认证（gm_certificate）
* 应用（gm_application）
* 定制服务（gm_service）
* FAQ（gm_faq）
* 产品分组（gm_product_group，最多三级，不自动继承父级）
* Product Type 动态技术参数（字段定义与字段值分离）
* 统一 Relations Service（认证 / FAQ 支持按 Product Type 动态匹配）
* 默认前端模板（不装 Elementor 也能完整展示）
* 独立 SEO 字段 + 第三方 SEO 插件适配器
* 可配置的 URL Base + 冲突检测
* Elementor 动态标签与短代码（可选，不构成依赖）
* 企业官网管理导航：概览 → 首页 → 产品 → 产品分组 → 产品类型 → 应用 → 证书 → 服务 → FAQ → 设置

= 设计原则 =

1. 核心不依赖任何第三方插件；WooCommerce / Elementor / Polylang / SEO 插件都只是可开关的适配层。
2. 不改动 WordPress 全局固定链接，不覆盖 WooCommerce 现有 URL。
3. 停用和卸载默认保留全部业务数据。
4. 数据读写收口 Repository，内容关系统一收口 RelationsService。
5. 模板只渲染，不查库（数据由 TemplateContext 统一提供）。

== Installation ==

1. 上传插件目录到 `/wp-content/plugins/professional-industrial-product-manager/`（或直接后台上传 ZIP）。
2. 在「插件」页面启用。
3. 进入「Product Management → Overview」确认环境检查通过。
4. 按需配置「Product Management → URL 设置」。
5. 进入「Product Management → Homepage」配置首页 Banner、产品 Tab、应用、定制、工厂、证书、CTA 与 SEO。
   首页使用当前主题的 Header / Footer，插件只输出八个主体 Section。

如站点安装了 Rank Math / Yoast 等 SEO 插件，请在该插件设置里为插件内容类型开启 SEO，
否则可把「SEO 接管」设为 `default` 让插件自己输出。

== Frequently Asked Questions ==

= 会不会影响现有 WooCommerce 产品？ =

不会。使用独立的 post type 与独立 URL 前缀，不读、不写、不迁移 WooCommerce 数据。

= 停用插件会丢数据吗？ =

不会。停用只清理运行态缓存；卸载默认也不删除任何业务数据。

= 必须装 Elementor 吗？ =

不必须。默认模板可独立工作；装了 Elementor 可用动态标签读取插件字段。

== Screenshots ==

1. 产品编辑页（基本信息 / 动态参数 / 卖点 / 图库 / 规格书 / 关联内容 / SEO）
2. 产品详情页默认模板
3. 系统状态页

== Changelog ==

= 1.1.0 =
* 安全加固：修复询盘文件上传顺序与失败清理、追踪 REST 接口限速与字段清洗、每日上限按 IP 计数、验证码有效期缩短为 30 分钟、CSV 公式注入、邮件头换行、多管理员收件人、SMTP 测试连接 SSRF、询盘日志归属校验、产品 CSV 导入限制、Cookie Secure、规格书附件权限、迁移权限、卸载清理与 IP 匿名化。
* 新增：可选的后台署名（默认开启，可在「Product Management → 通用设置」关闭）；仅在本插件后台页面显示，不影响前台与 SEO。
* 开源发布：基于内部版本 1.13.8，去品牌化、通用化，适合开源分发。

= 1.0.0 =
* 首次以「专业工业产品管理插件1.0 / Professional Industrial Product Management Plugin」名义开源发布（基于内部版本 v1.13.0）：去品牌化、通用化，适合开源分发。
