<?php

namespace Otomaties\CarmanClient\PostTypes;

use Otomaties\CarmanClient\Abstracts\PostType;

class CarOption extends PostType
{
    public const POST_TYPE = 'carman_car_option';

    public const CARMAN_RESOURCE = 'car-options';

    protected function singularName(): string
    {
        return __('Vehicle option', 'otomaties-carman-client');
    }

    protected function pluralName(): string
    {
        return __('Vehicle options', 'otomaties-carman-client');
    }

    protected function args(): array
    {
        return [
            ...parent::args(),
            'show_in_menu' => false,
            'labels' => [
                'all_items' => $this->pluralName()
            ]
        ];
    }
}
