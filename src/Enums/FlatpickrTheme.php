<?php

namespace Coolsam\Flatpickr\Enums;

enum FlatpickrTheme: string
{
    case DEFAULT = 'default';
    case AIRBNB = 'airbnb';
    case CONFETTI = 'confetti';
    case DARK = 'dark';
    case LIGHT = 'light';
    case MATERIAL_BLUE = 'material_blue';
    case MATERIAL_GREEN = 'material_green';
    case MATERIAL_ORANGE = 'material_orange';
    case MATERIAL_RED = 'material_red';

    public static function fromConfig(): self
    {
        $theme = config('flatpickr.theme', self::DEFAULT);

        if ($theme instanceof self) {
            return $theme;
        }

        if (! is_string($theme)) {
            return self::DEFAULT;
        }

        return self::tryFrom($theme) ?? self::DEFAULT;
    }

    public function getPath(): string
    {
        return dirname(__DIR__, 2) . "/resources/dist/themes/{$this->value}.css";
    }

    // Get theme asset
    public function getAsset(): string
    {
        $assetName = $this->value;

        try {
            return asset("vendor/flatpickr/themes/{$assetName}.css");
        } catch (\Exception $e) {
            return '';
        }
    }
}
