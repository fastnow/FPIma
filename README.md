<h1>PHPCTAPI 随机图片采集系统</h1>

<p>PHPCTAPI 是一款轻量级的 PHP 图片采集工具，专为快速搭建随机图片站而设计。它支持从自定义 API 拉取图片，自动压缩优化，并提供灵活的 API 接口用于随机展示或下载已采集的图片。无需数据库，安装简单，适合个人博主、壁纸站、开发者测试等场景。</p>

<hr>

<h2>功能特点</h2>
<ul>
<li><strong>多 API 管理</strong>：可配置多个图片源，每个源指定独立的保存目录。</li>
<li><strong>智能采集</strong>：循环请求 API，自动下载图片，支持自定义等待时间。</li>
<li><strong>实时日志</strong>：Web 界面实时显示采集进度、成功/错误日志。</li>
<li><strong>图片压缩</strong>：内置 imgcompress 类，支持有损/无损优化、JPEG/PNG/WebP 格式、渐进式 JPEG、PNG 透明度保留。</li>
<li><strong>UA 伪装</strong>：采集时随机使用上传的 User-Agent 列表，降低被屏蔽风险。</li>
<li><strong>安全设计</strong>：安装向导强制重命名后台入口文件（admin.php），避免被恶意访问。</li>
<li><strong>灵活输出</strong>：提供统一 API 接口，可按目录、全部、设备类型随机获取图片，支持直接展示或下载。</li>
<li><strong>一键清理</strong>：安装完成后可删除安装文件和测试数据，不留残留。</li>
</ul>

<hr>

<h2>系统要求</h2>
<ul>
<li><strong>PHP 版本</strong>：7.4 或更高（推荐 8.0+）</li>
<li><strong>PHP 扩展</strong>：curl、gd、fileinfo、json</li>
<li><strong>Web 服务器</strong>：Apache / Nginx</li>
<li><strong>磁盘空间</strong>：根据图片采集量预留</li>
<li><strong>权限要求</strong>：项目目录需具有写入权限（用于创建 download 目录、日志文件等）</li>
</ul>

<hr>

<h2>快速安装</h2>

<h3>1. 下载与部署</h3>
<p>将本项目所有文件上传至 Web 服务器根目录（或任意子目录），确保目录结构如下：</p>
<pre><code>├── admin.php          # 后台管理入口
├── api.php            # 图片输出接口
├── imgcompress.class.php  # 图片压缩类
├── index.html         # 默认首页
├── install.php        # 安装向导
└── download/          # 图片存储目录（自动创建）
</code></pre>

<h3>2. 运行安装向导</h3>
<p>在浏览器中访问 <code>http://你的域名/install.php</code>，安装向导将引导你完成以下步骤：</p>

<h4>步骤1：系统文件完整性检查</h4>
<p>确保所有必需文件存在且可写，通过后点击“进入下一步”。</p>

<h4>步骤2：API配置实践</h4>
<ul>
<li>点击“打开管理页配置API”，在新标签页打开后台（admin.php）。</li>
<li>在“API管理”区域点击“添加API”，填写：
  <ul>
    <li><strong>API名称</strong>：自定义，如 测试API</li>
    <li><strong>API地址</strong>：返回图片直链的 URL，例如 <code>https://picsum.photos/2000/1500</code></li>
    <li><strong>保存目录</strong>：仅限字母、数字、下划线、短横线，如 test_imgs</li>
  </ul>
</li>
<li>点击“添加API”，确认保存成功。</li>
<li>返回安装向导页，点击“校验API配置是否完成”，通过后进入下一步。</li>
</ul>

<h4>步骤3：图片采集实践</h4>
<ul>
<li>保持管理页打开，在“采集设置”模块：
  <ul>
    <li><strong>选择API</strong>：选中刚才添加的 API</li>
    <li><strong>等待时间</strong>：建议 1 秒（避免请求过快）</li>
    <li><strong>优化模式</strong>：可选择“有损压缩”或“无损优化”</li>
    <li><strong>启用压缩</strong>：勾选，并调节压缩比例（默认0.7）</li>
    <li><strong>UA文件</strong>：首次必须上传一个包含多行 User-Agent 的文本文件（每行一个）</li>
  </ul>
</li>
<li>点击“开始采集”，观察下方“运行状态”日志，待出现一条成功记录后点击“暂停”。</li>
<li>返回安装向导，点击“校验图片采集是否完成”，通过后进入下一步。</li>
</ul>

<h4>步骤4：管理文件重命名</h4>
<p>将默认后台文件 <code>admin.php</code> 重命名为自定义名称（如 <code>my_collect.php</code>），以提高安全性：</p>
<ul>
<li>输入新文件名（必须以 <code>.php</code> 结尾，只含字母、数字、<code>_</code>、<code>-</code>）。</li>
<li>点击“执行重命名”，确认成功。</li>
</ul>

