<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsvExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->category = Category::create(['content' => '商品の配送について']);
        $this->tag = Tag::create(['name' => '急ぎ']);

        $contact = Contact::create([
            'category_id' => $this->category->id,
            'last_name' => '佐藤',
            'first_name' => '花子',
            'gender' => 2,
            'email' => 'hanako@example.com',
            'tel' => '08098765432',
            'address' => '大阪府大阪市1-2-3',
            'building' => '大阪ビル201',
            'detail' => '配送日の変更について相談です。',
        ]);
        $contact->tags()->attach($this->tag->id);

        Contact::create([
            'category_id' => $this->category->id,
            'last_name' => '鈴木',
            'first_name' => '一郎',
            'gender' => 1,
            'email' => 'ichiro@example.com',
            'tel' => '09011112222',
            'address' => '東京都新宿区1-1-1',
            'building' => null,
            'detail' => '別の問い合わせです。',
        ]);
    }

    /**
     * 認証済みユーザーはCSVをダウンロードできること
     */
    public function test_admin_can_export_contacts_as_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/contacts/export');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('ID,姓,名,性別', $content);
        $this->assertStringContainsString('佐藤', $content);
        $this->assertStringContainsString('鈴木', $content);
    }

    /**
     * 検索条件を引き継いで絞り込まれたCSVが出力されること
     */
    public function test_admin_can_export_filtered_contacts_as_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/contacts/export?keyword=hanako');

        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString('佐藤', $content);
        $this->assertStringContainsString('急ぎ', $content);
        $this->assertStringNotContainsString('鈴木', $content);
    }
}
