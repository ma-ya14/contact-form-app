<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Tag $tag;

    private Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();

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
     * 一覧取得API（GET /api/v1/contacts）が200とJSONを返すこと
     */
    public function test_can_list_contacts_via_api(): void
    {
        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'first_name',
                        'last_name',
                        'gender',
                        'email',
                        'tel',
                        'address',
                        'building',
                        'detail',
                        'category',
                        'tags',
                    ],
                ],
                'meta',
            ])
            ->assertJsonFragment(['email' => 'hanako@example.com']);
    }

    /**
     * 詳細取得API（GET /api/v1/contacts/{id}）が200と対象データを返すこと
     */
    public function test_can_show_contact_via_api(): void
    {
        $response = $this->getJson("/api/v1/contacts/{$this->contact->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $this->contact->id)
            ->assertJsonPath('data.last_name', '佐藤')
            ->assertJsonPath('data.first_name', '花子');
    }

    /**
     * 存在しないIDの場合にカスタム404 JSONを返すこと
     */
    public function test_returns_custom_404_when_contact_not_found(): void
    {
        $response = $this->getJson('/api/v1/contacts/99999');

        $response->assertNotFound()
            ->assertJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    /**
     * 新規登録API（POST /api/v1/contacts）で作成され、タグが紐付き、201を返すこと
     */
    public function test_can_create_contact_via_api(): void
    {
        $payload = [
            'last_name' => '鈴木',
            'first_name' => '一郎',
            'gender' => 1,
            'email' => 'ichiro@example.com',
            'tel' => '09011112222',
            'address' => '東京都新宿区1-1-1',
            'building' => '新宿ビル101',
            'category_id' => $this->category->id,
            'detail' => 'API経由の登録テストです。',
            'tag_ids' => [$this->tag->id],
        ];

        $response = $this->postJson('/api/v1/contacts', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'ichiro@example.com');

        $this->assertDatabaseHas('contacts', [
            'last_name' => '鈴木',
            'first_name' => '一郎',
            'email' => 'ichiro@example.com',
        ]);
        $this->assertDatabaseHas('contact_tag', [
            'tag_id' => $this->tag->id,
        ]);
    }

    /**
     * 必須項目が不足している場合に422バリデーションエラーを返すこと
     */
    public function test_returns_422_when_creating_contact_with_invalid_data(): void
    {
        $response = $this->postJson('/api/v1/contacts', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'last_name',
                'first_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
            ]);
    }

    /**
     * 更新API（PUT /api/v1/contacts/{id}）でデータが更新され、200を返すこと
     */
    public function test_can_update_contact_via_api(): void
    {
        $newTag = Tag::create(['name' => '更新後タグ']);

        $payload = [
            'last_name' => '佐藤',
            'first_name' => '花子',
            'gender' => 2,
            'email' => 'hanako-updated@example.com',
            'tel' => '08098765432',
            'address' => '大阪府大阪市1-2-3',
            'building' => '大阪ビル505',
            'category_id' => $this->category->id,
            'detail' => 'API経由で更新した内容です。',
            'tag_ids' => [$newTag->id],
        ];

        $response = $this->putJson("/api/v1/contacts/{$this->contact->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.email', 'hanako-updated@example.com');

        $this->assertDatabaseHas('contacts', [
            'id' => $this->contact->id,
            'email' => 'hanako-updated@example.com',
        ]);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $newTag->id,
        ]);
    }

    /**
     * 削除API（DELETE /api/v1/contacts/{id}）で削除され、204を返すこと
     */
    public function test_can_delete_contact_via_api(): void
    {
        $response = $this->deleteJson("/api/v1/contacts/{$this->contact->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('contacts', [
            'id' => $this->contact->id,
        ]);
    }
}
