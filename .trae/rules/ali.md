# 项目规则配置

# 所有的回答用简体中文

## 📋 核心规则文件

### @core 目录
核心开发规范，确保代码完整性、可运行性和依赖最小化

- `@core/requirements-spec.zh-CN.md` - 开发需求规范，确保生成完整可运行的代码
- `@core/workflow-spec.zh-CN.md` - 工作流程规范，定义开发流程和协作标准
- `@core/naming-conventions.zh-CN.md` - 命名约定规范，统一代码风格

### @quality 目录
质量保证规范，确保代码质量和可维护性

- `@quality/testing-spec.zh-CN.md` - 测试规范，确保测试覆盖率和质量
- `@quality/security-spec.zh-CN.md` - 安全规范，确保代码安全性
- `@quality/error-handling-spec.zh-CN.md` - 错误处理规范，确保错误处理一致性

### @architecture 目录（可选）
架构设计规范，提供系统架构指导

- `@architecture/alibaba-cloud-ai-spec.zh-CN.md` - 阿里云AI应用架构规范
- `@architecture/api-design-spec.zh-CN.md` - API设计规范

## 🎯 使用方法

在AI对话中使用以下方式引用规范文件：

1. 引用单个规范：
   ```
   @core/requirements-spec.zh-CN.md
   请实现用户登录功能，严格遵循这个规范。
   ```

2. 引用多个规范：
   ```
   @core/requirements-spec.zh-CN.md
   @quality/testing-spec.zh-CN.md
   请实现用户登录功能及其测试，严格遵循这些规范。
   ```

3. 引用整个模块：
   ```
   @core
   请实现用户登录功能，遵循核心开发规范。
   ```

## 🤖 AI助手核心规则

### 文件操作规范
1. **强制使用MCP filesystem操作**：
   - 所有文件创建必须使用 `filesystem/create_directory` 或 `filesystem/write_file`
   - 所有文件读取必须使用 `filesystem/read_file` 或 `filesystem/read_multiple_files`
   - 所有文件修改必须使用 `filesystem/edit_file`
   - 所有文件移动/重命名必须使用 `filesystem/move_file`
   - 所有文件搜索必须使用 `filesystem/search_files`
   - **禁止直接使用任何非MCP filesystem的文件操作方法**

### MCP工具使用优先级
1. **文件操作**：优先使用MCP filesystem工具而非本地文件操作
3. **Git操作**：使用git-mcp-server进行版本控制
4. **Web相关**：根据需要使用chrome-devtools或mcp-fetch工具
5. **其他需求**：考虑使用其他可用的MCP工具

### 自动进度管理
1. **任务开始前必须执行**：
   - 分析项目技术栈和依赖版本
   - 检查当前系统安装的编程语言版本号
   - 查找最新技术信息和最佳实践
   - 生成或更新技术文档（存储在docs/tech/目录）
   - 创建或更新_CONTEXT.md和README.md文件

2. **任务完成后必须执行**：
   - 更新 `_CONTEXT.md` 中的"最近完成的任务"
   - 更新 `README.md` 中的"更新日志"
   - 记录关键决策和经验

3. **检测到上下文不足时必须执行**：
   - 主动读取 `_CONTEXT.md` 恢复项目状态
   - 如需详细信息，读取 `README.md`
   - 告知用户已恢复上下文

4. **用户说"恢复上下文"时必须执行**：
   - 立即读取 `_CONTEXT.md`
   - 总结当前项目状态
   - 询问用户接下来要做什么

### 文档更新时机
- ✅ 项目开始前（强制执行）
- ✅ 完成一个功能模块后
- ✅ 解决重要问题后
- ✅ 添加新工具或库后
- ✅ 项目结构变化后

### 上下文恢复命令
- `恢复上下文`
- `恢复项目状态`
- `项目进度如何`
- `最近做了什么`

## 📌 项目类型配置

根据项目类型，建议启用以下规范：

### Web应用
- 必须启用：`@core/requirements-spec.zh-CN.md`, `@core/workflow-spec.zh-CN.md`, `@quality/testing-spec.zh-CN.md`, `@quality/security-spec.zh-CN.md`
- 可选启用：`@architecture/api-design-spec.zh-CN.md`, `@quality/error-handling-spec.zh-CN.md`
- 进度管理：强烈建议启用自动进度管理和上下文恢复功能

### CLI工具
- 必须启用：`@core/requirements-spec.zh-CN.md`, `@core/workflow-spec.zh-CN.md`, `@quality/testing-spec.zh-CN.md`
- 可选启用：`@quality/error-handling-spec.zh-CN.md`
- 进度管理：建议启用自动进度管理功能

### 库/SDK
- 必须启用：`@core/requirements-spec.zh-CN.md`, `@core/naming-conventions.zh-CN.md`, `@quality/testing-spec.zh-CN.md`
- 可选启用：`@architecture/api-design-spec.zh-CN.md`, `@quality/error-handling-spec.zh-CN.md`
- 进度管理：建议启用自动进度管理功能

### 桌面应用
- 必须启用：`@core/requirements-spec.zh-CN.md`, `@core/workflow-spec.zh-CN.md`, `@quality/testing-spec.zh-CN.md`
- 可选启用：`@quality/error-handling-spec.zh-CN.md`, `@architecture/api-design-spec.zh-CN.md`
- 进度管理：强制启用自动进度管理和上下文恢复功能

