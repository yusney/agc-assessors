<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use AGC\Filament\Resources\McpChangeResource\Pages\ListMcpChanges;
use AGC\Filament\Resources\McpTokenResource\Pages\ListMcpTokens;
use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpChange;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use AGC\Infrastructure\Persistence\Eloquent\Models\MenuItem;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\PageModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\ServiceModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use AGC\Infrastructure\Persistence\Eloquent\Models\TeamMemberModel;
use App\Mcp\FieldRules;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;

final class McpWriteTest extends McpTestCase
{
    private const TEXT = ['ca' => 'Hola', 'es' => 'Buenas', 'en' => 'Hello'];

    public function test_a_read_only_token_cannot_change_anything(): void
    {
        $service = $this->service();
        [, $plain] = McpToken::issue($this->admin, 'Reader', now()->addDay());

        $this->assertSame(['list-content', 'get-content', 'list-changes'], $this->rpc($plain, 'tools/list')->json('result.tools.*.name'));
        foreach (['update-content' => ['type' => 'service', 'id' => (string) $service->id, 'changes' => ['name.es' => 'X']], 'create-news-draft' => ['title' => self::TEXT, 'body' => self::TEXT], 'undo-change' => ['change_id' => 1]] as $tool => $arguments) {
            $response = $this->rpc($plain, 'tools/call', ['name' => $tool, 'arguments' => $arguments]);
            $this->assertNotNull($response->json('error'), $tool);
        }
        $this->assertSame('Buenas', $service->refresh()->getTranslation('name', 'es'));
        $this->assertSame(0, McpChange::count() + NewsModel::count());
    }

    public function test_every_type_can_be_changed_and_undone_without_touching_the_rest(): void
    {
        $records = [
            'home_section' => [HomeSection::create(['type' => 'stats', 'slug' => 's', 'title' => self::TEXT, 'sort_order' => 1, 'is_active' => true, 'settings' => ['stats' => [['value' => '+25', 'label' => self::TEXT]], 'secret' => 'kept']]), ['title.es' => 'Nuevo', 'settings.stats.0.value' => '+30', 'is_active' => false]],
            'service' => [$this->service(), ['name.es' => 'Nuevo', 'description.ca' => '<p>Nou</p>', 'active' => false]],
            'office' => [EloquentOffice::create(['name' => self::TEXT, 'address' => self::TEXT, 'city' => self::TEXT, 'slug' => self::TEXT, 'phone' => '+34 1', 'is_active' => true]), ['address.es' => 'Nueva', 'phone' => '+34 93 862 61 00', 'manager_name.ca' => 'Anna']],
            'team_member' => [TeamMemberModel::create(['name' => 'Anna', 'email' => 'private@example.com', 'role' => self::TEXT, 'active' => true, 'sort_order' => 1]), ['role.en' => 'Partner', 'sort_order' => 4]],
            'news' => [NewsModel::create(['slug' => 'n', 'title' => self::TEXT, 'excerpt' => self::TEXT, 'body' => self::TEXT, 'published' => true]), ['title.ca' => 'Nou', 'published' => false]],
            'page' => [PageModel::create(['slug' => 'p', 'title' => self::TEXT, 'content' => self::TEXT, 'published' => true]), ['content.en' => '<p>New</p>']],
            'menu_item' => [MenuItem::create(['label' => self::TEXT, 'url_path' => '/x', 'sort_order' => 1, 'is_active' => true]), ['label.es' => 'Nuevo']],
        ];

        foreach ($records as $type => [$record, $changes]) {
            $original = $this->state($record);
            $result = $this->write('update-content', ['type' => $type, 'id' => (string) $record->id, 'changes' => $changes]);
            $this->assertFalse($result['error'], $type.$result['text']);

            $now = $this->callTool('get-content', ['type' => $type, 'id' => (string) $record->id])['data']['fields'];
            foreach ($changes as $path => $value) {
                $this->assertSame($value, data_get($now, $path), "{$type} {$path}");
            }
            $this->assertFalse($this->write('undo-change', ['change_id' => $result['data']['change_id']])['error'], $type);
            $this->assertEquals($original, $this->state($record), $type);
        }
        $this->assertTrue($this->write('undo-change', ['change_id' => 1])['error']);
    }

