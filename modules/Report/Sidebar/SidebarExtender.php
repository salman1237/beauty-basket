<?php

namespace Modules\Report\Sidebar;

use Maatwebsite\Sidebar\Item;
use Maatwebsite\Sidebar\Menu;
use Maatwebsite\Sidebar\Group;
use Modules\Admin\Sidebar\BaseSidebarExtender;

class SidebarExtender extends BaseSidebarExtender
{
    public function extend(Menu $menu)
    {
        $menu->group(trans('admin::sidebar.system'), function (Group $group) {
            $group->item(trans('report::sidebar.reports'), function (Item $item) {
                $item->icon('fa fa-bar-chart');
                $item->weight(20);
                $item->route('admin.reports.index');
                $item->authorize(
                    $this->auth->hasAnyAccess(['admin.reports.index', 'admin.reports.profit'])
                );

                $item->item(trans('report::profit.title'), function (Item $item) {
                    $item->weight(29);
                    $item->route('admin.reports.profit');
                    $item->authorize(
                        $this->auth->hasAccess('admin.reports.profit')
                    );
                });

                $item->item(trans('report::inventory.low_stock'), function (Item $item) {
                    $item->weight(30);
                    $item->route('admin.reports.low_stock');
                    $item->authorize(
                        $this->auth->hasAccess('admin.reports.index')
                    );
                });

                $item->item(trans('report::inventory.near_expiry'), function (Item $item) {
                    $item->weight(31);
                    $item->route('admin.reports.near_expiry');
                    $item->authorize(
                        $this->auth->hasAccess('admin.reports.index')
                    );
                });
            });
        });
    }
}
