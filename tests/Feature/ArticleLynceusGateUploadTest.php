<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ZipArchive;

class ArticleLynceusGateUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $gate_root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gate_root = storage_path('framework/testing/lynceus-gate-upload');
        File::deleteDirectory($this->gate_root);
        File::ensureDirectoryExists($this->gate_root);
        config(['lynceus.gate_path' => $this->gate_root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->gate_root);
        File::deleteDirectory(public_path('assets/js'));
        parent::tearDown();
    }

    public function test_editor_can_upload_campaign_zip_for_article_slug(): void
    {
        $editor = User::factory()->editor()->create();
        $article = $this->makeArticle('open-story');

        $this->actingAs($editor)
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/articles/form', false)
                ->where('lynceus_gate.slug', 'open-story')
                ->where('lynceus_gate.deployed', false));

        $this->actingAs($editor)
            ->post(route('admin.articles.lynceus-gate', $article), [
                'gate_zip' => $this->campaignZip([
                    'index.php' => '<?php echo "gate";',
                    'assets/js/cwt.js' => 'console.log("cwt");',
                ]),
            ])
            ->assertRedirect(route('admin.articles.edit', $article));

        $this->assertFileExists($this->gate_root.'/open-story/index.php');
        $this->assertFileExists(public_path('assets/js/cwt.js'));

        $this->actingAs($editor)
            ->get(route('admin.articles.edit', $article))
            ->assertInertia(fn (Assert $page) => $page->where('lynceus_gate.deployed', true));
    }

    public function test_reupload_keeps_existing_verdicts(): void
    {
        $editor = User::factory()->editor()->create();
        $article = $this->makeArticle('keep-verdicts');
        $verdict = $this->gate_root.'/keep-verdicts/storage/verdicts/keep.json';
        File::ensureDirectoryExists(dirname($verdict));
        File::put($verdict, '{"keep":true}');
        File::put($this->gate_root.'/keep-verdicts/index.php', '<?php echo "old";');

        $this->actingAs($editor)
            ->post(route('admin.articles.lynceus-gate', $article), [
                'gate_zip' => $this->campaignZip([
                    'index.php' => '<?php echo "new";',
                ]),
            ])
            ->assertRedirect(route('admin.articles.edit', $article));

        $this->assertSame('<?php echo "new";', File::get($this->gate_root.'/keep-verdicts/index.php'));
        $this->assertSame('{"keep":true}', File::get($verdict));
    }

    public function test_zip_slip_and_missing_index_are_rejected(): void
    {
        $editor = User::factory()->editor()->create();
        $article = $this->makeArticle('safe-story');

        $this->actingAs($editor)
            ->post(route('admin.articles.lynceus-gate', $article), [
                'gate_zip' => $this->campaignZip([
                    '../escape.php' => '<?php echo "no";',
                    'index.php' => '<?php echo "gate";',
                ]),
            ])
            ->assertSessionHasErrors('gate_zip');

        $this->actingAs($editor)
            ->post(route('admin.articles.lynceus-gate', $article), [
                'gate_zip' => $this->campaignZip([
                    'readme.txt' => 'no index',
                ]),
            ])
            ->assertSessionHasErrors('gate_zip');

        $this->assertFileDoesNotExist($this->gate_root.'/safe-story/index.php');
        $this->assertFileDoesNotExist(dirname($this->gate_root).'/escape.php');
    }

    public function test_guest_cannot_upload_campaign_zip(): void
    {
        $article = $this->makeArticle('guest-story');

        $this->post(route('admin.articles.lynceus-gate', $article), [
            'gate_zip' => $this->campaignZip(['index.php' => '<?php echo "gate";']),
        ])->assertRedirect(route('login'));
    }

    private function makeArticle(string $slug): Article
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();

        return Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'slug' => $slug,
        ]);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function campaignZip(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lynceus-zip-');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE);
        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        return new UploadedFile($path, 'campaign.zip', 'application/zip', null, true);
    }
}
