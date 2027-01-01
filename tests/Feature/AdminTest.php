<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    private Tag $tag;

    private Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->category = Category::create(['content' => '商品の配送について']);
        $this->tag = Tag::create(['name' => '急ぎ']);

        $this->contact = Contact::create([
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
        $this->contact->tags()->attach($this->tag->id);
    }

    /**
     * 認証済みユーザーは管理画面一覧を表示できること
     */
    public function test_authenticated_user_can_view_admin_index(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin');

        $response->assertOk();
        $response->assertSee('佐藤');
        $response->assertSee('花子');
    }

    /**
     * キーワード検索で該当するお問い合わせが絞り込めること
     */
    public function test_admin_can_search_contacts_by_keyword(): void
    {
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

        $response = $this->actingAs($this->admin)->get('/admin?keyword=hanako');

        $response->assertOk();
        $response->assertSee('佐藤');
        $response->assertDontSee('鈴木');
    }

    /**
     * 性別・カテゴリで絞り込み検索できること
     */
    public function test_admin_can_filter_contacts_by_gender_and_category(): void
    {
        $otherCategory = Category::create(['content' => 'その他']);
        Contact::create([
            'category_id' => $otherCategory->id,
            'last_name' => '高橋',
            'first_name' => '健太',
            'gender' => 1,
            'email' => 'kenta@example.com',
            'tel' => '09033334444',
            'address' => '福岡県福岡市1-1-1',
            'building' => null,
            'detail' => '絞り込み除外データです。',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin?'.http_build_query([
            'gender' => 2,
            'category_id' => $this->category->id,
        ]));

        $response->assertOk();
        $response->assertSee('佐藤');
        $response->assertDontSee('高橋');
    }

    /**
     * お問い合わせ詳細画面を表示でき、カテゴリ・タグが表示されること
     */
    public function test_admin_can_view_contact_detail(): void
    {
        $response = $this->actingAs($this->admin)->get("/admin/contacts/{$this->contact->id}");

        $response->assertOk();
        $response->assertSee('佐藤');
        $response->assertSee('商品の配送について');
        $response->assertSee('急ぎ');
    }

    /**
     * お問い合わせを削除できること
     */
    public function test_admin_can_delete_contact(): void
    {
        $response = $this->actingAs($this->admin)->delete("/admin/contacts/{$this->contact->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('contacts', [
            'id' => $this->contact->id,
        ]);
    }
}
