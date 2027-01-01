<?php

namespace Modules\Product\Sidebar;

use Maatwebsite\Sidebar\Item;
use Maatwebsite\Sidebar\Menu;
use Maatwebsite\Sidebar\Group;
use Modules\Admin\Sidebar\BaseSidebarExtender;

class SidebarExtender extends BaseSidebarExtender
{
    public function extend(Menu $menu)
    {
        $menu->group(trans('admin::sidebar.content'), function (Group $group) {
            $group->item(trans('product::sidebar.products'), function (Item $item) {
                $item->icon('fa fa-cube');
                $item->weight(10);
                $item->route('admin.products.index');
                $item->authorize(
                    $this->auth->hasAnyAccess([
                        'admin.products.create',
                        'admin.products.index',
                        'admin.stock.index',
                        'admin.product_questions.index',
                        'admin.categories.index',
                        'admin.attributes.index',
                        'admin.attribute_sets.index',
                        'admin.variations.index',
                        'admin.options.index',
                    ])
                );

                $item->item(trans('product::sidebar.create_product'), function (Item $item) {
                    $item->weight(5);
                    $item->route('admin.products.create');
                    $item->authorize(
                        $this->auth->hasAccess('admin.products.create')
                    );
                });

                $item->item(trans('product::stock.title'), function (Item $item) {
                    $item->weight(7);
                    $item->route('admin.stock.index');
                    $item->authorize(
                        $this->auth->hasAccess('admin.stock.index')
                    );
                });

                $item->item(trans('product::sidebar.questions'), function (Item $item) {
                    $item->weight(45);
                    $item->route('admin.product_questions.index');
                    $item->authorize(
                        $this->auth->hasAccess('admin.product_questions.index')
                    );
                });

                $item->item(trans('product::sidebar.all_products'), function (Item $item) {
                    $item->weight(6);
                    $item->route('admin.products.index');
                    $item->isActiveWhen(route('admin.products.index', null, false));
                    $item->authorize(
                        $this->auth->hasAccess('admin.products.index')
                    );
                });
            });
        });
    }
}
