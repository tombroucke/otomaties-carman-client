<?php

namespace Otomaties\CarmanClient\PostTypes;

use Otomaties\CarmanClient\Abstracts\PostType;

class SeasonPrice extends PostType
{
    public const POST_TYPE = 'carman_season_price';

    public const CARMAN_RESOURCE = 'season-prices';

    protected function singularName(): string
    {
        return __('Season price', 'otomaties-carman-client');
    }

    protected function pluralName(): string
    {
        return __('Season prices', 'otomaties-carman-client');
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
