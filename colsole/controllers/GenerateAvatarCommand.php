<?php

// Положите файл шрифта (например, Arial.ttf) в директорию @app/fonts
// т.е. положить файл шрифта \console\font\Arial.ttf
// Добавить в конфигурацию \console\config\main.php
//	'controllerMap' => [
//        'fixture' => [
//		'generate-avatar' => '\console\controllers\GenerateAvatarCommand',
//    ],
// Запуск командой
// cd /var/www/test3.barsiklab.ru
// Генерация одного аватара:
// /usr/bin/php yii generate-avatar/generate-one В 128 12 webp @app/../frontend/web/images/avatar-stubs
// Генерация одного аватара для всех размеров:
// /usr/bin/php yii generate-avatar/generate-one-all-sizes EM 12 webp @app/../frontend/web/images/avatar-stubs
// Генерация всех аватаров:
// /usr/bin/php yii generate-avatar/generate-all webp 1 @app/../frontend/web/images/avatar-stubs

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\helpers\FileHelper;

class GenerateAvatarCommand extends Controller
{
    const SIZES = [32, 48, 64, 72, 96, 128, 192, 256, 512, 1024];
    const BG_COLORS = [
        [134, 99, 88],       [255, 195, 49],    [255, 157, 42],
        [72, 180, 98],       [136, 199, 94],    [203, 222, 83],
        [170, 57, 177],     [119, 74, 185],    [0, 191, 213],
        [250, 71, 69],      [33, 154, 242],    [106, 133, 144],
        [248, 51, 109],     [81, 95, 183],     [0, 157, 143],
        [68, 107, 243]
    ];
    const FORMATS = ['jpg', 'png', 'webp'];

    public $fontPath = '@app/fonts/Arial.ttf';

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['fontPath']);
    }

    public function actionGenerateOne($chars, $size, $colorIndex, $format, $path)
    {
        // Валидация параметров
        if (!preg_match('/^[А-ЯA-Z]{1,2}$/u', $chars)) {
            $this->stderr("Invalid characters. Use 1-2 uppercase RU/EN letters.\n");
            return 1;
        }

        if (!in_array($size, self::SIZES)) {
            $this->stderr("Invalid size. Allowed sizes: ".implode(', ', self::SIZES)."\n");
            return 1;
        }

        if (!isset(self::BG_COLORS[$colorIndex])) {
            $this->stderr("Color index out of range (0-".(count(self::BG_COLORS)-1).")\n");
            return 1;
        }

        if (!in_array($format, self::FORMATS)) {
            $this->stderr("Invalid format. Allowed: ".implode(', ', self::FORMATS)."\n");
            return 1;
        }

        // Генерация аватара
        $this->createAvatarImage(
            $chars,
            $size,
            self::BG_COLORS[$colorIndex],
            $colorIndex,
            $format,
            Yii::getAlias($path)
        );

        $this->stdout("Avatar created successfully!\n");
        return 0;
    }

    public function actionGenerateOneAllSizes($chars, $colorIndex, $format, $path)
    {
        // Валидация параметров
        if (!preg_match('/^[А-ЯA-Z]{1,2}$/u', $chars)) {
            $this->stderr("Invalid characters. Use 1-2 uppercase RU/EN letters.\n");
            return 1;
        }

        if (!isset(self::BG_COLORS[$colorIndex])) {
            $this->stderr("Color index out of range (0-".(count(self::BG_COLORS)-1).")\n");
            return 1;
        }

        if (!in_array($format, self::FORMATS)) {
            $this->stderr("Invalid format. Allowed: ".implode(', ', self::FORMATS)."\n");
            return 1;
        }

        foreach (self::SIZES as $size) {
            // Генерация аватара
            $this->createAvatarImage(
                $chars,
                $size,
                self::BG_COLORS[$colorIndex],
                $colorIndex,
                $format,
                Yii::getAlias($path)
            );
        }

        $this->stdout("Avatar created successfully!\n");
        return 0;
    }

    public function actionGenerateAll($format, $numChars, $path)
    {
        // Валидация параметров
        if (!in_array($format, self::FORMATS)) {
            $this->stderr("Invalid format. Allowed: ".implode(', ', self::FORMATS)."\n");
            return 1;
        }

        if (!in_array($numChars, [1, 2])) {
            $this->stderr("NumChars out of range (1 or 2)\n");
            return 1;
        }

        $path = Yii::getAlias($path);
        $characters = $this->getCharacters();

        foreach (self::SIZES as $size) {
            foreach (self::BG_COLORS as $colorIndex => $color) {
                if ($numChars == 1) {
                    foreach ($characters as $char) {
                        $this->createAvatarImage($char, $size, $color, $colorIndex, $format, $path);
                    }
                } else {
                    foreach ($characters as $char1) {
                        foreach ($characters as $char2) {
                            $this->createAvatarImage(
                                $char1.$char2,
                                $size,
                                $color,
                                $colorIndex,
                                $format,
                                $path
                            );
                        }
                    }
                }
            }
        }

        $this->stdout("All avatars generated!\n");
        return 0;
    }

    private function getCharacters()
    {
        $chars = [];

        // Латинские A-Z
        foreach (range('A', 'Z') as $char) {
            $chars[] = $char;
        }

        // Русские А-Я через Unicode
        for ($code = 0x0410; $code <= 0x042F; $code++) {
            $hexCode = str_pad(dechex($code), 4, '0', STR_PAD_LEFT);
            $char = mb_convert_encoding("&#x{$hexCode};", 'UTF-8', 'HTML-ENTITIES');
            $chars[] = $char;
        }

        return $chars;
    }

    private function createAvatarImage($text, $size, $bgColor, $colorIndex, $format, $basePath)
    {
        $image = imagecreatetruecolor($size, $size);
        $bg = imagecolorallocate($image, $bgColor[0], $bgColor[1], $bgColor[2]);
        imagefill($image, 0, 0, $bg);

        $fontFile = Yii::getAlias($this->fontPath);
        $textColor = imagecolorallocate($image, 255, 255, 255);
        $textLength = mb_strlen($text);

        // Рассчет параметров текста
        $fontSize = $size * ($textLength === 1 ? 0.4 : 0.3);
        $bbox = imagettfbbox($fontSize, 0, $fontFile, $text);
        $x = ($size - ($bbox[2] - $bbox[0])) / 2;
        $y = ($size - ($bbox[7] - $bbox[1])) / 2;

        // Добавление текста
        imagettftext($image, $fontSize, 0, $x, $y, $textColor, $fontFile, $text);

        // Создание структуры каталогов
        $pathParts = array_map(function($char) {
            return mb_substr($char, 0, 1, 'UTF-8');
        }, mb_str_split($text, 1, 'UTF-8'));

        $savePath = implode('/', [
            $basePath,
            ...$pathParts,
            $colorIndex
        ]);

        FileHelper::createDirectory($savePath);

        $filename = "{$savePath}/{$text}_{$colorIndex}_{$size}x{$size}.{$format}";

        // Сохранение изображения
        switch ($format) {
            case 'jpg':
                imagejpeg($image, $filename, 100);
                break;
            case 'png':
                imagepng($image, $filename, 9);
                break;
            case 'webp':
                imagewebp($image, $filename, 100);
                break;
        }

        imagedestroy($image);
    }
}