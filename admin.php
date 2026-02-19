<?php
require_once 'imgcompress.class.php';

define('API_CONFIG_FILE', 'api_config.json');
define('LOCK_FILE', 'collect.lock');
define('UA_FILE', 'ua_storage.txt');
define('BASE_DIR', './download/');
define('PROGRESS_FILE', 'progress.log');
define('ERROR_LOG', 'error.log');

if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // 保存API配置
    if ($_GET['action'] === 'save_api' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        parse_str(file_get_contents("php://input"), $_POST);
        $originalName = trim($_POST['originalName'] ?? '');
        $config = [
            'name' => trim($_POST['name']),
            'url' => filter_var(trim($_POST['url']), FILTER_VALIDATE_URL),
            'directory' => preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['directory'])
        ];
        
        if (!$config['url']) die(json_encode(['success' => false, 'message' => 'API地址无效']));
        if (empty($config['name'])) die(json_encode(['success' => false, 'message' => 'API名称不能为空']));

        $apis = file_exists(API_CONFIG_FILE) ? json_decode(file_get_contents(API_CONFIG_FILE), true) : [];

        if (!empty($originalName)) {
            if (!isset($apis[$originalName])) die(json_encode(['success' => false, 'message' => '原始API不存在']));
            if ($originalName !== $config['name'] && isset($apis[$config['name']])) {
                die(json_encode(['success' => false, 'message' => '新名称已被使用']));
            }
            unset($apis[$originalName]);
        } else {
            if (isset($apis[$config['name']])) die(json_encode(['success' => false, 'message' => 'API名称已存在']));
        }

        $apis[$config['name']] = $config;
        file_put_contents(API_CONFIG_FILE, json_encode($apis, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        die(json_encode(['success' => true]));
    }

    // 获取API列表
    if ($_GET['action'] === 'get_apis') {
        $apis = file_exists(API_CONFIG_FILE) ? json_decode(file_get_contents(API_CONFIG_FILE), true) : [];
        die(json_encode(array_values($apis)));
    }

    // 删除API配置
    if ($_GET['action'] === 'delete_api' && isset($_POST['name'])) {
        $apis = file_exists(API_CONFIG_FILE) ? json_decode(file_get_contents(API_CONFIG_FILE), true) : [];
        unset($apis[$_POST['name']]);
        file_put_contents(API_CONFIG_FILE, json_encode($apis, JSON_PRETTY_PRINT));
        die(json_encode(['success' => true]));
    }

    // 获取采集进度
    if ($_GET['action'] === 'get_progress') {
        $progress = file_exists(PROGRESS_FILE) ? json_decode(file_get_contents(PROGRESS_FILE), true) : [];
        die(json_encode($progress));
    }

    // 清除缓存文件
    if ($_GET['action'] === 'clear_cache') {
        $filesToDelete = [LOCK_FILE, PROGRESS_FILE, ERROR_LOG];
        $success = true;
        foreach ($filesToDelete as $file) {
            if (file_exists($file)) {
                if (!unlink($file)) $success = false;
            }
        }
        die(json_encode(['success' => $success]));
    }

    // 图片采集主逻辑
    if ($_GET['action'] === 'collect' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        ignore_user_abort(true);
        set_time_limit(0);
        
        if (file_exists(LOCK_FILE)) die(json_encode(['success' => false, 'message' => '采集已在运行中']));
        file_put_contents(LOCK_FILE, time());
        file_put_contents(PROGRESS_FILE, json_encode([]));

        try {
            $config = json_decode($_POST['api_config'], true);
            $targetDir = BASE_DIR . $config['directory'] . '/';
            if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
                throw new Exception("无法创建目录: $targetDir");
            }

            // 加载UA列表
            $uaList = [];
            if (!empty($_FILES['ua_file']['tmp_name'])) {
                $uaContent = file_get_contents($_FILES['ua_file']['tmp_name']);
                file_put_contents(UA_FILE, $uaContent);
            }
            if (file_exists(UA_FILE)) {
                $uaList = explode("\n", file_get_contents(UA_FILE));
                $uaList = array_filter(array_map('trim', $uaList));
            }
            if (empty($uaList)) throw new Exception("请上传有效的UA文件");

            // 主采集循环
            $counter = 1;
            while (file_exists(LOCK_FILE)) {
                // 添加分隔符
                $progress = json_decode(file_get_contents(PROGRESS_FILE), true);
                $progress[] = ['type' => 'separator', 'number' => $counter];
                file_put_contents(PROGRESS_FILE, json_encode($progress));

                $startTime = microtime(true);
                try {
                    // API请求
                    $ch = curl_init($config['url']);
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_USERAGENT => $uaList[array_rand($uaList)],
                        CURLOPT_HEADER => true,
                        CURLOPT_TIMEOUT => 30
                    ]);
                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $redirectUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                    $requestDuration = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 2);
                    curl_close($ch);

                    if ($httpCode != 200) throw new Exception("API请求失败，HTTP状态码：$httpCode");

                    // 下载图片
                    $imageData = file_get_contents($redirectUrl);
                    if ($imageData === false) throw new Exception("图片下载失败");

                    // 验证图片类型
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->buffer($imageData);
                    $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    if (!in_array($mime, $allowedMime)) throw new Exception("不支持的图片格式: $mime");

                    // 保存原始图片
                    $ext = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp'
                    ][$mime];
                    $filename = uniqid() . '_' . substr(md5(time()), 0, 8) . ".$ext";
                    $savePath = $targetDir . $filename;
                    if (!file_put_contents($savePath, $imageData)) throw new Exception("图片保存失败");
                    $originalSize = round(filesize($savePath) / 1024, 2);

                    // 压缩处理
                    $processedSize = $originalSize;
                    $compressTime = 0;
                    if ($_POST['enable_compress'] === 'true') {
                        $compressStart = microtime(true);
                        try {
                            $ratio = max(0.1, min(1.0, floatval($_POST['compress_ratio'])));
                            $compressor = new imgcompress($savePath, $ratio);
                            
                            // 根据优化模式处理
                            if ($_POST['optimize_mode'] === 'lossless') {
                                // 无损优化配置
                                $compressor->setQuality('jpeg', 90);
                                $compressor->setPNGCompression(9);
                                $compressor->enableSharpen(false);
                                $compressor->setProgressive(true);
                                $compressor->compressImg($savePath); // 执行无损优化
                            } else {
                                // 原有有损压缩逻辑
                                switch($mime) {
                                    case 'image/jpeg':
                                        $compressor->setQuality('jpeg', 75);
                                        $compressor->setProgressive(true);
                                        break;
                                    case 'image/webp':
                                        $compressor->setQuality('webp', 80);
                                        break;
                                    case 'image/png':
                                        $compressor->setPNGCompression(9);
                                        $compressor->enableSharpen(false);
                                        break;
                                }
                                $compressor->compressImg($savePath);
                            }
                            
                            clearstatcache(true, $savePath);
                            $processedSize = round(filesize($savePath) / 1024, 2);
                        } catch (Exception $e) {
                            throw new Exception("处理失败: " . $e->getMessage());
                        }
                        $compressTime = round(microtime(true) - $compressStart, 2);
                    }

                    // 记录成功日志
                    $logEntry = [
                        'type' => 'log',
                        'time' => date('H:i:s'),
                        'duration' => $requestDuration,
                        'url' => $redirectUrl,
                        'filename' => $filename,
                        'original_size' => $originalSize,
                        'processed_size' => $processedSize,
                        'compress_time' => $compressTime
                    ];
                    $progress = json_decode(file_get_contents(PROGRESS_FILE), true);
                    $progress[] = $logEntry;
                    file_put_contents(PROGRESS_FILE, json_encode($progress));

                } catch (Exception $e) {
                    // 记录错误日志
                    $errorLog = [
                        'type' => 'error',
                        'time' => date('H:i:s'),
                        'message' => $e->getMessage()
                    ];
                    $progress = json_decode(file_get_contents(PROGRESS_FILE), true);
                    $progress[] = $errorLog;
                    file_put_contents(PROGRESS_FILE, json_encode($progress));
                }

                sleep(max(1, intval($_POST['wait_time'])));
                $counter++;
            }
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            file_put_contents(ERROR_LOG, date('[Y-m-d H:i:s] ') . $e->getMessage() . PHP_EOL, FILE_APPEND);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } finally {
            if (file_exists(LOCK_FILE)) unlink(LOCK_FILE);
        }
        exit;
    }

    // 暂停采集
    if ($_GET['action'] === 'stop') {
        if (file_exists(LOCK_FILE)) {
            unlink(LOCK_FILE);
            die(json_encode(['success' => true]));
        }
        die(json_encode(['success' => false]));
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>图片采集系统</title>
    <style>
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .section { margin-bottom: 20px; border: 1px solid #ddd; padding: 15px; }
        #apiList .api-item { display: flex; justify-content: space-between; margin: 5px 0; padding: 5px; border-bottom: 1px solid #eee; }
        #status { height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #ccc; }
        .separator { color: #666; margin: 10px 0; text-align: center; font-weight: bold; }
        .log-entry { margin: 8px 0; padding: 5px; border-left: 3px solid #4CAF50; background: #f8f8f8; }
        .error-entry { border-left-color: #f44336; background: #ffe6e6; }
        .size-change { color: #2196F3; font-weight: bold; }
        a { color: #06c; text-decoration: none; }
        a:hover { text-decoration: underline; }
        input[type="range"] { vertical-align: middle; }
        button { padding: 5px 10px; margin: 2px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="section">
            <h2>API管理</h2>
            <div id="apiList"></div>
            <form id="apiForm">
                <input type="hidden" name="originalName" id="originalName">
                <input type="text" name="name" placeholder="API名称" required>
                <input type="url" name="url" placeholder="API地址" required>
                <input type="text" name="directory" placeholder="保存目录" required>
                <button type="button" onclick="saveApi()">添加API</button>
            </form>
        </div>

        <div class="section">
            <h2>采集设置</h2>
            <form id="collectForm">
                <div>
                    <label>选择API：</label>
                    <select id="apiSelect" required></select>
                </div>
                <div>
                    <label>等待时间（秒）：</label>
                    <input type="number" id="wait_time" value="0" min="0" required>
                </div>
                <div>
                    <label>优化模式：</label>
                    <select id="optimize_mode">
                        <option value="lossy">有损压缩</option>
                        <option value="lossless">无损优化</option>
                    </select>
                </div>
                <div>
                    <label>启用压缩：</label>
                    <input type="checkbox" id="enable_compress" checked>
                    <input type="range" id="compress_ratio" min="0.1" max="1" step="0.1" value="0.7">
                    <span id="ratioValue">0.7</span>
                </div>
                <div>
                    <label>UA文件（可选更新）：</label>
                    <input type="file" id="ua_file" accept=".txt">
                </div>
                <button type="button" onclick="toggleCollect()" id="collectBtn">开始采集</button>
                <button type="button" onclick="stopCollect()" id="stopBtn">暂停</button>
            </form>
        </div>

        <div class="section">
            <h3>运行状态</h3>
            <button type="button" onclick="clearCache()">清除缓存文件</button>
            <div id="status"></div>
        </div>
    </div>
    <script>
        let isCollecting = false;
        let abortController = null;
        let lastProgressCount = 0;

        // API管理功能
        function loadApis() {
            fetch('?action=get_apis')
                .then(res => res.json())
                .then(apis => {
                    const select = document.getElementById('apiSelect');
                    select.innerHTML = apis.map(api => 
                        `<option value="${api.name}">${api.name}</option>`
                    );
                    
                    const listDiv = document.getElementById('apiList');
                    listDiv.innerHTML = apis.map(api => `
                        <div class="api-item">
                            <span>${api.name} - ${api.url}</span>
                            <div>
                                <button onclick="editApi('${api.name}')">编辑</button>
                                <button onclick="deleteApi('${api.name}')">删除</button>
                            </div>
                        </div>
                    `).join('');
                });
        }

        function saveApi() {
            const form = document.getElementById('apiForm');
            const formData = new URLSearchParams(new FormData(form));

            fetch('?action=save_api', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) throw new Error(data.message);
                loadApis();
                form.reset();
                document.getElementById('originalName').value = '';
                form.querySelector('button').textContent = '添加API';
            })
            .catch(error => alert(`操作失败: ${error.message}`));
        }

        function deleteApi(name) {
            if (!confirm('确定要删除这个API吗？')) return;
            const formData = new URLSearchParams();
            formData.append('name', name);

            fetch('?action=delete_api', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: formData
            })
            .then(response => response.json())
            .then(() => loadApis())
            .catch(error => alert(error.message));
        }

        function editApi(name) {
            fetch('?action=get_apis')
                .then(res => res.json())
                .then(apis => {
                    const api = apis.find(a => a.name === name);
                    if (!api) return;

                    document.getElementById('originalName').value = api.name;
                    document.querySelector('input[name="name"]').value = api.name;
                    document.querySelector('input[name="url"]').value = api.url;
                    document.querySelector('input[name="directory"]').value = api.directory;
                    document.querySelector('#apiForm button').textContent = '更新API';
                    document.getElementById('apiForm').scrollIntoView({ behavior: 'smooth' });
                });
        }

        // 采集控制功能
        async function toggleCollect() {
            if (isCollecting) return;
            
            const apiName = document.getElementById('apiSelect').value;
            const apis = await fetch('?action=get_apis').then(res => res.json());
            const apiConfig = apis.find(a => a.name === apiName);
            
            const formData = new FormData();
            formData.append('api_config', JSON.stringify(apiConfig));
            formData.append('wait_time', document.getElementById('wait_time').value);
            formData.append('optimize_mode', document.getElementById('optimize_mode').value);
            formData.append('enable_compress', document.getElementById('enable_compress').checked);
            formData.append('compress_ratio', document.getElementById('compress_ratio').value);
            
            const uaFile = document.getElementById('ua_file').files[0];
            if (uaFile) formData.append('ua_file', uaFile);

            isCollecting = true;
            lastProgressCount = 0;
            document.getElementById('collectBtn').disabled = true;
            document.getElementById('stopBtn').disabled = false;
            
            abortController = new AbortController();
            
            fetch('?action=collect', {
                method: 'POST',
                body: formData,
                signal: abortController.signal
            })
            .then(response => response.json())
            .then(data => {
                updateStatus(data);
            })
            .catch(err => {
                updateStatus({success: false, message: '采集已中断'});
            })
            .finally(() => {
                isCollecting = false;
                document.getElementById('collectBtn').disabled = false;
                document.getElementById('stopBtn').disabled = true;
            });
        }

        function stopCollect() {
            if (abortController) abortController.abort();
            fetch('?action=stop');
        }

        // 状态更新功能
        function updateProgress() {
            fetch('?action=get_progress')
                .then(res => res.json())
                .then(logs => {
                    const statusDiv = document.getElementById('status');
                    if(logs.length > lastProgressCount) {
                        logs.slice(lastProgressCount).forEach(log => {
                            let entry;
                            if (log.type === 'separator') {
                                entry = `<div class="separator">----------- (${log.number}) ------------</div>`;
                            } else if (log.type === 'error') {
                                entry = `<div class="error-entry">[${log.time}] 错误: ${log.message}</div>`;
                            } else {
                                entry = `
                                    <div class="log-entry">
                                        [${log.time}] 请求耗时: ${log.duration}s<br>
                                        原图地址: <a href="${log.url}" target="_blank">${log.url}</a><br>
                                        保存文件名: ${log.filename}<br>
                                        大小: <span class="size-change">${log.original_size}KB → ${log.processed_size}KB</span><br>
                                        压缩耗时: ${log.compress_time}s
                                    </div>
                                `;
                            }
                            statusDiv.innerHTML += entry;
                        });
                        lastProgressCount = logs.length;
                        statusDiv.scrollTop = statusDiv.scrollHeight;
                    }
                });
        }

        // 清除缓存文件
        function clearCache() {
            if (!confirm('确定要清除所有缓存文件和日志吗？')) return;
            fetch('?action=clear_cache')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('缓存文件已删除！');
                        document.getElementById('status').innerHTML = '';
                        lastProgressCount = 0;
                    }
                })
                .catch(err => alert('清除失败：' + err));
        }

        // 初始化
        document.addEventListener('DOMContentLoaded', () => {
            loadApis();
            setInterval(updateProgress, 500);
        });
        document.getElementById('compress_ratio').addEventListener('input', function(e) {
            document.getElementById('ratioValue').textContent = e.target.value;
        });
    </script>
</body>
</html>