<h4>步骤5：API接口使用实践</h4>
<ul>
<li>在浏览器中测试 API 接口：<code>http://你的域名/api.php?dir=test_imgs</code>，应直接显示一张采集的图片。</li>
<li>尝试其他调用方式（详见下文 API 文档），确认至少一种方式可正常返回。</li>
<li>返回安装向导，点击“校验API接口使用是否成功”，通过后进入下一步。</li>
</ul>

<h4>步骤6：清理安装残留</h4>
<p>点击“删除安装文件及残留”，将自动删除 <code>install.php</code>、临时日志、测试图片等。完成后页面跳转至完成页，显示管理入口和首页链接。</p>
<p><strong>注意</strong>：清理操作不可逆，请确保已掌握系统用法。</p>

<hr>

<h2>后台管理</h2>
<p>访问重命名后的后台文件（如 <code>my_collect.php</code>）即可进入管理界面，主要功能模块如下：</p>

<h3>API管理</h3>
<ul>
<li><strong>添加/编辑/删除 API</strong>：每个 API 包含名称、URL、保存目录。URL 必须返回可直接下载的图片（通常是 302 跳转或直接输出图片）。</li>
<li><strong>保存目录</strong>：对应 <code>download/</code> 下的子目录，用于分类存放图片。</li>
</ul>

<h3>采集设置</h3>
<ul>
<li><strong>选择 API</strong>：下拉选择要执行的采集源。</li>
<li><strong>等待时间</strong>：每次采集后的停顿秒数（防止请求过快）。</li>
<li><strong>优化模式</strong>：
  <ul>
    <li><strong>有损压缩</strong>：按比例缩放图片，并调整质量参数。</li>
    <li><strong>无损优化</strong>：仅进行 PNG 压缩、渐进式等无损处理，不改变尺寸。</li>
  </ul>
</li>
<li><strong>压缩比例</strong>：缩放比例（0.1~1.0），仅在“有损压缩”模式下生效。</li>
<li><strong>UA 文件</strong>：上传包含 User-Agent 列表的文本文件（每行一个），系统会随机选取。已上传的文件保存在 <code>ua_storage.txt</code>，下次无需重复上传。</li>
</ul>

<h3>运行状态</h3>
<p>实时显示采集日志，包括：</p>
<ul>
<li>分隔符（表示一次完整采集循环开始）</li>
<li>成功日志：请求耗时、原图地址、保存文件名、压缩前后大小、压缩耗时</li>
<li>错误日志：错误信息</li>
</ul>

<h3>控制按钮</h3>
<ul>
<li><strong>开始采集</strong>：启动采集进程（后台运行，页面关闭不影响）。</li>
<li><strong>暂停</strong>：停止当前采集（删除 <code>collect.lock</code> 文件）。</li>
<li><strong>清除缓存文件</strong>：删除 <code>collect.lock</code>、<code>progress.log</code>、<code>error.log</code>，并清空状态显示。</li>
</ul>

<hr>

<h2>API 接口文档</h2>
<p><strong>入口文件</strong>：<code>api.php</code><br>
<strong>默认返回</strong>：随机图片（直接输出图片流，支持缓存）<br>
<strong>支持参数</strong>：</p>

<table>
<thead>
<tr><th>参数</th><th>类型</th><th>说明</th><th>示例</th></tr>
</thead>
<tbody>
<tr><td><code>dir</code></td><td>string</td><td>指定分类目录名（对应 <code>download/</code> 下的子目录）</td><td><code>?dir=test_imgs</code></td></tr>
<tr><td><code>all</code></td><td>int</td><td>设置为 1 时，在所有分类目录中随机选择图片</td><td><code>?all=1</code></td></tr>
<tr><td><code>type</code></td><td>int</td><td>输出类型：1 直接显示（默认），2 强制下载</td><td><code>?dir=test_imgs&amp;type=2</code></td></tr>
<tr><td><code>dir=auto</code></td><td>string</td><td>特殊值：根据 User-Agent 自动选择 pe（移动端）或 pc（PC端）目录</td><td><code>?dir=auto</code></td></tr>
</tbody>
</table>

<h3>调用示例</h3>
<ul>
<li><strong>随机显示 test_imgs 目录下的图片</strong>：<br>
<code>http://你的域名/api.php?dir=test_imgs</code></li>
<li><strong>下载 test_imgs 目录下的图片</strong>：<br>
<code>http://你的域名/api.php?dir=test_imgs&amp;type=2</code></li>
<li><strong>在所有目录中随机抽取图片</strong>：<br>
<code>http://你的域名/api.php?all=1</code></li>
<li><strong>根据设备自动选择目录</strong>（需预先创建 <code>download/pe</code> 和 <code>download/pc</code> 并存入图片）：<br>
<code>http://你的域名/api.php?dir=auto</code></li>
</ul>
<p><strong>注意</strong>：如果指定目录不存在或无图片，API 会返回 JSON 错误信息（HTTP 状态码 404）。</p>

<hr>

