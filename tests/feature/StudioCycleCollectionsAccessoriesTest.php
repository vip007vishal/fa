<?php

namespace Tests\Feature;

use App\Services\StyleStudioService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

class StudioCycleCollectionsAccessoriesTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private BaseConnection $conn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conn = Database::connect();
        $this->conn->transBegin();
        session()->destroy();
    }

    protected function tearDown(): void
    {
        while ($this->conn->transDepth > 0) {
            $this->conn->transRollback();
        }
        parent::tearDown();
    }

    public function testStyleStudioContinuousLightDarkCycleWithEspressoTwice(): void
    {
        $service = new StyleStudioService($this->conn);
        $data    = $service->getStudioData();
        $cycle   = $service->buildThemeCycle($data['themes']);

        $expectedSlugs = [
            'warm-ivory',
            'espresso-atelier',
            'soft-porcelain',
            'deep-charcoal',
            'pale-neutral',
            'near-black',
            'subtle-champagne',
            'espresso-atelier',
        ];
        $this->assertSame($expectedSlugs, array_column($cycle, 'slug'));

        // Verify strict LIGHT -> DARK alternation and wrap-around
        $modes = array_column($cycle, 'contrast_mode');
        $this->assertSame(['light', 'dark', 'light', 'dark', 'light', 'dark', 'light', 'dark'], $modes);

        $wrapped = $service->nextThemeInCycle($data['themes'], count($cycle) - 1);
        $this->assertSame(0, $wrapped['cycle_index']);
        $this->assertSame('warm-ivory', $wrapped['theme']['slug']);
    }

    public function testShuffleOutfitAdvancesCycleExactlyOnceAndRespectsAllLocked(): void
    {
        $service = new StyleStudioService($this->conn);
        $data    = $service->getStudioData();

        $step1 = $service->shuffleOutfit($data, ['top' => 0, 'bottom' => 0, 'footwear' => 0], ['top' => false, 'bottom' => false, 'footwear' => false], null, null, [], null, 0);
        $this->assertTrue($step1['success']);
        $this->assertSame(1, $step1['theme_cycle_index']);
        $this->assertSame('espresso-atelier', $step1['recommended_theme']['slug']);

        $step2 = $service->shuffleOutfit($data, $step1['indices'], ['top' => false, 'bottom' => true, 'footwear' => true], null, 'top', [], null, 1);
        $this->assertTrue($step2['success']);
        $this->assertSame(2, $step2['theme_cycle_index']);
        $this->assertSame('soft-porcelain', $step2['recommended_theme']['slug']);

        // All locked -> shuffle fails and does not advance
        $locked = $service->shuffleOutfit($data, $step2['indices'], ['top' => true, 'bottom' => true, 'footwear' => true], null, null, [], null, 2);
        $this->assertFalse($locked['success']);
    }

    public function testNavigationIncludesHomeAndAccessories(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $this->assertStringContainsString('<a href="/" class="fox-nav-link is-active" aria-current="page">Home</a>', $home->getBody());
        $this->assertStringContainsString('href="/accessories"', $home->getBody());

        $acc = $this->get('/accessories');
        $acc->assertStatus(200);
        $this->assertStringContainsString('<a href="/accessories" class="fox-nav-link is-active" aria-current="page"', $acc->getBody());

        preg_match('/<nav class="fox-nav"[^>]*>(.*?)<\/nav>/s', $home->getBody(), $navMatch);
        $this->assertNotEmpty($navMatch[1]);
        preg_match_all('/<a\s+href="([^"]+)"[^>]*class="([^"]+)"[^>]*>([^<]+)<\/a>/', $navMatch[1], $links, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual(4, count($links));
        $this->assertSame('/collections', $links[2][1]);
        $this->assertSame('Collections', $links[2][3]);
        $this->assertSame('/shop', $links[3][1]);
        $this->assertSame('Shop', $links[3][3]);
        $this->assertStringContainsString('is-shop', $links[3][2]);

        $shop = $this->get('/shop');
        $shop->assertStatus(200);
        $this->assertStringContainsString('has-studio-hero', $shop->getBody());
    }

    public function testCollectionsPageRendersHeroAndThreePieceOutfits(): void
    {
        $res = $this->get('/collections');
        $res->assertStatus(200);
        $res->assertSee('campaign-hero');
        $res->assertSee('Composed');
        $res->assertSee('outfit-card');
        $res->assertSee('Open in Style Studio');
        $res->assertSee('Espresso');
    }

    public function testAccessoriesPageProductsTransparencyAndStudioIsolation(): void
    {
        $res = $this->get('/accessories');
        $res->assertStatus(200);
        $res->assertSee('campaign-hero');
        $res->assertSee('Sunglasses');
        $res->assertSee('Timepieces');
        $res->assertSee('Black &amp; Gold Club Sunglasses');
        $res->assertSee('Two-Tone Atelier Dress Watch');
        $res->assertSee('Burnished Cognac Leather Belt');

        // Accessories must never enter Style Studio garment slots
        $studioData = (new StyleStudioService($this->conn))->getStudioData();
        foreach ($studioData['slots'] as $slotItems) {
            foreach ($slotItems as $it) {
                $this->assertNotSame('Accessories', $it['category_name']);
            }
        }

        // Filter API with mode=accessories returns only accessories
        $filterRes = $this->get('/api/products/filter?mode=accessories');
        $filterRes->assertStatus(200);
        $json = json_decode($filterRes->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertGreaterThanOrEqual(13, $json['data']['total']);
        $this->assertStringNotContainsString('Nappa Zip Jacket', $json['data']['html']);

        // Every processed accessory WebP exists and has licence record
        $manifest = json_decode((string) file_get_contents(APPPATH . 'Database/Seeds/accessory_manifest.json'), true);
        $this->assertCount(13, $manifest);
        foreach ($manifest as $item) {
            $this->assertFileExists(FCPATH . ltrim($item['public_path'], '/'));
            $this->assertTrue($item['transparent']);
            $lic = $this->conn->table('asset_licence_records')->where('processed_filename', basename($item['public_path']))->countAllResults();
            $this->assertGreaterThanOrEqual(1, $lic);
        }
    }
}
