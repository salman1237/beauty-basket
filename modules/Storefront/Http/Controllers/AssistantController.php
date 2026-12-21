<?php

namespace Modules\Storefront\Http\Controllers;

use Modules\Storefront\Assistant\Assistant;

class AssistantController
{
    public function ask()
    {
        abort_unless(Assistant::enabled(), 404);

        $data = request()->validate(['question' => ['required', 'string', 'min:2', 'max:300']]);

        return response()->json(Assistant::ask($data['question']));
    }
}
