<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    /**
     * 認証済みユーザーはタグを追加できること
     */
    public function test_admin_can_create_tag(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/tags', [
            'name' => '至急',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tags', [
            'name' => '至急',
        ]);
    }

    /**
     * タグ名が未入力の場合はバリデーションエラーになること
     */
    public function test_tag_name_is_required(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/tags', [
            'name' => '',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /**
     * 既存のタグ名と重複する場合はバリデーションエラーになること
     */
    public function test_tag_name_must_be_unique(): void
    {
        Tag::create(['name' => '重要']);

        $response = $this->actingAs($this->admin)->post('/admin/tags', [
            'name' => '重要',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /**
     * タグ編集画面が表示されること
     */
    public function test_admin_can_view_tag_edit_page(): void
    {
        $tag = Tag::create(['name' => '要確認']);

        $response = $this->actingAs($this->admin)->get("/admin/tags/{$tag->id}/edit");

        $response->assertOk();
        $response->assertSee('要確認');
    }

    /**
     * タグを更新できること
     */
    public function test_admin_can_update_tag(): void
    {
        $tag = Tag::create(['name' => '旧タグ名']);

        $response = $this->actingAs($this->admin)->put("/admin/tags/{$tag->id}", [
            'name' => '新タグ名',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '新タグ名',
        ]);
    }

    /**
     * タグを削除できること
     */
    public function test_admin_can_delete_tag(): void
    {
        $tag = Tag::create(['name' => '削除対象']);

        $response = $this->actingAs($this->admin)->delete("/admin/tags/{$tag->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);
    }
}
