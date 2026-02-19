<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$base_dir = __DIR__.'/download/';
$allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

try {
    $all = isset($_GET['all']);
    $type = (int)($_GET['type'] ?? 1);
    $dir = isset($_GET['dir']) ? basename($_GET['dir']) : null;
    
    if ($dir === 'auto') {
        $dir = preg_match('/Android|iPhone|iPad|iPod/i', $_SERVER['HTTP_USER_AGENT']) ? 'pe' : 'pc';
    }
    
    if ($all) {
        $files = glob($base_dir.'*/*.{'.implode(',',$allowed_ext).'}', GLOB_BRACE);
    } else {
        if (!$dir) throw new Exception('缺少分类参数', 400);
        $target_dir = $base_dir.$dir.'/';
        if (!is_dir($target_dir)) throw new Exception("分类不存在: $dir", 404);
        $files = glob($target_dir.'*.{'.implode(',',$allowed_ext).'}', GLOB_BRACE);
    }
    
    if (empty($files)) throw new Exception($all ? "没有图片文件" : "没有图片文件: $dir", 404);
    
    $random_image = $files[array_rand($files)];
    
    if ($type === 2) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($random_image).'"');
    } else {
        header('Content-Type: '.mime_content_type($random_image));
        header('Cache-Control: max-age=86400');
    }
    
    readfile($random_image);
    exit;

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    exit(json_encode(['error' => $e->getMessage()]));
}