<h2>图片压缩类 imgcompress.class.php</h2>
<p>该类用于图片缩放和质量优化，支持 JPEG、PNG、GIF、WebP 格式。主要方法：</p>
<ul>
<li><code>__construct($src, $percent = 1)</code>：初始化，<code>$src</code> 图片路径，<code>$percent</code> 缩放比例。</li>
<li><code>setQuality($type, $value)</code>：设置 JPEG/WebP 质量（0-100）或 PNG 压缩等级（0-9）。</li>
<li><code>setProgressive(true/false)</code>：是否启用渐进式 JPEG。</li>
<li><code>setPNGCompression($level)</code>：设置 PNG 压缩级别。</li>
<li><code>enableSharpen(true/false)</code>：是否启用锐化。</li>
<li><code>setSharpenIntensity($intensity)</code>：设置锐化强度（0.1~2.0）。</li>
<li><code>compressImg($saveName)</code>：执行压缩并保存到 <code>$saveName</code>。</li>
</ul>
<p>后台采集时根据配置自动调用此类进行图片处理。</p>

<hr>

<h2>目录结构与文件说明</h2>
<table>
<thead><tr><th>文件</th><th>作用</th></tr></thead>
<tbody>
<tr><td><code>admin.php</code></td><td>后台管理界面（安装后建议重命名）</td></tr>
<tr><td><code>api.php</code></td><td>图片输出 API 接口</td></tr>
<tr><td><code>imgcompress.class.php</code></td><td>图片压缩处理类</td></tr>
<tr><td><code>index.html</code></td><td>项目默认首页（仅显示欢迎信息）</td></tr>
<tr><td><code>install.php</code></td><td>安装向导，引导完成配置和清理</td></tr>
<tr><td><code>download/</code></td><td>图片存储根目录，自动创建子分类目录</td></tr>
<tr><td><code>api_config.json</code></td><td>保存 API 配置（自动生成）</td></tr>
<tr><td><code>ua_storage.txt</code></td><td>保存上传的 User-Agent 列表（自动生成）</td></tr>
<tr><td><code>collect.lock</code></td><td>采集运行锁文件（存在时表示采集进行中）</td></tr>
<tr><td><code>progress.log</code></td><td>采集进度日志（JSON 格式）</td></tr>
<tr><td><code>error.log</code></td><td>错误日志（文本格式）</td></tr>
</tbody>
</table>

<hr>

<h2>安全建议</h2>
<ol>
<li><strong>重命名后台文件</strong>：安装向导已强制要求重命名 <code>admin.php</code>，请使用复杂且不易猜测的文件名。</li>
<li><strong>设置目录权限</strong>：确保 <code>download/</code> 目录可写，但禁止通过 Web 直接访问（可添加 <code>.htaccess</code> 或 Nginx 配置）。</li>
<li><strong>定期清理日志</strong>：长时间运行后，<code>progress.log</code> 可能较大，可通过后台“清除缓存文件”按钮清理。</li>
<li><strong>限制 API 访问</strong>：如不希望公开 API，可在 <code>api.php</code> 中增加 IP 白名单或密钥验证。</li>
<li><strong>备份配置</strong>：<code>api_config.json</code> 和 <code>ua_storage.txt</code> 是重要数据，请定期备份。</li>
</ol>

<hr>

<h2>常见问题</h2>

<h4>Q：采集时提示“请上传有效的UA文件”怎么办？</h4>
<p>A：确保上传的 txt 文件每行一个 User-Agent，不能有空行。可参考以下格式：</p>
<pre><code>Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36
Mozilla/5.0 (iPhone; CPU iPhone OS 14_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.0.3 Mobile/15E148 Safari/604.1</code></pre>

<h4>Q：采集到的图片无法显示或格式错误？</h4>
<p>A：请检查 API 返回的 URL 是否为可直接下载的图片直链，部分图床返回的是 HTML 页面，需调整 API 地址。</p>

<h4>Q：为什么采集一段时间后自动停止？</h4>
<p>A：可能由于 PHP 执行超时或内存限制，可尝试在 <code>admin.php</code> 开头增加 <code>set_time_limit(0)</code> 和 <code>ini_set('memory_limit','512M')</code>。</p>

<h4>Q：如何手动停止采集？</h4>
<p>A：点击后台“暂停”按钮，或删除项目目录下的 <code>collect.lock</code> 文件。</p>

<h4>Q：API 接口返回 404 错误？</h4>
<p>A：检查请求的目录名是否存在且该目录下至少有一张图片。可使用 <code>?all=1</code> 测试所有目录。</p>

<hr>

<h2>版权与许可</h2>
<p>本项目遵循 <strong>BSD 3-Clause License</strong> 开源协议，允许自由使用、修改和分发，但需保留版权声明。<br>
版权所有 © 2025 FastNow Studio</p>

<hr>

<h2>更新日志</h2>

<h3>v1.0 (2026-02-19)</h3>
<ul>
<li>初始版本发布</li>
<li>支持多 API 管理、图片压缩、实时日志、安装向导</li>
</ul>

<hr>
<p><strong>文档最后更新：2026年2月</strong></p>
