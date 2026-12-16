<?php

namespace Otomaties\CarmanClient\PostTypes;

use Otomaties\CarmanClient\Abstracts\PostType;

class ShippingCost extends PostType
{
    public const POST_TYPE = 'carman_shipping_cost';

    public const CARMAN_RESOURCE = 'shipping-costs';

    protected function singularName(): string
    {
        return __('Shipping cost', 'otomaties-carman-client');
    }

    protected function pluralName(): string
    {
        return __('Shipping costs', 'otomaties-carman-client');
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
