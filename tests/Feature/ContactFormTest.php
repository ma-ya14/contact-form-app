<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        // テストごとに共通で使うカテゴリ・タグを用意
        $this->category = Category::create(['content' => '商品の配送について']);
        $this->tag = Tag::create(['name' => '急ぎ']);
    }

    /**
     * 入力画面が表示されること
     */
    public function test_contact_form_page_can_be_rendered(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    /**
     * 正常な入力で確認画面が表示されること
     */
    public function test_confirm_page_can_be_rendered_with_valid_data(): void
    {
        $response = $this->post('/contacts/confirm', [
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => '渋谷ビル301',
            'category_id' => $this->category->id,
            'detail' => 'テストのお問い合わせです。',
            'tag_ids' => [$this->tag->id],
        ]);

        $response->assertOk();
        $response->assertSee('山田');
        $response->assertSee('太郎');
    }

    /**
     * 必須項目が未入力の場合にバリデーションエラーになること
     */
    public function test_confirm_requires_required_fields(): void
    {
        $response = $this->post('/contacts/confirm', []);

        $response->assertSessionHasErrors([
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
     * お問い合わせ送信でDBに保存され、タグが紐付き、サンクス画面へリダイレクトすること
     */
    public function test_contact_can_be_stored_with_tags(): void
    {
        $response = $this->post('/contacts', [
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => '渋谷ビル301',
            'category_id' => $this->category->id,
            'detail' => 'テストのお問い合わせです。',
            'tag_ids' => [$this->tag->id],
        ]);

        $response->assertRedirect('/thanks');

        $this->assertDatabaseHas('contacts', [
            'last_name' => '山田',
            'first_name' => '太郎',
            'email' => 'taro@example.com',
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'tag_id' => $this->tag->id,
        ]);
    }

    /**
     * サンクス画面が表示されること
     */
    public function test_thanks_page_can_be_rendered(): void
    {
        $response = $this->get('/thanks');

        $response->assertOk();
    }
}
