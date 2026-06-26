# 项目上下文快速索引

**项目名称**: shared-verify
**项目类型**: Web 应用（后端 API）
**当前状态**: 开发阶段
**最后更新**: 2026-06-26

---

## 最近完成的任务

1. **2026-06-26**: 项目索引 - 使用 MCP codebase-memory 工具完成项目索引（299 节点，808 边）
2. **2026-06-26**: 代码审查 - 完成全面代码审查，生成 `code_review_report.md` 报告
3. **2026-06-26**: 仓库初始化 - 创建 Git 仓库、.gitignore、_CONTEXT.md、README.md

---

## 当前进行中的任务

- 无

---

## 重要文件位置

| 文件 | 路径 | 说明 |
|------|------|------|
| 入口文件 | [public/index.php](file:///d:/Projects/shared-verify/public/index.php) | 应用入口 |
| 路由定义 | [route/app.php](file:///d:/Projects/shared-verify/route/app.php) | API 路由配置 |
| 数据库脚本 | [database/init.sql](file:///d:/Projects/shared-verify/database/init.sql) | 初始化 SQL |
| 环境配置 | [.env.example](file:///d:/Projects/shared-verify/.env.example) | 配置模板 |
| 审查报告 | [code_review_report.md](file:///d:/Projects/shared-verify/code_review_report.md) | 代码审查结果 |
| 项目规则 | [.trae/rules/ali.md](file:///d:/Projects/shared-verify/.trae/rules/ali.md) | AI 辅助开发规范 |

### 核心代码目录

| 目录 | 说明 |
|------|------|
| [app/controller/api/](file:///d:/Projects/shared-verify/app/controller/api) | 用户端 API 控制器（7个） |
| [app/controller/admin/](file:///d:/Projects/shared-verify/app/controller/admin) | 管理后台 API 控制器（8个） |
| [app/model/](file:///d:/Projects/shared-verify/app/model) | 数据模型（12个） |
| [app/middleware/](file:///d:/Projects/shared-verify/app/middleware) | 中间件（5个） |
| [app/common/](file:///d:/Projects/shared-verify/app/common) | 公共类（BaseController、Result、ErrorCode、Helper） |

---

## 待办事项列表

### 🔴 第一优先级（代码无法运行）
1. 统一错误码常量，补充缺失的 ErrorCode 定义
2. 修正路由中不存在的控制器引用
3. 实现缺失的 Service 层类（ActivationService、WechatPayService、CouponService、TrialService）
4. 补充 Helper 类中缺失的方法
5. 修复 JWT decode API 版本兼容性问题

### 🟠 第二优先级（安全问题）
1. 输入验证不足 - 添加白名单验证
2. 登录接口增加速率限制
3. 增强用户登录认证机制
4. 生产环境隐藏异常详细信息
5. 支付回调增加幂等性保护
6. 移除 JWT 默认硬编码密钥
7. 实现全局错误处理器
8. JWT 过期和刷新策略

---

## 关键决策记录

| 日期 | 决策 | 原因 |
|------|------|------|
| 2026-06-26 | 使用 MCP filesystem 操作文件 | 符合项目规则要求 |
| 2026-06-26 | 采用 firebase/php-jwt v6.x | 需注意 API 变更，使用 Key 对象 |
| 2026-06-26 | 创建 .gitignore 排除敏感文件 | 保护 .env、证书等安全 |

---

## 技术栈版本信息

| 技术 | 版本 | 说明 |
|------|------|------|
| PHP | >= 8.1 | 主要开发语言 |
| ThinkPHP | 6.1 | Web 框架 |
| ThinkORM | 3.0 | 数据库 ORM |
| firebase/php-jwt | 6.8 | JWT 认证 |
| GuzzleHTTP | 7.7 | HTTP 客户端 |
| MySQL | 8.0 | 数据库 |
| Redis | 7（可选） | 缓存 |

---

## 技术文档位置

- 待创建：`docs/tech/` 目录

---

## 备注

- 项目已配置 `.trae/rules/` 规范文件，AI 辅助开发需遵循这些规范
- 代码审查报告详细列出了所有问题和修复建议
- 默认管理员账号：admin / admin123，部署后需修改