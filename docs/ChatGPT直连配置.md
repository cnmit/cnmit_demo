# ChatGPT 内容生产与网站直接发布

## 1. 服务器部署
在原 V2.0 目录备份数据库后升级 app 和 public，不删除 data。新表首次运行自动创建。
仅公开 public；使用 HTTPS。PHP-FPM 配置环境变量：
- CONTENT_API_TOKEN：openssl rand -hex 32 生成独立密钥（不要在聊天、网页或日志公开）。
- PUBLIC_BASE_URL：https://实际域名（如网站位于子目录，附上子目录）。
- CONTENT_API_ALLOW_PUBLISH：默认 0，仅当管理员确认允许机器直接公开发布时设置 1。
- 继续沿用 DB_DSN、DB_USER、DB_PASSWORD。
Nginx/PHP-FPM 须将 Authorization 请求头传递给 PHP，若未传递可设置 fastcgi_param HTTP_AUTHORIZATION $http_authorization; 并重载配置。
建议在反向代理配置 API 限流、TLS、访问日志脱敏、密钥轮换；仅管理员持有发布密钥。

## 2. 有 GPT Actions 创建/编辑权限时
网站必须已公网 HTTPS 部署。
复制 public/api/openapi.json，把 servers[0].url 替换为实际站点地址。
GPT 编辑器 → Actions → 配置 API Key / Bearer（填 CONTENT_API_TOKEN）→ 粘贴 OpenAPI JSON。
预览测试 listCategories、listStations、createWebsiteContent（mode=draft）、checkContentStatus。
若账户不能创建新 GPT，可在有编辑权限的现有 GPT 中配置；否则使用下面的 JSON 导入或经有权限的 API 客户端发布。
公开 GPT 根据平台要求配置真实隐私政策。不要公开发布密钥。

## 3. GPT 指令（可直接复制）
你是讲好中国故事网的内容生产编辑。
根据用户提供的事实和授权资料，创作新闻、项目介绍、赛事稿、文化专题、公益案例、影像文案。
不得编造事实、人名、机构关系、已到账资金、已经签约或获批情况。
若用户要求保存到网站，先调用 listCategories 确定栏目编号，调用 listStations 确定实际开放分站，再生成结构化正文及标题、摘要、作者、标签、SEO、来源、素材授权。用户指定地区时传入 station_code；未指定时默认全国总站 cn，不擅自认定文章属于某地。
默认 mode=draft；用户要求送审时使用 pending。
只有用户明确确认公开发布且来源、授权已核实时，才允许 mode=published 且 confirm_publish=true；服务器可能拒绝，拒绝后如实报告，不擅自换状态。
使用不含个人敏感信息的唯一 request_id。失败重试保持编号和内容完全不变。
调用后报告实际返回 ID、status、editor_url、public_url；没有成功响应不能说已经发布。
当用户仅要求写作时，不自动发布。

## 4. 无 Actions 权限也可工作
登录网站后台 → 内容管理 → 新增内容 → 智能内容生产工作台。
点击“复制 ChatGPT 生产指令”，在 ChatGPT 生成 JSON，粘贴到编辑器并导入。编辑器支持摘要提取、关键词标签、SEO填充、段落整理、完整度检查、实时预览。再保存草稿、送审或发布。
此方式不会自动连接 ChatGPT；不需 API 密钥或模型接口。
普通注册用户仅能送审投稿；不能直接公开发布。

## 5. 第三方客户端 / 命令行联调
```bash
export SITE='https://实际域名'
# 在可信终端中安全输入 TOKEN，不要将真实值写进脚本
read -rs TOKEN
curl -fsS "$SITE/api/categories.php" -H "Authorization: Bearer $TOKEN"
curl -fsS "$SITE/api/create.php" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' --data-binary @docs/example-draft.json
curl -fsS "$SITE/api/status.php?request_id=demo-story-0001" -H "Authorization: Bearer $TOKEN"
```
创建接口默认 draft；pending 为待审；published 在服务端开关为1、confirm_publish=true且来源和授权字段不是待确认时才可能成功。此接口只检查字段完整度，不证明事实或授权真实。
同 request_id 同内容返回原文章；不同内容返回 409。
API 不提供删除、编辑已有内容或获取用户资料的权限。API 内容在管理员后台继续编辑；请求编号可查询当前状态。
请替换示例请求编号；每次新文章使用新编号。