    public function test_a_setting_keeps_its_private_fields(): void
    {
        SiteSetting::set('contact_settings', ['phone' => '+34 862', 'title' => self::TEXT, 'contact_destination_email' => 'private@example.com']);

        $result = $this->write('update-content', ['type' => 'setting', 'id' => 'contact_settings', 'changes' => ['phone' => '+34 93 862 61 00', 'hours.ca' => '9-14 h']]);
        $this->assertFalse($result['error'], $result['text']);
        $this->assertSame('+34 93 862 61 00', SiteSetting::get('contact_settings')['phone']);
        $this->assertSame('private@example.com', SiteSetting::get('contact_settings')['contact_destination_email']);
        $this->assertStringNotContainsString('private@example.com', $this->callTool('list-changes')['text']);
        $this->assertTrue($this->write('update-content', ['type' => 'setting', 'id' => 'contact_settings', 'changes' => ['contact_destination_email' => 'evil@example.com']])['error']);

        $this->assertFalse($this->write('update-content', ['type' => 'setting', 'id' => 'seo.global.es.title', 'changes' => ['value' => 'AGC']])['error']);
        $this->assertSame('AGC', SiteSetting::get('seo.global.es.title'));
        $this->assertFalse($this->write('undo-change', ['change_id' => McpChange::max('id')])['error']);
        $this->assertFalse(SiteSetting::where('key', 'seo.global.es.title')->exists());
        $this->assertTrue($this->write('update-content', ['type' => 'setting', 'id' => 'footer', 'changes' => ['phone' => '1']])['error']);
    }

    /** @param  array<string, mixed>  $changes */
    #[TestWith(['service', ['slug' => 'other']])]
    #[TestWith(['service', ['name.fr' => 'Bonjour']])]
    #[TestWith(['service', ['name.ca' => '']])]
    #[TestWith(['service', ['name.es' => '<img src=x onerror=alert(1)']])]
    #[TestWith(['service', ['name.es' => ['a']]])]
    #[TestWith(['service', ['active' => 'yes']])]
    #[TestWith(['service', ['cover_media_id' => 3]])]
    #[TestWith(['service', ['seo_title.es' => 'A title that is far too long for a search engine and is therefore refused']])]
    #[TestWith(['service', []])]
    #[TestWith(['home_section', ['cta_url' => 'javascript:alert(1)']])]
    #[TestWith(['home_section', ['cta_url' => '//evil.example']])]
    #[TestWith(['home_section', ['settings.stats.7.value' => '1']])]
    #[TestWith(['home_section', ['settings.stats.1' => ['value' => '1']]])]
    #[TestWith(['home_section', ['settings.stats' => []]])]
    #[TestWith(['home_section', ['settings.stats_design' => 'other']])]
    #[TestWith(['home_section', ['settings.stats.x.value' => '1']])]
    #[TestWith(['home_section', ['settings.stats.-1.value' => '1']])]
    #[TestWith(['home_section', ['settings.stats.00.value' => '1']])]
    #[TestWith(['home_section', ['settings.stats.١.value' => '1']])]
    #[TestWith(['home_section', ['settings.stats.0.value' => 'This figure is far too long for the statistics section']])]
    #[TestWith(['news', ['published' => true]])]
    public function test_invalid_changes_are_refused_and_save_nothing(string $type, array $changes): void
    {
        $record = match ($type) {
            'service' => $this->service(),
            'home_section' => HomeSection::create(['type' => 'stats', 'slug' => 's', 'title' => self::TEXT, 'sort_order' => 1, 'is_active' => true, 'settings' => ['stats' => [['value' => '+25', 'label' => self::TEXT]]]]),
            'news' => NewsModel::create(['slug' => 'n', 'title' => self::TEXT, 'excerpt' => self::TEXT, 'body' => self::TEXT, 'published' => false]),
        };
        $before = $record->fresh()->toArray();
        $field = $type === 'news' ? 'title.es' : ($type === 'service' ? 'name.en' : 'title.en');

        // A valid field next to an invalid one is not saved either.
        $result = $this->write('update-content', ['type' => $type, 'id' => (string) $record->id, 'changes' => $changes === [] ? [] : [$field => 'Valid', ...$changes]]);

        $this->assertTrue($result['error']);
        $this->assertSame($before, $record->fresh()->toArray());
        $this->assertSame(0, McpChange::count());
    }

    public function test_html_is_cleaned(): void
    {
        $service = $this->service();
        $html = '<h2>Hola</h2><p onclick="x()" style="position:fixed">Text <a href="/contacte">aquí</a> <a href="javascript:alert(1)">no</a></p><script>alert(1)</script><iframe src="https://evil.example"></iframe><img src="/a.jpg" onerror="x()" alt="Foto">';
        $this->assertFalse($this->write('update-content', ['type' => 'service', 'id' => (string) $service->id, 'changes' => ['description.ca' => $html]])['error']);

        $saved = $service->refresh()->getTranslation('description', 'ca');
        $this->assertStringContainsString('<h2>Hola</h2>', $saved);
        $this->assertStringContainsString('<a href="/contacte">', $saved);
        $this->assertStringContainsString('src="/a.jpg"', $saved);
        foreach (['script', 'iframe', 'onclick', 'onerror', 'javascript', 'style'] as $bad) {
            $this->assertStringNotContainsString($bad, $saved);
        }
    }

