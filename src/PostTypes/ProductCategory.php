<?php

namespace Otomaties\CarmanClient\PostTypes;

use Otomaties\CarmanClient\Abstracts\PostType;

class ProductCategory extends PostType
{
    public const POST_TYPE = 'carman_product_cat';

    public const CARMAN_RESOURCE = 'product-categories';

    protected function singularName(): string
    {
        return __('Product category', 'otomaties-carman-client');
    }

    protected function pluralName(): string
    {
        return __('Product categories', 'otomaties-carman-client');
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
