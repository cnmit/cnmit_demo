cnmit_demo
==========

麻省科技

---

# 讲好中国故事网 V5.0 全国分站管理版

新增全国总站＋34个省级地区切换、分站资料管理、文章地区归属与批量调整、分站编辑权限及 ChatGPT 指定地区草稿投递。详见 [全国分站使用说明](docs/全国分站使用说明.md)。生产站请使用 `tools/upgrade-national.php` 增量安装，以保留线上已有的页脚、视觉和私有配置；不要用仓库旧版页面整体覆盖生产。

仓库提供基础源码与增量安装器。已有网站应使用增量方式保留视觉、页脚及私有运行配置；通用检查步骤见 [分站验收说明](docs/分站验收说明.md)。

基于原 V1.0 的红金门户、原始 CSS 和 SVG 主视觉升级。样例文章为演示内容，非实际新闻或合作成果。

## 快速启动
需要 PHP 8.1+，PDO，默认 SQLite（pdo_sqlite）；MySQL 模式需要 pdo_mysql。无需 Composer。
在项目根目录执行：
```sh
export SETUP_TOKEN="$(openssl rand -hex 24)"
echo "$SETUP_TOKEN"
php -S 127.0.0.1:8080 -t public
```
浏览 http://127.0.0.1:8080 ，点击登录→初始化管理员，填写上面的令牌、自选用户名和至少12字符密码。初始化后清除 SETUP_TOKEN。没有内置弱密码。
SQLite 首次访问自动建立 data/story.sqlite，并写入9条标明示例性质的文章和6个栏目。
管理员登录后发布/下架/审核文章、编辑栏目、机构认证、设置站点、查看日志。普通用户注册登录后可投稿、点赞、查看自己的审核状态、申请机构认证、修改密码。

## MySQL / 宝塔部署
1. 创建专用 MySQL 数据库（utf8mb4）及最小权限账号（首次初始化需 CREATE 权限）。
2. 在 PHP-FPM 环境设置 DB_DSN=mysql:host=127.0.0.1;dbname=china_story;charset=utf8mb4，DB_USER、DB_PASSWORD、SETUP_TOKEN；也可编辑 app/config.php 中对应默认值。
3. 将整个目录上传，站点运行目录必须是 public，禁止直接暴露 app、data。默认首页 index.php。
4. 配置 HTTPS，PHP 8.1+，关闭 display_errors，开启错误日志。安装 PDO 及数据库驱动。
5. 首次启动自动创建表并初始化样例。SQLite 模式需要 PHP 进程对 data 目录有读写权限。
6. 初始化后移除 SETUP_TOKEN，配置真实网站名称、联系方式、备案信息、隐私政策与内容审核制度。
7. 定期备份数据库及项目；SQLite 采用数据库备份工具或停止写入后备份。MySQL 使用 mysqldump。

## 功能与边界
- 门户、6个栏目、站内关键词搜索、文章详情、访问计数、登录用户单篇一次点赞。
- 注册/登录、Session、密码哈希、CSRF、参数化 SQL、HTML 转义。
- 投稿审核→发布，退回及下架；后台内容编辑、栏目新增及修改、视频链接管理、机构审核、系统设置、部分操作日志。
- 图片使用 URL；视频支持直接 MP4/WebM/Ogg 文件或跳转第三方视频页面，不包含大文件上传、转码、短信、邮件、AI服务或多语言翻译。
- 访问量是请求次数而非独立访客；样例数据可由管理员下架或修改。
- 生产上线前需补充分布式限流、内容/用户运营规则、隐私与备案、监控备份、安全测试。
- 原静态页面由动态统一路由替代。无外部服务依赖。

## V3.0 ChatGPT 内容生产联动
新增两张表 content_meta、api_requests，自动兼容 V2 数据库。后台新增 ChatGPT 内容接口中心，编辑页面支持结构化 JSON 导入/导出、摘要提取、标签、SEO、段落整理、实时预览和完整度检查。API 使用 Bearer 密钥、请求幂等、默认草稿、直接发布必须开启授权并明确确认。详见 docs/ChatGPT直连配置.md、public/api/openapi.json、docs/example-draft.json。
外部 ChatGPT 账号和服务器尚未实际绑定；本地辅助工具为确定性文本规则，并非已接入生成式模型。

## 分站升级验证

```sh
python3 tests/smoke.py
python3 tests/national.py
node --check public/assets/national.js
node --check public/assets/editor.js
```

`tests/national.py` 需要 PHP 8.1+、PDO SQLite；可设置 `PHP=/path/to/php`。测试使用临时数据库及会话目录，不触及生产数据。

## 乡村振兴栏目

全新安装需在站点数据库配置完成后执行 `php tools/rural-category.php`。绑定按实际栏目编号保存，重复执行不新增栏目。已有 cn 站点从单独解压的候选目录运行 `python3 tools/upgrade-rural.py /www/wwwroot/cn.315credit.org`，先备份和检查模板，再增量切换、检查线上路径。若失败自动恢复模板，保留新增栏目和投稿，修正后可重试。

编辑在后台选择「乡村振兴」，或给其他栏目已核实的相关稿件加「乡村振兴」标签。标题含该词的已发布作品也会归集。只显示已启用地区的公开内容，分站无稿时单列全国选读。公益和产业需求沿用政策方向 rural 的受理、交付及验收流程。执行 `python3 tests/rural.py`、`php tests/rural.php` 检查增量更新及表单分类。

## 大地流彩 · 和美中国·舞韵大地

专题路径为 `/cn/wuyun/`，切换地区保留专题。首页、文化中国、体育中国、乡村振兴和站内相关搜索提供入口。专题收录标题或标签含「舞韵大地」的已发布稿件，专题投稿默认带「舞韵大地,乡村振兴」标签。分站沿用原有内容可见范围，公益传播和活动记录需求保留专题来源。本站不办理活动选拔报名。

已启用乡村振兴的生产站从独立候选目录运行 `python3 tools/upgrade-wuyun.py /www/wwwroot/cn.315credit.org`。安装器按模板增量更新，备份旧文件并核验所有开放地区，无数据库迁移。测试命令为 `python3 tests/wuyun.py` 与 `php tests/wuyun.php`。