    public function test_the_format_of_the_panel_editor_is_kept(): void
    {
        $html = '<h1>Uno</h1><h5>Cinco</h5><p style="text-align: center">Centro <span class="color" data-color="red" style="--color: #ff0000; --dark-color: #ff0000">rojo</span></p>'
            .'<div class="grid-layout" data-cols="2" style="--cols: repeat(2, minmax(0, 1fr))"><div class="grid-layout-col" data-col-span="1" style="--col-span: span 1 / span 1"><p>A</p></div></div>'
            .'<table><tbody><tr><td colspan="2" rowspan="1">B</td></tr></tbody></table><pre><code>c</code></pre><p><a target="_blank" rel="noopener" href="https://x.example">link</a></p>';
        $this->assertSame($html, FieldRules::clean('news', '1', 'body.ca', $html));

        $unsafe = FieldRules::clean('news', '1', 'body.ca', '<custom-box>texto</custom-box><p class="fixed color inset-0" style="position: fixed; text-align: end; --color: url(https://evil.example)" id="x">b</p><form>f</form>');
        $this->assertSame('texto<p class="color" style="text-align: end">b</p>', $unsafe);
    }

    public function test_a_setting_keeps_its_shape(): void
    {
        $write = fn (string $id, array $changes): bool => $this->write('update-content', ['type' => 'setting', 'id' => $id, 'changes' => $changes])['error'];

        SiteSetting::set('footer', ['description' => self::TEXT]);
        $this->assertTrue($write('footer', ['description' => 'solo']));
        SiteSetting::set('footer', ['description' => 'Texto antiguo']);
        $this->assertTrue($write('footer', ['description.es' => 'nuevo']));
        $this->assertSame(['description' => 'Texto antiguo'], SiteSetting::get('footer'));
        $this->assertFalse($write('footer', ['description' => 'Texto nuevo']));

        $social = [['platform' => 'linkedin', 'url' => 'https://a.example', 'is_active' => true]];
        SiteSetting::set('social_networks', $social);
        foreach ([['x.url' => 'https://b.example'], ['1.url' => 'https://b.example'], ['0.url' => '/contacte'], ['0.url' => '']] as $changes) {
            $this->assertTrue($write('social_networks', $changes));
        }
        $this->assertSame($social, SiteSetting::get('social_networks'));
        $this->assertFalse($write('social_networks', ['0.url' => 'https://b.example']));
    }

    public function test_undo_never_publishes_what_a_person_edited_later(): void
    {
        $page = PageModel::create(['slug' => 'p', 'title' => self::TEXT, 'content' => self::TEXT, 'published' => true]);
        $id = $this->write('update-content', ['type' => 'page', 'id' => (string) $page->id, 'changes' => ['published' => false]])['data']['change_id'];
        $this->travel(1)->minutes();
        $page->refresh()->setTranslation('content', 'ca', 'Esborrany')->save();

        $this->assertTrue($this->write('undo-change', ['change_id' => $id])['error']);
        $this->assertFalse($page->refresh()->published);
    }

    public function test_a_section_only_takes_its_own_fields_and_links_that_fit(): void
    {
        $section = HomeSection::create(['type' => 'intro', 'slug' => 'i', 'title' => self::TEXT, 'sort_order' => 1, 'is_active' => true]);
        $write = fn (string $url): bool => $this->write('update-content', ['type' => 'home_section', 'id' => (string) $section->id, 'changes' => ['cta_url' => $url]])['error'];
        $this->assertTrue($this->write('update-content', ['type' => 'home_section', 'id' => (string) $section->id, 'changes' => ['settings.stats.0' => ['value' => '1', 'label' => self::TEXT]]])['error']);
        $this->assertTrue($write('/'.str_repeat('a', 255)));
        $this->assertFalse($write('/'.str_repeat('a', 254)));
    }

    public function test_a_figure_and_a_badge_can_be_added_and_undone(): void
    {
        $stats = HomeSection::create(['type' => 'stats', 'slug' => 's', 'title' => self::TEXT, 'sort_order' => 1, 'is_active' => true, 'settings' => ['stats' => [['value' => '+25', 'label' => self::TEXT]]]]);
        $new = ['value' => 'UNE 420001', 'label' => self::TEXT];
        $result = $this->write('update-content', ['type' => 'home_section', 'id' => (string) $stats->id, 'changes' => ['settings.stats.1' => $new]]);
        $this->assertFalse($result['error'], $result['text']);
        $this->assertSame($new, $stats->refresh()->settings['stats'][1]);
        $this->assertFalse($this->write('undo-change', ['change_id' => $result['data']['change_id']])['error']);
        $this->assertCount(1, $stats->refresh()->settings['stats']);

        $texts = ['title_ca' => 'A', 'title_es' => 'B', 'title_en' => 'C', 'subtitle_ca' => '', 'subtitle_es' => '', 'subtitle_en' => ''];
        SiteSetting::set('trust_bar', [$texts + ['is_active' => true, 'sort_order' => 1]]);
        $this->assertFalse($this->write('update-content', ['type' => 'setting', 'id' => 'trust_bar', 'changes' => ['1' => $texts]])['error']);
        $this->assertTrue(SiteSetting::get('trust_bar')[1]['is_active']);
        $this->assertCount(2, SiteSetting::get('trust_bar'));
    }

