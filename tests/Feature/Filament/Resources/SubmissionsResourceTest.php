<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Resources;

use AGC\Filament\Resources\ContactMessageResource;
use AGC\Filament\Resources\ContactMessageResource\Pages\ListContactMessages;
use AGC\Filament\Resources\ContactMessageResource\Pages\ViewContactMessage;
use AGC\Filament\Resources\JobApplicationResource;
use AGC\Filament\Resources\JobApplicationResource\Pages\ListJobApplications;
use AGC\Filament\Resources\JobApplicationResource\Pages\ViewJobApplication;
use AGC\Filament\Resources\NewsletterSubscriberResource;
use AGC\Filament\Resources\NewsletterSubscriberResource\Pages\ListNewsletterSubscribers;
use AGC\Infrastructure\Persistence\Eloquent\Models\ContactMessage;
use AGC\Infrastructure\Persistence\Eloquent\Models\JobApplication;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Auth\RoleTestSetupTrait;
use Tests\TestCase;

final class SubmissionsResourceTest extends TestCase
{
    use RefreshDatabase;
    use RoleTestSetupTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRolesAndPermissions();
        $this->withoutVite();
        Storage::fake('private');
    }

    private function application(?string $cv = 'cv-uploads/cv.pdf'): JobApplication
    {
        if ($cv !== null) {
            Storage::disk('private')->put($cv, 'cv');
        }

        return JobApplication::create([
            'name' => 'Anna', 'last_name' => 'Puig', 'email' => 'anna@example.com',
            'department' => 'fiscal', 'message' => 'Hola', 'cv_path' => $cv, 'privacy_accepted' => true,
        ]);
    }

    private function contactMessage(bool $emailSent = true): ContactMessage
    {
        return ContactMessage::create([
            'name' => 'Pere', 'email' => 'pere@example.com', 'subject' => 'Consulta', 'message' => 'Bon dia', 'email_sent' => $emailSent,
        ]);
    }

    public function test_only_super_admin_can_see_personal_data_by_default(): void
    {
        $urls = [
            JobApplicationResource::getUrl('index', panel: 'admin'),
            JobApplicationResource::getUrl('view', ['record' => $this->application()], panel: 'admin'),
            NewsletterSubscriberResource::getUrl('index', panel: 'admin'),
            ContactMessageResource::getUrl('index', panel: 'admin'),
            ContactMessageResource::getUrl('view', ['record' => $this->contactMessage()], panel: 'admin'),
        ];

        foreach (['viewer', 'editor', 'manager'] as $role) {
            $this->actingAs($this->userWithRole($role));
            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
        }

        $this->actingAs($this->userWithRole('super_admin'));
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_application_cv_can_be_downloaded(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        Livewire::test(ViewJobApplication::class, ['record' => $this->application()->id])
            ->assertSee('anna@example.com')
            ->callAction('downloadCv')
            ->assertFileDownloaded('CV_Anna_Puig.pdf', 'cv');

        Livewire::test(ViewJobApplication::class, ['record' => $this->application(cv: null)->id])
            ->assertActionHidden('downloadCv');
    }

    public function test_deleting_an_application_deletes_its_cv(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $application = $this->application();

        Livewire::test(ListJobApplications::class)
            ->assertCanSeeTableRecords([$application])
            ->callTableAction('delete', $application);

        $this->assertModelMissing($application);
        Storage::disk('private')->assertMissing('cv-uploads/cv.pdf');
    }

    public function test_subscribers_are_listed_with_their_status(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $active = NewsletterSubscriberModel::create(['email' => 'a@example.com', 'is_active' => true]);
        $inactive = NewsletterSubscriberModel::create(['email' => 'b@example.com', 'is_active' => false]);

        Livewire::test(ListNewsletterSubscribers::class)
            ->assertCanSeeTableRecords([$active, $inactive])
            ->filterTable('is_active', true)
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$inactive]);
    }

    public function test_opening_a_contact_message_marks_it_as_read(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $message = $this->contactMessage();
        $other = $this->contactMessage(emailSent: false);
        $this->assertSame('2', ContactMessageResource::getNavigationBadge());

        Livewire::test(ViewContactMessage::class, ['record' => $message->id])->assertSee('Bon dia');

        $this->assertNotNull($message->refresh()->read_at);
        $this->assertSame('1', ContactMessageResource::getNavigationBadge());
        Livewire::test(ListContactMessages::class)
            ->filterTable('read_at', false)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$message]);
    }

    public function test_contact_messages_can_be_deleted(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $message = $this->contactMessage();

        Livewire::test(ListContactMessages::class)->callTableAction('delete', $message);

        $this->assertModelMissing($message);
        $this->assertNull(ContactMessageResource::getNavigationBadge());
    }
}
