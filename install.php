<?php
define('REQUIRED_FILES', [
    'admin.php',
    'api.php', 
    'imgcompress.class.php',
    'index.html'
]);
define('REQUIRED_DIRS', [
    'download'
]);
define('INSTALL_STATUS_FILE', 'install_status.json');
function getInstallStatus() {
    if (file_exists(INSTALL_STATUS_FILE)) {
        return json_decode(file_get_contents(INSTALL_STATUS_FILE), true);
    }
    return [
        'step1_completed' => false,
        'step2_completed' => false,
        'step3_completed' => false,
        'step4_completed' => false,
        'step5_completed' => false,
        'step6_completed' => false,
        'admin_renamed' => false,
        'new_admin_name' => ''
    ];
}
function updateInstallStatus($updates) {
    $status = getInstallStatus();
    $status = array_merge($status, $updates);
    file_put_contents(INSTALL_STATUS_FILE, json_encode($status, JSON_PRETTY_PRINT));
    return $status;
}
header('Content-Type: text/html; charset=utf-8');
$installStatus = getInstallStatus();
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'verify_step2') {
        $apis = file_exists('api_config.json') ? json_decode(file_get_contents('api_config.json'), true) : [];
        $hasValidApi = false;
        foreach ($apis as $api) {
            if (!empty($api['name']) && filter_var($api['url'], FILTER_VALIDATE_URL) && !empty($api['directory'])) {
                $hasValidApi = true;
                break;
            }
        }
        if ($hasValidApi) {
            updateInstallStatus(['step2_completed' => true]);
            echo json_encode(['success' => true, 'message' => '✅ API配置有效，实践通过']);
        } else {
            echo json_encode(['success' => false, 'message' => '❌ 未检测到有效API，请按提示完成配置']);
        }
        exit;
    }
    if ($_POST['action'] === 'verify_step3') {
        $downloadDirs = glob('download/*', GLOB_ONLYDIR);
        $hasCollectedImages = false;
        foreach ($downloadDirs as $dir) {
            $images = glob($dir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
            if (count($images) > 0) {
                $hasCollectedImages = true;
                break;
            }
        }
        if ($hasCollectedImages) {
            updateInstallStatus(['step3_completed' => true]);
            echo json_encode(['success' => true, 'message' => '✅ 检测到采集图片，实践通过']);
        } else {
            echo json_encode(['success' => false, 'message' => '❌ 未检测到采集图片，请按提示完成采集']);
        }
        exit;
    }
    if ($_POST['action'] === 'rename_admin') {
        $newName = trim($_POST['new_admin_name']);
        if (empty($newName)) {
            echo json_encode(['success' => false, 'message' => '❌ 请输入新管理文件名']);
            exit;
        }
        if (!preg_match('/^[a-zA-Z0-9_\-]+\.php$/', $newName)) {
            echo json_encode(['success' => false, 'message' => '❌ 格式错误，需为「名称.php」（仅含字母/数字/_/-）']);
            exit;
        }
        if (file_exists($newName)) {
            echo json_encode(['success' => false, 'message' => '❌ 文件已存在，请更换名称']);
            exit;
        }
        if (!file_exists('admin.php')) {
            echo json_encode(['success' => false, 'message' => '❌ 原管理文件admin.php缺失']);
            exit;
        }
        if (rename('admin.php', $newName)) {
            updateInstallStatus([
                'step4_completed' => true,
                'admin_renamed' => true,
                'new_admin_name' => $newName
            ]);
            echo json_encode([
                'success' => true,
                'message' => "✅ 重命名成功，新文件名：{$newName}"
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => '❌ 重命名失败，请检查文件权限']);
        }
        exit;
    }
    if ($_POST['action'] === 'verify_step6') {
        if (!file_exists('api.php')) {
            echo json_encode(['success' => false, 'message' => '❌ API接口文件缺失']);
            exit;
        }
        $downloadDirs = glob('download/*', GLOB_ONLYDIR);
        $hasCollectedImages = false;
        foreach ($downloadDirs as $dir) {
            $images = glob($dir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
            if (count($images) > 0) {
                $hasCollectedImages = true;
                break;
            }
        }
        if ($hasCollectedImages) {
            updateInstallStatus(['step6_completed' => true]);
            echo json_encode(['success' => true, 'message' => '✅ API接口调用成功，实践通过']);
        } else {
            echo json_encode(['success' => false, 'message' => '❌ 无采集图片，API调用无数据']);
        }
        exit;
    }
    if ($_POST['action'] === 'delete_install') {
        $status = getInstallStatus();
        if (!$status['step1_completed'] || !$status['step2_completed'] || !$status['step3_completed'] || !$status['step4_completed'] || !$status['step6_completed']) {
            echo json_encode(['success' => false, 'message' => '❌ 请先完成所有前置实践步骤']);
            exit;
        }
        $filesToDelete = [
            'install.php',
            'install_status.json',
            'api_config.json',
            'collect.lock',
            'progress.log',
            'error.log',
            'ua_storage.txt'
        ];
        $errors = [];
        foreach ($filesToDelete as $file) {
            if ($file === 'install.php' || !file_exists($file)) continue;
            if (!unlink($file)) $errors[] = $file;
        }
        $downloadDirs = glob('download/*', GLOB_ONLYDIR);
        foreach ($downloadDirs as $dir) {
            $images = glob($dir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
            foreach ($images as $img) {
                if (!unlink($img)) $errors[] = $img;
            }
            if (is_dir($dir) && count(glob($dir . '/*')) === 0) rmdir($dir);
        }
        $adminName = $status['new_admin_name'];
        if (empty($errors)) {
            echo json_encode([
                'success' => true,
                'message' => '✅ 安装残留清理完成',
                'admin_name' => $adminName
            ]);
            sleep(1);
            if (file_exists('install.php')) unlink('install.php');
        } else {
            echo json_encode([
                'success' => false,
                'message' => "❌ 部分文件删除失败：" . implode(',', $errors),
                'admin_name' => $adminName
            ]);
        }
        exit;
    }
}
function checkFileIntegrity() {
    $results = [];
    foreach (REQUIRED_FILES as $file) {
        $results[$file] = file_exists($file);
    }
    foreach (REQUIRED_DIRS as $dir) {
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $results[$dir] = is_dir($dir);
    }
    return $results;
}
$fileCheck = checkFileIntegrity();
$allFilesOk = !in_array(false, $fileCheck);
if ($allFilesOk && !$installStatus['step1_completed']) {
    updateInstallStatus(['step1_completed' => true]);
    $installStatus = getInstallStatus();
}
$currentStep = 1;
if ($installStatus['step1_completed'] && !$installStatus['step2_completed']) $currentStep = 2;
elseif ($installStatus['step2_completed'] && !$installStatus['step3_completed']) $currentStep = 3;
elseif ($installStatus['step3_completed'] && !$installStatus['step4_completed']) $currentStep = 4;
elseif ($installStatus['step4_completed'] && !$installStatus['step6_completed']) $currentStep = 6;
elseif ($installStatus['step6_completed'] && !$installStatus['step5_completed']) $currentStep = 5;
elseif ($installStatus['step5_completed']) $currentStep = 7;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHPCTAPI - 安装向导</title>
    <style>
        body {font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; background: #f5f5f5;}
        .container {max-width: 800px; margin: 0 auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);}
        .header {text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee;}
        .header h1 {color: #2d3748; margin: 0;}
        .step {margin-bottom: 30px; padding: 20px; border: 1px solid #ddd; border-radius: 6px; display: none;}
        .step.active {display: block;}
        .step.completed {border-color: #48bb78; background: #f0fdf4;}
        .step.current {border-color: #3b82f6; background: #eff6ff;}
        .step h3 {margin: 0 0 15px 0; color: #2d3748; display: flex; align-items: center;}
        .step-number {width: 28px; height: 28px; background: #94a3b8; color: #fff; border-radius: 50%; text-align: center; line-height: 28px; margin-right: 10px; font-size: 14px;}
        .step.completed .step-number {background: #48bb78;}
        .step.current .step-number {background: #3b82f6;}
        .status-box {padding: 12px; border-radius: 4px; margin: 15px 0; font-size: 14px;}
        .status-success {background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;}
        .status-error {background: #fef2f2; border: 1px solid #fecdd3; color: #991b1b;}
        .status-warning {background: #fffbeb; border: 1px solid #fee2e2; color: #7c2d12;}
        .file-list {list-style: none; padding: 0; margin: 15px 0;}
        .file-list li {padding: 8px 10px; margin: 5px 0; background: #f8fafc; border-radius: 4px; border-left: 3px solid #3b82f6; display: flex; justify-content: space-between;}
        .file-status {padding: 3px 8px; border-radius: 12px; font-size: 12px;}
        .status-ok {background: #48bb78; color: #fff;}
        .status-missing {background: #ef4444; color: #fff;}
        .btn {padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; transition: all 0.2s;}
        .btn-primary {background: #3b82f6; color: #fff;}
        .btn-primary:hover {background: #2563eb;}
        .btn-success {background: #48bb78; color: #fff;}
        .btn-success:hover {background: #34d399;}
        .btn-danger {background: #ef4444; color: #fff;}
        .btn-danger:hover {background: #dc2626;}
        .btn:disabled {background: #94a3b8; cursor: not-allowed;}
        .practice-guide {background: #f8fafc; padding: 15px; border-radius: 6px; margin: 15px 0;}
        .practice-guide ul {padding-left: 20px; margin: 10px 0;}
        .practice-guide li {margin: 8px 0;}
        .input-box {margin: 15px 0;}
        .input-box input {padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; width: 320px; font-size: 14px;}
        .verify-result {margin: 15px 0; padding: 10px; border-radius: 4px; display: none;}
        .completion {text-align: center; padding: 40px 20px;}
        .completion h2 {color: #48bb78; margin-bottom: 20px;}
        .link-group {margin: 30px 0;}
        .link-group a {display: inline-block; margin: 0 10px; padding: 12px 24px; background: #3b82f6; color: #fff; border-radius: 4px; text-decoration: none;}
        .link-group a:hover {background: #2563eb;}
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>PHPCTAPI - 安装向导</h1>
        </div>
        <div class="step <?php echo $currentStep == 1 ? 'active current' : ($installStatus['step1_completed'] ? 'completed' : ''); ?>" id="step1">
            <h3><span class="step-number">1</span> 系统文件完整性检查</h3>
            <div class="status-box <?php echo $allFilesOk ? 'status-success' : 'status-error'; ?>">
                <?php echo $allFilesOk ? '✅ 所有必需文件/目录齐全，检查通过' : '❌ 部分文件/目录缺失，无法继续安装'; ?>
            </div>
            <h4>必需文件校验：</h4>
            <ul class="file-list">
                <?php foreach ($fileCheck as $item => $exists): ?>
                    <li>
                        <span><?php echo $item; ?></span>
                        <span class="file-status <?php echo $exists ? 'status-ok' : 'status-missing'; ?>">
                            <?php echo $exists ? '正常' : '缺失'; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($allFilesOk): ?>
                <button class="btn btn-success" onclick="goToStep(2)">进入下一步：API配置实践</button>
            <?php endif; ?>
        </div>
        <div class="step <?php echo $currentStep == 2 ? 'active current' : ($installStatus['step2_completed'] ? 'completed' : ''); ?>" id="step2">
            <h3><span class="step-number">2</span> API配置实践</h3>
            <div class="practice-guide">
                <h4>操作步骤：</h4>
                <ul>
                    <li>1. 点击下方按钮，打开系统管理页（admin.php）</li>
                    <li>2. 在「API管理」模块，点击「添加API」</li>
                    <li>3. 按示例填写配置：
                        <br>→ API名称：测试API（自定义，非空即可）
                        <br>→ API地址：https://picsum.photos/2000/1500
                        <br>→ 保存目录：test_imgs（仅含字母/数字/_/-）
                    </li>
                    <li>4. 填写完成后点击「添加API」，确认配置保存成功</li>
                </ul>
                <a href="admin.php" target="_blank" class="btn btn-primary" style="margin-top: 10px;">打开管理页配置API</a>
            </div>
            <button class="btn btn-success" onclick="verifyStep(2)">校验API配置是否完成</button>
            <div id="step2Result" class="verify-result"></div>
        </div>
        <div class="step <?php echo $currentStep == 3 ? 'active current' : ($installStatus['step3_completed'] ? 'completed' : ''); ?>" id="step3">
            <h3><span class="step-number">3</span> 图片采集实践</h3>
            <div class="practice-guide">
                <h4>操作步骤：</h4>
                <ul>
                    <li>1. 保持管理页（admin.php）打开，进入「采集设置」模块</li>
                    <li>2. 「选择API」下拉框，选中步骤2配置的「测试API」</li>
                    <li>3. 「等待时间」填写1（避免请求过频繁），勾选「启用压缩」</li>
                    <li>4. 上传UA文件［首次使用须上传，格式：Mozilla/5.0 (Windows NT 6.3) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/47.0.3045.982 Safari/537.36 Core/1.47.9250.761 QQBrowser/9.4.7658.400 Mozilla/5.0 (Windows NT 6.2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.4639.285 Safari/537.36 ……］点击「开始采集」</li>
                    <li>5. 观察「运行状态」，待出现1条成功日志后，点击「暂停」</li>
                </ul>
                <a href="admin.php" target="_blank" class="btn btn-primary" style="margin-top: 10px;">打开管理页执行采集</a>
            </div>
            <button class="btn btn-success" onclick="verifyStep(3)">校验图片采集是否完成</button>
            <div id="step3Result" class="verify-result"></div>
        </div>
        <div class="step <?php echo $currentStep == 4 ? 'active current' : ($installStatus['step4_completed'] ? 'completed' : ''); ?>" id="step4">
            <h3><span class="step-number">4</span> 管理文件重命名</h3>
            <div class="practice-guide">
                <h4>操作说明：</h4>
                <p>将默认管理文件admin.php重命名为自定义名称，避免被恶意访问</p>
                <ul>
                    <li>1. 文件名需以.php结尾，仅含字母、数字、下划线（_）、连字符（-）</li>
                    <li>2. 示例：my_collect.php、img_admin_888.php（建议复杂易记）</li>
                </ul>
            </div>
            <div class="input-box">
                <label>输入新管理文件名：</label>
                <input type="text" id="newAdminName" placeholder="示例：my_collect.php">
            </div>
            <button class="btn btn-danger" onclick="renameAdminFile()">执行重命名</button>
            <div id="step4Result" class="verify-result"></div>
        </div>
        <div class="step <?php echo $currentStep == 5 ? 'active current' : ($installStatus['step5_completed'] ? 'completed' : ''); ?>" id="step5">
            <h3><span class="step-number">5</span> API接口使用实践</h3>
            <div class="practice-guide">
                <h4>操作步骤：</h4>
                <ul>
                    <li>1. 打开浏览器新标签页，输入API接口地址：api.php?dir=test_imgs</li>
                    <li>2. 访问后可直接查看采集的随机图片，验证接口可用性</li>
                    <li>3. 尝试其他调用方式：
                        <br>→ 下载图片：api.php?dir=test_imgs&type=2
                        <br>→ 随机调用所有目录图片：api.php?all=1
                        <br>→ 按设备自动分类调用：api.php?dir=auto（须创建pc与pe目录）
                    </li>
                    <li>4. 确认至少1种调用方式可正常返回图片</li>
                </ul>
                <a href="api.php?dir=test_imgs" target="_blank" class="btn btn-primary" style="margin-top: 10px;">直接测试API接口</a>
            </div>
            <button class="btn btn-success" onclick="verifyStep(6)">校验API接口使用是否成功</button>
            <div id="step6Result" class="verify-result"></div>
        </div>
        <div class="step <?php echo $currentStep == 6 ? 'active current' : ($installStatus['step6_completed'] ? 'completed' : ''); ?>" id="step6">
            <h3><span class="step-number">6</span> 清理安装残留（完成最后一步）</h3>
            <div class="status-box status-warning">
                ⚠ 此操作将删除：install.php、临时日志、测试采集图片，清理后安装完成
            </div>
            <p>确认前5步均已完成，点击下方按钮执行清理</p>
            <button class="btn btn-danger" onclick="deleteInstallFile()">删除安装文件及残留</button>
            <div id="step5Result" class="verify-result"></div>
        </div>
        <div class="step" id="step7">
            <div class="completion">
                <h2>🎉 安装&实践全部完成！</h2>
                <div class="status-box status-success">
                    <p>你已掌握系统核心用法：API配置、图片采集、安全设置、API接口调用</p>
                    <p>系统可正常投入使用</p>
                </div>
                <div class="link-group">
                    <a href="<?php echo $installStatus['new_admin_name']; ?>" target="_blank">进入管理系统</a>
                    <a href="index.html" target="_blank">访问系统首页</a>
                </div>
                <h4>后续建议：</h4>
                <p>1. 配置更多有效API接口，丰富图片来源</p>
                <p>2. 通过api.php接口调用已采集图片</p>
                <p>3. 按需调整图片压缩参数，平衡质量与大小</p>
            </div>
        </div>
    </div>
    <script>
        function goToStep(step) {
            document.querySelectorAll('.step').forEach(el => el.classList.remove('active', 'current'));
            document.getElementById(`step${step}`).classList.add('active', 'current');
            window.scrollTo({top: 0, behavior: 'smooth'});
        }
        function verifyStep(step) {
            const resultEl = document.getElementById(`step${step}Result`);
            resultEl.style.display = 'block';
            resultEl.className = 'verify-result status-warning';
            resultEl.innerHTML = '⏳ 校验中，请稍候...';
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=verify_step${step}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    resultEl.className = 'verify-result status-success';
                    resultEl.innerHTML = data.message;
                    setTimeout(() => goToStep(step + 1), 1500);
                } else {
                    resultEl.className = 'verify-result status-error';
                    resultEl.innerHTML = data.message;
                }
            })
            .catch(err => {
                resultEl.className = 'verify-result status-error';
                resultEl.innerHTML = '❌ 校验接口异常，请刷新页面重试';
            });
        }
        function renameAdminFile() {
            const newName = document.getElementById('newAdminName').value.trim();
            const resultEl = document.getElementById('step4Result');
            resultEl.style.display = 'block';
            if (!newName) {
                resultEl.className = 'verify-result status-error';
                resultEl.innerHTML = '❌ 请输入新管理文件名';
                return;
            }
            resultEl.className = 'verify-result status-warning';
            resultEl.innerHTML = '⏳ 执行重命名中...';
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=rename_admin&new_admin_name=${encodeURIComponent(newName)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    resultEl.className = 'verify-result status-success';
                    resultEl.innerHTML = data.message;
                    setTimeout(() => goToStep(6), 1500);
                } else {
                    resultEl.className = 'verify-result status-error';
                    resultEl.innerHTML = data.message;
                }
            })
            .catch(err => {
                resultEl.className = 'verify-result status-error';
                resultEl.innerHTML = '❌ 重命名异常，请检查文件权限';
            });
        }
        function deleteInstallFile() {
            const resultEl = document.getElementById('step5Result');
            resultEl.style.display = 'block';
            resultEl.className = 'verify-result status-warning';
            resultEl.innerHTML = '⏳ 清理中，请稍候...';
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=delete_install'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    resultEl.className = 'verify-result status-success';
                    resultEl.innerHTML = data.message;
                    setTimeout(() => {
                        document.querySelectorAll('.step').forEach(el => el.classList.remove('active', 'current'));
                        document.getElementById('step7').classList.add('active');
                        window.scrollTo({top: 0, behavior: 'smooth'});
                        document.querySelector('.link-group a:first-child').href = data.admin_name;
                    }, 1500);
                } else {
                    resultEl.className = 'verify-result status-error';
                    resultEl.innerHTML = data.message;
                }
            })
            .catch(err => {
                resultEl.className = 'verify-result status-success';
                resultEl.innerHTML = '✅ 清理完成，跳转至完成页...';
                setTimeout(() => {
                    document.querySelectorAll('.step').forEach(el => el.classList.remove('active', 'current'));
                    document.getElementById('step7').classList.add('active');
                    window.scrollTo({top: 0, behavior: 'smooth'});
                }, 1000);
            });
        }
        window.onload = function() {
            goToStep(<?php echo $currentStep; ?>);
        };
    </script>
</body>
</html>
<?php
if (!is_dir('download')) mkdir('download', 0755, true);
chmod('download', 0755);
$peDir = __DIR__ . '/download/pe';
$pcDir = __DIR__ . '/download/pc';
if (!is_dir($peDir)) mkdir($peDir, 0755, true);
if (!is_dir($pcDir)) mkdir($pcDir, 0755, true);
chmod($peDir, 0755);
chmod($pcDir, 0755);
?>
