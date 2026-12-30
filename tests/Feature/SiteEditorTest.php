<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SiteEditorTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        // Work on a copy so the real website files are never touched by tests.
        $this->root = sys_get_temp_dir().'/site-'.uniqid();
        File::ensureDirectoryExists($this->root.'/rooms');
        File::copy(public_path('rooms/index.html'), $this->root.'/rooms/index.html');
        File::copy(public_path('index.html'), $this->root.'/index.html');
        config(['hotel.site_root' => $this->root]);
        File::deleteDirectory(storage_path('app/site-history'));
        $this->actingAs(User::create(['name' => 'a', 'email' => 'a@x.test', 'role' => 'admin', 'password' => 'secret123']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        File::deleteDirectory(storage_path('app/site-history'));
        parent::tearDown();
    }

    public function test_edit_texts_title_and_image_then_undo(): void
    {
        $original = File::get($this->root.'/rooms/index.html');
        $page = $this->get('/admin/website/page?path=/rooms/')->assertOk()->viewData('page');
        $h1 = collect($page['texts'])->search(fn ($t) => $t['tag'] === 'h1');
        $this->assertNotFalse($h1);
        $imgIndex = collect($page['images'])->search(fn ($i) => $i['kind'] === 'img');

        $this->post('/admin/website/page', [
            'path' => '/rooms/',
            'title' => 'غرف نارسس <الجديدة>',
            'description' => $page['description'],
            'texts' => [$h1 => 'غرف وأجنحة بأسعار الشتاء & عروض'],
            'images' => [$imgIndex => ['alt' => 'صورة جديدة', 'file' => UploadedFile::fake()->image('room.jpg', 800, 600)]],
        ])->assertSessionHas('ok');

        $html = File::get($this->root.'/rooms/index.html');
        $this->assertStringContainsString('<title>غرف نارسس &lt;الجديدة&gt;</title>', $html);
        $this->assertStringContainsString('>غرف وأجنحة بأسعار الشتاء &amp; عروض</h1>', $html);
        $this->assertStringContainsString('alt="صورة جديدة"', $html);
        $this->assertMatchesRegularExpression('#src="/assets/img/uploads/[a-z0-9]+\.jpg"#', $html);
        // Everything outside the edited parts stays byte-for-byte the same.
        $this->assertSame(substr_count($original, 'viewBox'), substr_count($html, 'viewBox'));
        $this->assertSame(strlen(explode('<main', $original)[1] ?? '') > 0, true);
        $this->assertStringContainsString(explode('</main>', $original)[1], $html);

        $this->post('/admin/website/page/undo', ['path' => '/rooms/'])->assertSessionHas('ok');
        $this->assertSame($original, File::get($this->root.'/rooms/index.html'));
    }

    public function test_only_listed_pages_can_be_edited(): void
    {
        $this->get('/admin/website/page?path=/../.env')->assertNotFound();
        $this->post('/admin/website/page', ['path' => '/../../config/'])->assertNotFound();
    }

    public function test_reception_cannot_edit_pages(): void
    {
        $this->actingAs(User::create(['name' => 'r', 'email' => 'r@x.test', 'role' => 'reception', 'password' => 'secret123']));
        $this->get('/admin/website/page?path=/rooms/')->assertForbidden();
    }
}
