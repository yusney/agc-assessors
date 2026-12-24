<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use AGC\Infrastructure\Persistence\Eloquent\Models\MenuItem;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\PageModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\ServiceModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use AGC\Infrastructure\Persistence\Eloquent\Models\TeamMemberModel;
use App\Mcp\ContentCatalog;

final class McpReadTest extends McpTestCase
{
    public function test_every_type_can_be_listed_and_read_in_the_three_languages(): void
    {
        $text = ['ca' => 'Hola', 'es' => 'Buenas', 'en' => 'Hello'];
        $records = [
            'home_section' => HomeSection::create(['type' => 'stats', 'slug' => 's', 'title' => $text, 'sort_order' => 1, 'is_active' => true, 'settings' => ['stats' => [['value' => '+30', 'label' => $text]], 'secret' => 'hidden']]),
            'service' => ServiceModel::create(['slug' => 'x', 'name' => $text, 'description' => $text, 'active' => true, 'sort_order' => 1]),
            'office' => EloquentOffice::create(['name' => $text, 'address' => $text, 'city' => $text, 'slug' => $text, 'phone' => '+34 1', 'is_active' => true]),
            'team_member' => TeamMemberModel::create(['name' => 'Anna', 'email' => 'private@example.com', 'role' => $text, 'active' => true, 'sort_order' => 1]),
            'news' => NewsModel::create(['slug' => 'n', 'title' => $text, 'excerpt' => $text, 'body' => $text, 'published' => false]),
            'page' => PageModel::create(['slug' => 'p', 'title' => $text, 'content' => $text, 'published' => true]),
            'menu_item' => MenuItem::create(['label' => $text, 'url_path' => '/x', 'sort_order' => 1, 'is_active' => true]),
        ];
        $this->assertSame([...array_keys($records), 'setting'], array_keys($this->callTool('list-content')['data']['types']));

        foreach ($records as $type => $record) {
            $this->assertSame((string) $record->id, $this->callTool('list-content', ['type' => $type])['data']['items'][0]['id'], $type);
            $item = $this->callTool('get-content', ['type' => $type, 'id' => (string) $record->id]);
            $this->assertContains($text, $item['data']['fields'], $type);
            $this->assertStringNotContainsString('private@example.com', $item['text']);
            $this->assertStringNotContainsString('hidden', $item['text']);
        }
        $home = $this->callTool('get-content', ['type' => 'home_section', 'id' => (string) $records['home_section']->id]);
        $this->assertSame([['value' => '+30', 'label' => $text]], $home['data']['fields']['settings']['stats']);
    }

    public function test_settings_never_reveal_the_private_destination_emails(): void
    {
        SiteSetting::set('contact_settings', ['phone' => '+34 1', 'title' => ['ca' => 'Contacte'], 'contact_destination_email' => 'private@example.com']);
        SiteSetting::set('careers_page', ['hero_title' => ['ca' => 'Feina'], 'form_privacy_text' => ['ca' => 'Privacitat'], 'form_destination_email' => 'private@example.com']);
        SiteSetting::set('seo.global.es.title', 'AGC');
        SiteSetting::set('other', ['x' => 'private@example.com']);

        foreach (array_keys(ContentCatalog::settings()) as $id) {
            $result = $this->callTool('get-content', ['type' => 'setting', 'id' => $id]);
            $this->assertFalse($result['error'], $id);
            $this->assertStringNotContainsString('private@example.com', $result['text']);
        }
        $this->assertSame(['title' => ['ca' => 'Contacte'], 'phone' => '+34 1'], array_reverse($this->callTool('get-content', ['type' => 'setting', 'id' => 'contact_settings'])['data']['fields']));
        $this->assertSame('Privacitat', $this->callTool('get-content', ['type' => 'setting', 'id' => 'careers_page'])['data']['fields']['form_privacy_text']['ca']);
        $this->assertSame('AGC', $this->callTool('get-content', ['type' => 'setting', 'id' => 'seo.global.es.title'])['data']['fields']['value']);
        $this->assertTrue($this->callTool('get-content', ['type' => 'setting', 'id' => 'other'])['error']);
    }

    public function test_anything_outside_the_catalog_is_refused(): void
    {
        foreach (['user', 'job_application', 'newsletter_subscriber', 'mcp_token'] as $type) {
            $this->assertTrue($this->callTool('list-content', ['type' => $type])['error'], $type);
            $this->assertTrue($this->callTool('get-content', ['type' => $type, 'id' => '1'])['error'], $type);
        }
        foreach (['999', '1 OR 1=1', '99999999999999999999'] as $id) {
            $this->assertTrue($this->callTool('get-content', ['type' => 'service', 'id' => $id])['error'], $id);
        }
    }
}