## 🔄 规则优先级

1. **项目管理规则** - 最高优先级，自动执行
2. **核心规范** (`@core/`) - 高优先级，必须遵循
3. **质量规范** (`@quality/`) - 中等优先级，影响代码质量
4. **架构规范** (`@architecture/`) - 低优先级，提供架构指导

## 📁 项目管理文件结构

必须创建以下文件来支持项目管理：

1. `_CONTEXT.md` - 项目上下文快速索引
   - 最近完成的任务（最多保留最近10项）
   - 当前进行中的任务
   - 项目当前状态
   - 重要文件位置
   - 待办事项列表
   - 关键决策记录
   - 技术栈版本信息

2. `README.md` - 项目完整说明
   - 项目概述
   - 项目文件结构
   - 快速开始指南
   - 技术栈详细说明
   - 完整的更新日志
   - 使用技巧和最佳实践

3. `docs/tech/` - 技术文档目录
   - 技术栈版本相关文档
   - API文档和最佳实践
   - 已知问题和解决方案

## 🔍 项目技术分析流程

### 技术分析执行要求（强制执行）
1. **检查当前系统安装的编程语言版本号**：
   - 首先执行`flutter --version`命令获取Flutter和Dart的实际版本
   - 使用`node --version`、`npm --version`、`python --version`等命令获取其他编程语言版本
   - 记录完整的版本信息，包括子版本号

2. **分析项目使用的编程语言和技术框架的版本号**：
   - 检查pubspec.yaml、package.json等依赖文件
   - 对比系统实际安装的版本和项目依赖的版本
   - **重要：始终使用系统实际安装的版本号，而不是项目依赖文件中的版本号**
   - 记录所有主要依赖包及其版本号

3. **查找知识库中的版本信息**：
   - 优先使用RAG_search查询当前技术版本的最新信息
   - 如果知识库中没有，使用Context7 MCP查找官方文档
   - 如果Context7无法获取，使用web_fetch进行网络搜索

4. **生成MD技术文档**：
   - 根据收集的信息创建技术文档
   - **重要：文档中必须使用系统实际安装的版本号，确保与命令行获取的版本一致**
   - 文档存储在`docs/tech`目录下，命名格式为`[技术名称]-[实际安装版本号].md`
   - 包含版本特性、已知问题、最佳实践和API变化
   - 在_CONTEXT.md中记录技术文档位置

5. **版本一致性验证**：
   - 创建文档后，必须验证所有文档中的版本号是否与系统实际安装的版本一致
   - 特别注意：_CONTEXT.md、README.md和技术文档中的版本号必须保持一致
   - 如果发现不一致，必须立即更新所有相关文件

### 技术分析检查清单（必须全部完成）
- [ ] 执行系统命令获取实际安装的编程语言版本（如：flutter --version）
- [ ] 检查pubspec.yaml确认项目依赖版本
- [ ] 搜索RAG知识库获取最新信息
- [ ] 如有必要，使用Context7获取官方文档
- [ ] 如有必要，进行网络搜索
- [ ] 生成或更新技术文档（使用实际安装的版本号）
- [ ] 验证所有文档中的版本号与系统实际安装版本一致
- [ ] 创建或更新_CONTEXT.md文件（使用实际安装的版本号）
- [ ] 创建或更新README.md文件（使用实际安装的版本号）
- [ ] 将文档路径添加到_CONTEXT.md
- [ ] 更新PDC项目规划中的版本信息（如使用pdc_update）

### 命令行版本检查规范
对于常见编程语言，使用以下命令检查版本：

**Flutter/Dart**:
```bash
flutter --version
```

**Node.js**:
```bash
node --version
npm --version
```

**Python**:
```bash
python --version
pip --version
```

**Java**:
```bash
java -version
```

**Go**:
```bash
go version
```

### 技术文档模板结构
- **版本特性概述**：列出当前版本的主要特性和变化
- **已知问题**：列出当前版本已知的问题和限制
- **最佳实践**：提供针对当前版本的最佳编程实践
- **API变化**：如果有版本升级，列出API变化
- **性能考虑**：提供针对当前版本的性能优化建议

### 技术文档存储规范
- 存储位置：`docs/tech/`目录
- 文件命名格式：`[技术名称]-[版本号].md`（使用实际安装的版本号）
- 文档更新时机：依赖更新、发现问题、使用新API时
- 引用方式：在_CONTEXT.md中记录所有技术文档位置

## ⚠️ 重要提醒

- 所有AI生成的代码必须严格遵循启用的规范
- 当规范之间存在冲突时，以项目管理规则为准
- 规则文件更新后，AI助手将自动遵循最新版本
- AI助手将自动执行进度管理和上下文恢复功能，无需用户干预
- 项目管理功能会自动维护，确保跨会话上下文一致性
- **技术分析必须在项目开发前完成，确保AI了解最新技术版本和最佳实践**
- **技术文档必须使用实际安装的编程语言版本号，而非项目依赖的版本号**
- **技术文档必须及时更新，以减少因版本差异导致的代码bug**
- **所有桌面应用项目必须强制执行项目文档初始化流程**