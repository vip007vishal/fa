<?php

namespace Tests\Feature;

use App\Services\StyleStudioService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * Regression tests for Shop mega-menu category grouping/visibility
 * and complete Style Studio backdrop palette + auto-theme selection.
 */
class MegaMenuAndStudioPaletteTest extends CIUnitTestCase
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

    public function testMegaMenuIncludesAllSlotsAndRespectsVisibility(): void
    {
        $now = date('Y-m-d H:i:s');
        $slugMore = 'accessories-test-' . uniqid();
        $slugHidden = 'hidden-menu-' . uniqid();
        $slugInactive = 'inactive-cat-' . uniqid();

        $this->conn->table('categories')->insertBatch([
            [
                'name' => 'Leather Accessories', 'slug' => $slugMore, 'studio_slot' => 'none',
                'sort_order' => 50, 'is_active' => 1, 'show_in_menu' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Hidden Menu Cat', 'slug' => $slugHidden, 'studio_slot' => 'none',
                'sort_order' => 51, 'is_active' => 1, 'show_in_menu' => 0, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Disabled Cat', 'slug' => $slugInactive, 'studio_slot' => 'top',
                'sort_order' => 52, 'is_active' => 0, 'show_in_menu' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $res = $this->get('/about');
        $res->assertStatus(200);
        $res->assertSee('More categories');
        $res->assertSee('Leather Accessories');
        $res->assertSee('/category/' . $slugMore);
        $res->assertSee('Shop all');
        $res->assertDontSee('Hidden Menu Cat');
        $res->assertDontSee('Disabled Cat');
    }

    public function testAllSevenPresetThemesAndCustomThemeAppearInStudio(): void
    {
        $now = date('Y-m-d H:i:s');
        $customSlug = 'cognac-custom-' . uniqid();
        $this->conn->table('style_studio_themes')->insert([
            'name' => 'Cognac Custom', 'slug' => $customSlug,
            'bg_hex' => '#674837', 'surface_hex' => '#7A5642',
            'text_primary_hex' => '#F5F1E9', 'text_secondary_hex' => '#E5D8C8',
            'accent_hex' => '#D6C69F', 'border_hex' => '#8A624D',
            'button_bg_hex' => '#D6C69F', 'button_text_hex' => '#241813',
            'contrast_mode' => 'dark', 'is_default' => 0, 'is_active' => 1, 'sort_order' => 99,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $studio = $this->get('/style-studio');
        $studio->assertStatus(200);
        foreach ([
            'Warm Ivory', 'Espresso Atelier', 'Soft Porcelain', 'Pale Neutral',
            'Subtle Champagne', 'Deep Charcoal', 'Near Black', 'Cognac Custom',
        ] as $themeName) {
            $studio->assertSee($themeName . ' backdrop');
        }
    }

    public function testEvaluateThemeConsidersFullPaletteIncludingNearBlackAndEspresso(): void
    {
        $service = new StyleStudioService($this->conn);
        $themes  = $service->getStudioData()['themes'];

        $pickedSlugs = [];
        // Vary outfit IDs across light and warm/mixed combinations to confirm full palette eligibility
        for ($i = 1; $i <= 24; $i++) {
            $items = [
                ['studio_item_id' => $i, 'lightness' => 'light', 'colour_family' => 'ivory'],
                ['studio_item_id' => $i + 5, 'lightness' => 'light', 'colour_family' => 'cream'],
                ['studio_item_id' => $i + 9, 'lightness' => 'medium', 'colour_family' => 'brown'],
            ];
            $chosen = $service->evaluateTheme($items, $themes);
            $this->assertNotNull($chosen);
            $pickedSlugs[$chosen['slug']] = true;
        }

        $this->assertTrue(
            isset($pickedSlugs['espresso-atelier']) || isset($pickedSlugs['near-black']) || isset($pickedSlugs['deep-charcoal']),
            'Expected dark/warm luxury backdrops (including espresso-atelier / near-black) to be eligible for light/warm outfits.'
        );
    }
}