    public function test_undo_is_refused_when_someone_changed_the_field_later(): void
    {
        $service = $this->service();
        $id = $this->write('update-content', ['type' => 'service', 'id' => (string) $service->id, 'changes' => ['name.es' => 'Nuevo', 'name.en' => 'New']])['data']['change_id'];
        $service->refresh()->setTranslation('name', 'es', 'A mano')->save();

        $this->assertTrue($this->write('undo-change', ['change_id' => $id])['error']);
        $this->assertSame(['ca' => 'Hola', 'es' => 'A mano', 'en' => 'New'], $service->refresh()->getTranslations('name'));
        $this->assertNull(McpChange::sole()->reverted_at);
    }

    public function test_a_new_article_stays_as_a_draft(): void
    {
        $this->withoutVite();
        $arguments = ['title' => ['ca' => 'Nova llei'], 'body' => ['ca' => '<p>Text</p><script>x</script>']];
        $this->assertFalse($this->write('create-news-draft', $arguments)['error']);
        $result = $this->write('create-news-draft', $arguments);

        $this->assertSame(['nova-llei', 'nova-llei-2'], NewsModel::orderBy('id')->pluck('slug')->all());
        $article = NewsModel::find($result['data']['id']);
        $this->assertFalse($article->published);
        $this->assertSame('<p>Text</p>', $article->getTranslation('body', 'ca'));
        $this->get('/actualitat/nova-llei')->assertNotFound();
        $this->assertTrue($this->write('undo-change', ['change_id' => $result['data']['change_id']])['error']);
        $this->assertTrue($this->write('create-news-draft', ['title' => ['es' => 'Solo español'], 'body' => ['es' => 'x']])['error']);
        $this->assertSame(2, NewsModel::count());
    }

    public function test_admin_sees_the_history_and_undoes_a_change(): void
    {
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $service = $this->service();
        $this->write('update-content', ['type' => 'service', 'id' => (string) $service->id, 'changes' => ['name.es' => 'Nuevo']]);
        $change = McpChange::sole();
        McpToken::query()->delete();
        $this->assertSame('Writer', $change->refresh()->token_name);

        $this->actingAs($this->userWithRole('manager'));
        $this->get('/admin/mcp-changes')->assertForbidden();

        $this->actingAs($this->admin);
        Livewire::test(ListMcpChanges::class)
            ->assertCanSeeTableRecords([$change])
            ->mountAction(TestAction::make('details')->table($change))
            ->assertMountedActionModalSee(['name.es', 'Buenas', 'Nuevo']);
        Livewire::test(ListMcpChanges::class)->callAction(TestAction::make('undo')->table($change))->assertNotified('Cambio deshecho');

        $this->assertSame('Buenas', $service->refresh()->getTranslation('name', 'es'));
        $this->assertSame($this->admin->name, $change->refresh()->reverted_by);

        Livewire::test(ListMcpTokens::class)->callAction('issue', ['name' => 'W', 'days' => 30, 'can_write' => true]);
        $this->assertTrue(McpToken::sole()->can_write);
    }

    public function test_long_lists_are_split_in_pages(): void
    {
        for ($i = 0; $i < 51; $i++) {
            NewsModel::create(['slug' => "n{$i}", 'title' => self::TEXT, 'excerpt' => self::TEXT, 'body' => self::TEXT, 'published' => false]);
        }
        $this->assertCount(50, $this->callTool('list-content', ['type' => 'news'])['data']['items']);
        $second = $this->callTool('list-content', ['type' => 'news', 'page' => 2])['data'];
        $this->assertCount(1, $second['items']);
        $this->assertSame([2, 2], [$second['page'], $second['pages']]);
    }

    /** @return array<string, mixed> stored values, where an empty translation equals none */
    private function state(Model $record): array
    {
        return array_map(fn (mixed $value): mixed => $value === [] ? null : $value, Arr::except($record->fresh()->toArray(), 'updated_at'));
    }

    private function service(): ServiceModel
    {
        return ServiceModel::create(['slug' => 'x', 'name' => self::TEXT, 'description' => self::TEXT, 'active' => true, 'sort_order' => 1]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{error: bool, text: string, data: mixed}
     */
    private function write(string $tool, array $arguments): array
    {
        return $this->callTool($tool, $arguments, canWrite: true);
    }
}
