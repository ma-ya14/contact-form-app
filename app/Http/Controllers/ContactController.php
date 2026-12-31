<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    /**
     * 入力画面を表示（GET /）
     */
    public function index(): View
    {
        $categories = Category::all();

        return view('contact.index', compact('categories'));
    }

    /**
     * 確認画面を表示（POST /contacts/confirm）
     */
    public function confirm(StoreContactRequest $request): View
    {
        $validated = $request->validated();
        $category = Category::find($validated['category_id']);

        return view('contact.confirm', compact('validated', 'category'));
    }

    /**
     * 送信処理 or 修正して入力画面に戻る（POST /contacts）
     */
    public function store(StoreContactRequest $request): RedirectResponse
    {
        // 「修正」ボタンが押されたら、入力値を保持したまま入力画面へ戻す
        if ($request->has('back')) {
            return redirect()
                ->route('contacts.index')
                ->withInput($request->validated());
        }

        // 「送信」ボタンが押されたら、DBに保存してサンクス画面へ
        Contact::create($request->validated());

        return redirect()->route('contacts.thanks');
    }

    /**
     * サンクス画面を表示（GET /thanks）
     */
    public function thanks(): View
    {
        return view('contact.thanks');
    }
}
