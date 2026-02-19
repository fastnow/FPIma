<?php
class imgcompress {
    private $src;
    private $image;
    private $imageinfo;
    private $percent = 0.5;
    private $qualitySettings = [
        'jpeg' => 85,    // 提高默认JPEG质量
        'webp' => 85,    // 提高默认WebP质量
        'png'  => 6      // 更平衡的PNG压缩
    ];
    private $progressive = true;
    private $pngCompressionLevel = 6;
    private $sharpenIntensity = 0.8;  // 降低默认锐化强度
    private $enableSharpen = true;
    private $resamplingMethod = IMG_BILINEAR_FIXED;

    public function __construct($src, $percent = 1) {
        $this->src = $src;
        $this->percent = max(0.1, min(1, $percent));
    }

    public function setQuality($type, $value) {
        $this->qualitySettings[$type] = $value;
    }

    public function setProgressive($status) {
        $this->progressive = (bool)$status;
    }

    public function setPNGCompression($level) {
        $this->pngCompressionLevel = max(0, min(9, $level));
    }

    public function enableSharpen($status) {
        $this->enableSharpen = (bool)$status;
    }

    public function setSharpenIntensity($intensity) {
        $this->sharpenIntensity = max(0.1, min(2.0, (float)$intensity));
    }

    public function compressImg($saveName = '') {
        $this->_openImage();
        if (!empty($saveName)) $this->_saveImage($saveName);
    }

    private function _openImage() {
        list($width, $height, $type) = getimagesize($this->src);
        $this->imageinfo = [
            'width' => $width,
            'height' => $height,
            'type' => image_type_to_extension($type, false)
        ];

        $createFunc = [
            'jpeg' => 'imagecreatefromjpeg',
            'png' => 'imagecreatefrompng',
            'gif' => 'imagecreatefromgif',
            'webp' => 'imagecreatefromwebp'
        ];

        if (!isset($createFunc[$this->imageinfo['type']])) {
            throw new Exception("Unsupported image type: ".$this->imageinfo['type']);
        }

        $this->image = $createFunc[$this->imageinfo['type']]($this->src);
        $this->_thumpImage();
        if ($this->enableSharpen) $this->_sharpenImage();
    }

    private function _thumpImage() {
        $new_width = round($this->imageinfo['width'] * $this->percent);
        $new_height = round($this->imageinfo['height'] * $this->percent);

        $image_thump = imagecreatetruecolor($new_width, $new_height);
        
        // 保持透明通道
        if (in_array($this->imageinfo['type'], ['png', 'gif'])) {
            imagecolortransparent($image_thump, imagecolorallocatealpha($image_thump, 0, 0, 0, 127));
            imagealphablending($image_thump, false);
            imagesavealpha($image_thump, true);
        }

        // 使用更好的重采样方法
        if (defined('IMG_BILINEAR_FIXED') && function_exists('imagesetinterpolation')) {
            imagesetinterpolation($image_thump, IMG_BILINEAR_FIXED);
            imagecopyresampled(
                $image_thump, $this->image,
                0, 0, 0, 0,
                $new_width, $new_height,
                $this->imageinfo['width'], $this->imageinfo['height']
            );
        } else {
            // 兼容模式
            imagecopyresampled(
                $image_thump, $this->image,
                0, 0, 0, 0,
                $new_width, $new_height,
                $this->imageinfo['width'], $this->imageinfo['height']
            );
        }

        imagedestroy($this->image);
        $this->image = $image_thump;
    }

    private function _sharpenImage() {
        // 更柔和的锐化矩阵
        $sharpenMatrix = [
            [-1, -1, -1],
            [-1, 24, -1],
            [-1, -1, -1]
        ];
        
        // 应用强度调整
        $matrix = array_map(function($row) {
            return array_map(function($val) {
                return $val * $this->sharpenIntensity * 0.08;
            }, $row);
        }, $sharpenMatrix);

        $divisor = array_sum(array_map('array_sum', $matrix));
        $divisor = $divisor == 0 ? 1 : $divisor;
        
        imageconvolution($this->image, $matrix, $divisor, 0);
    }

    private function _saveImage($dstImgName) {
        $saveFunc = [
            'jpeg' => 'imagejpeg',
            'png' => 'imagepng',
            'gif' => 'imagegif',
            'webp' => 'imagewebp'
        ];

        // 渐进式JPEG
        if ($this->progressive && $this->imageinfo['type'] == 'jpeg') {
            imageinterlace($this->image, true);
        }

        // PNG透明处理
        if ($this->imageinfo['type'] == 'png') {
            imagealphablending($this->image, false);
            imagesavealpha($this->image, true);
        }

        $params = [$this->image, $dstImgName];
        
        switch($this->imageinfo['type']) {
            case 'jpeg':
                $params[] = $this->qualitySettings['jpeg'];
                break;
            case 'webp':
                $params[] = $this->qualitySettings['webp'];
                break;
            case 'png':
                $params[] = $this->pngCompressionLevel;
                break;
        }

        call_user_func_array($saveFunc[$this->imageinfo['type']], $params);
    }

    public function __destruct() {
        if ($this->image) {
            imagedestroy($this->image);
        }
    }
}