<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Models;

use Igniter\Flame\Database\Model;
use Igniter\System\Actions\SettingsModel;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool set(string|array $key, mixed $value = null)
 * @mixin SettingsModel
 */
class GiftCardSettings extends Model
{
    public array $implement = [SettingsModel::class];

    public string $settingsCode = 'cupnoodles_square_gift_card_settings';

    public string $settingsFieldsConfig = 'giftcardsettings';
}
