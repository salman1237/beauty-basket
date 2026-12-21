<?php

namespace Modules\Product\Http\Controllers\Admin;

use Modules\Product\Entities\ProductQuestion;

class ProductQuestionController
{
    public function index()
    {
        $questions = ProductQuestion::with(['product', 'user'])
            ->orderByRaw('answered_at is not null')
            ->latest()
            ->paginate(20);

        return view('product::admin.questions.index', compact('questions'));
    }


    public function update(int $id)
    {
        $data = request()->validate(['answer' => ['required', 'string', 'max:2000']]);

        ProductQuestion::findOrFail($id)->answerWith($data['answer']);

        return back()->withSuccess(trans('product::questions.answered'));
    }


    public function destroy(int $id)
    {
        ProductQuestion::findOrFail($id)->delete();

        return back()->withSuccess(trans('product::questions.deleted'));
    }
}
