<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Issue;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\PageSeeder::class);
        $this->seed(\Database\Seeders\SettingSeeder::class);
        Storage::fake('public');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_log_in_and_see_dashboard(): void
    {
        $user = User::factory()->create();

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertOk();
    }

    public function test_admin_can_update_a_page(): void
    {
        $user = User::factory()->create();
        $page = Page::where('slug', 'about')->firstOrFail();

        $this->actingAs($user)->put(route('admin.pages.update', $page), [
            'title_ka' => 'ახალი სათაური',
            'title_en' => 'New Title',
            'body_ka' => '<p>ტექსტი</p>',
            'body_en' => '<p>Text</p>',
        ])->assertRedirect(route('admin.pages.index'));

        $this->assertSame('New Title', $page->fresh()->title_en);
    }

    public function test_admin_can_create_issue_and_set_it_current(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/issues', [
            'year' => 2026,
            'number' => '1',
            'is_current' => '1',
        ])->assertRedirect();

        $issue = Issue::firstOrFail();
        $this->assertTrue($issue->is_current);

        $secondIssue = Issue::create(['year' => 2025, 'number' => '1']);
        $this->actingAs($user)
            ->post(route('admin.issues.set-current', $secondIssue))
            ->assertRedirect(route('admin.issues.index'));

        $this->assertFalse($issue->fresh()->is_current);
        $this->assertTrue($secondIssue->fresh()->is_current);
    }

    public function test_admin_can_set_a_custom_issue_title(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/issues', [
            'year' => 2026,
            'number' => '1',
            'title_ka' => 'ჩემი ნომრის სახელი',
            'title_en' => 'My Issue Title',
        ])->assertRedirect();

        $issue = Issue::firstOrFail();
        $this->assertSame('ჩემი ნომრის სახელი', $issue->title_ka);
        $this->assertSame('My Issue Title', $issue->title_en);

        app()->setLocale('ka');
        $this->assertSame('ჩემი ნომრის სახელი', $issue->fresh()->title);

        app()->setLocale('en');
        $this->assertSame('My Issue Title', $issue->fresh()->title);
    }

    public function test_admin_can_add_and_delete_an_issue_file(): void
    {
        $user = User::factory()->create();
        $issue = Issue::create(['year' => 2026, 'number' => '1']);

        $this->actingAs($user)->post(route('admin.issues.files.store', $issue), [
            'label_ka' => 'ნომერი 1',
            'label_en' => 'Issue 1',
            'author_ka' => 'გიორგი ჯვარძე',
            'author_en' => 'Giorgi Jvardze',
            'pages' => '5-27',
            'file' => UploadedFile::fake()->create('issue.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.issues.files.index', $issue));

        $file = $issue->files()->firstOrFail();
        $this->assertSame('Issue 1', $file->label_en);
        $this->assertSame('Giorgi Jvardze', $file->author_en);
        $this->assertSame('5-27', $file->pages);

        $this->get("/ka/issues/{$issue->id}")
            ->assertOk()
            ->assertSee('გიორგი ჯვარძე')
            ->assertSee('5-27');
        Storage::disk('public')->assertExists($file->file_path);

        $this->actingAs($user)
            ->delete(route('admin.issues.files.destroy', [$issue, $file]))
            ->assertRedirect(route('admin.issues.files.index', $issue));

        $this->assertDatabaseMissing('issue_files', ['id' => $file->id]);
    }

    public function test_admin_can_edit_an_issue_file(): void
    {
        $user = User::factory()->create();
        $issue = Issue::create(['year' => 2026, 'number' => '1']);
        $file = $issue->files()->create([
            'label_ka' => 'ძველი',
            'label_en' => 'Old',
            'file_path' => 'issues/files/old.pdf',
        ]);

        $this->actingAs($user)
            ->get(route('admin.issues.files.edit', [$issue, $file]))
            ->assertOk()
            ->assertSee('ძველი');

        $this->actingAs($user)->put(route('admin.issues.files.update', [$issue, $file]), [
            'label_ka' => 'ახალი',
            'label_en' => 'New',
            'author_ka' => 'ავტორი',
            'pages' => '10-20',
            'sort_order' => 3,
        ])->assertRedirect(route('admin.issues.files.index', $issue));

        $file->refresh();
        $this->assertSame('ახალი', $file->label_ka);
        $this->assertSame('10-20', $file->pages);
        $this->assertSame('issues/files/old.pdf', $file->file_path);

        $this->actingAs($user)->put(route('admin.issues.files.update', [$issue, $file]), [
            'label_ka' => 'ახალი',
            'label_en' => 'New',
            'remove_file' => '1',
        ]);

        $this->assertNull($file->fresh()->file_path);
    }

    public function test_issue_file_has_its_own_article_page(): void
    {
        $user = User::factory()->create();
        $issue = Issue::create(['year' => 2026, 'number' => '1(86)']);

        $this->actingAs($user)->post(route('admin.issues.files.store', $issue), [
            'label_ka' => 'ხელოვნური ინტელექტი',
            'label_en' => 'Artificial Intelligence',
            'author_ka' => 'გიორგი სვიანაძე',
            'pages' => '5-27',
            'keywords_ka' => 'AI, მართლმსაჯულება',
            'doi' => '10.63172/971029',
            'abstract_ka' => 'აბსტრაქტის ტექსტი',
            'file' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.issues.files.index', $issue));

        $file = $issue->files()->firstOrFail();

        $this->get("/ka/issues/{$issue->id}")
            ->assertSee(route('issues.article', [$issue, $file], false), false);

        $this->get("/ka/issues/{$issue->id}/articles/{$file->id}")
            ->assertOk()
            ->assertSee('ხელოვნური ინტელექტი')
            ->assertSee('2026, N 1(86)')
            ->assertSee('გიორგი სვიანაძე')
            ->assertSee('AI, მართლმსაჯულება')
            ->assertSee('href="https://doi.org/10.63172/971029"', false)
            ->assertSee('აბსტრაქტის ტექსტი')
            ->assertSee('&larr; უკან', false)
            ->assertSee($file->file_path);

        $this->get("/en/issues/{$issue->id}/articles/{$file->id}")
            ->assertOk()
            ->assertSee('&larr; Back', false);

        $subheading = $issue->files()->create(['label_ka' => 'მეცნიერება', 'label_en' => 'Science']);
        $this->get("/ka/issues/{$issue->id}/articles/{$subheading->id}")->assertNotFound();

        $otherIssue = Issue::create(['year' => 2025, 'number' => '1']);
        $this->get("/ka/issues/{$otherIssue->id}/articles/{$file->id}")->assertNotFound();
    }

    public function test_issue_file_without_pdf_is_a_subheading(): void
    {
        $user = User::factory()->create();
        $issue = Issue::create(['year' => 2026, 'number' => '1']);

        $this->actingAs($user)->post(route('admin.issues.files.store', $issue), [
            'label_ka' => 'მეცნიერება',
            'label_en' => 'Science',
        ])->assertRedirect(route('admin.issues.files.index', $issue));

        $file = $issue->files()->firstOrFail();
        $this->assertNull($file->file_path);

        $this->get("/ka/issues/{$issue->id}")
            ->assertOk()
            ->assertSee('<td colspan="3" class="pt-5 pb-2 font-bold text-brand-900">მეცნიერება</td>', false);
    }

    public function test_admin_can_create_and_delete_an_article(): void
    {
        $user = User::factory()->create();
        $issue = Issue::create(['year' => 2026, 'number' => '1']);

        $this->actingAs($user)->post('/admin/articles', [
            'issue_id' => $issue->id,
            'title_ka' => 'სათაური',
            'title_en' => 'A Title',
            'authors' => 'Jane Doe',
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::firstOrFail();
        $this->assertSame('a-title', $article->slug);
        $this->assertNotNull($article->cover_image_path);
        Storage::disk('public')->assertExists($article->cover_image_path);

        $this->actingAs($user)
            ->delete(route('admin.articles.destroy', $article))
            ->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    }

    public function test_admin_can_create_a_custom_page_and_it_is_publicly_viewable(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/pages', [
            'title_ka' => 'ინდექსირება',
            'title_en' => 'Indexing',
            'body_ka' => '<p>ტექსტი</p>',
            'body_en' => '<p>Text</p>',
        ])->assertRedirect(route('admin.pages.index'));

        $page = Page::where('title_en', 'Indexing')->firstOrFail();
        $this->assertSame('indexing', $page->slug);
        $this->assertFalse($page->isFixed());

        $this->get('/ka/page/indexing')->assertOk()->assertSee('ინდექსირება', false);
        $this->assertArrayHasKey('page.indexing', MenuItem::internalTargets());
    }

    public function test_admin_can_set_a_page_background_image_and_it_renders_publicly(): void
    {
        $user = User::factory()->create();
        $page = Page::where('slug', 'about')->firstOrFail();

        $this->actingAs($user)->put(route('admin.pages.update', $page), [
            'title_ka' => $page->title_ka,
            'title_en' => $page->title_en,
            'body_ka' => $page->body_ka,
            'body_en' => $page->body_en,
            'background_image' => UploadedFile::fake()->image('bg.jpg'),
        ])->assertRedirect(route('admin.pages.index'));

        $page->refresh();
        $this->assertNotNull($page->background_image_path);
        Storage::disk('public')->assertExists($page->background_image_path);

        $this->get('/ka')->assertOk()->assertSee($page->background_image_path, false);
    }

    public function test_fixed_page_cannot_be_deleted_but_custom_page_can(): void
    {
        $user = User::factory()->create();
        $fixed = Page::where('slug', 'about')->firstOrFail();
        $custom = Page::create([
            'slug' => 'custom-page',
            'title_ka' => 'ტესტი',
            'title_en' => 'Test',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.pages.destroy', $fixed))
            ->assertStatus(422);
        $this->assertDatabaseHas('pages', ['id' => $fixed->id]);

        $this->actingAs($user)
            ->delete(route('admin.pages.destroy', $custom))
            ->assertRedirect(route('admin.pages.index'));
        $this->assertDatabaseMissing('pages', ['id' => $custom->id]);
    }
}
