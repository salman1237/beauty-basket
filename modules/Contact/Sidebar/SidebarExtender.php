<?php

namespace Modules\Contact\Sidebar;

use Maatwebsite\Sidebar\Item;
use Maatwebsite\Sidebar\Menu;
use Maatwebsite\Sidebar\Group;
use Modules\Admin\Sidebar\BaseSidebarExtender;

class SidebarExtender extends BaseSidebarExtender
{
    public function extend(Menu $menu)
    {
        $menu->group(trans('admin::sidebar.content'), function (Group $group) {
            $group->item(trans('contact::sidebar.appointments'), function (Item $item) {
                $item->icon('fa fa-calendar');
                $item->weight(55);
                $item->route('admin.appointments.index');
                $item->authorize(
                    $this->auth->hasAccess('admin.appointments.index')
                );
            });
        });
    }
}
