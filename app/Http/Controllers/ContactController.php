<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportContactRequest;
use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $validated = $request->validated();

        // 「修正」ボタンが押されたら、入力値を保持したまま入力画面へ戻す
        if ($request->has('back')) {
            return redirect()
                ->route('contacts.index')
                ->withInput($validated);
        }

        // タグIDを取り出してから contacts テーブルに保存
        $tagIds = $validated['tag_ids'] ?? [];
        unset($validated['tag_ids']);

        $contact = Contact::create($validated);

        // タグが選択されていれば中間テーブル（contact_tag）に紐付け
        if (! empty($tagIds)) {
            $contact->tags()->attach($tagIds);
        }

        return redirect()->route('contacts.thanks');
    }

    /**
     * サンクス画面を表示（GET /thanks）
     */
    public function thanks(): View
    {
        return view('contact.thanks');
    }

    /**
     * 検索条件を引き継いでCSVエクスポート（GET /contacts/export）
     */
    public function export(ExportContactRequest $request): StreamedResponse
    {
        $validated = $request->validated();

        $query = Contact::with(['category', 'tags']);

        if (! empty($validated['keyword'])) {
            $keyword = $validated['keyword'];
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->where('last_name', 'like', "%{$keyword}%")
                    ->orWhere('first_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        if (! empty($validated['gender'])) {
            $query->where('gender', $validated['gender']);
        }

        if (! empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (! empty($validated['date'])) {
            $query->whereDate('created_at', $validated['date']);
        }

        $contacts = $query->latest()->get();

        $csvHeaders = [
            'ID',
            '姓',
            '名',
            '性別',
            'メールアドレス',
            '電話番号',
            '住所',
            '建物名',
            'お問い合わせの種類',
            'タグ',
            'お問い合わせ内容',
            '作成日時',
        ];

        $genderLabels = [
            1 => '男性',
            2 => '女性',
            3 => 'その他',
        ];

        return response()->streamDownload(function () use ($contacts, $csvHeaders, $genderLabels) {
            $handle = fopen('php://output', 'w');

            // Excelでの文字化け防止（UTF-8 BOM付与）
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $csvHeaders);

            foreach ($contacts as $contact) {
                fputcsv($handle, [
                    $contact->id,
                    $contact->last_name,
                    $contact->first_name,
                    $genderLabels[$contact->gender] ?? '',
                    $contact->email,
                    $contact->tel,
                    $contact->address,
                    $contact->building,
                    $contact->category?->content,
                    $contact->tags->pluck('name')->implode(', '),
                    $contact->detail,
                    $contact->created_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 'contacts.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
