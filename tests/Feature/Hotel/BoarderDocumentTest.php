<?php

namespace Tests\Feature\Hotel;

use App\Models\Attachment;
use App\Models\Client;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Hotel\Models\Boarder;
use Tests\TestCase;

class BoarderDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function userOf(Client $client, string $role = 'receptionist'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    private function attachDocument(Boarder $boarder): Attachment
    {
        return app(FileUploadService::class)->attach($boarder, UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'), $boarder->documentDirectory(), 'local');
    }

    public function test_id_scans_are_stored_on_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), [
                'name' => 'Karim',
                'phone' => '01712345678',
                'photo' => UploadedFile::fake()->image('face.jpg'),
                'documents' => [UploadedFile::fake()->create('nid-front.pdf', 200, 'application/pdf'), UploadedFile::fake()->image('nid-back.jpg')],
            ])
            ->assertSessionHasNoErrors();

        $boarder = Boarder::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertCount(2, $boarder->attachments);
        $this->assertSame(['local'], $boarder->attachments->pluck('disk')->unique()->values()->all());
        Storage::disk('local')->assertExists($boarder->attachments->first()->path);
        Storage::disk('public')->assertExists($boarder->photo);
    }

    public function test_document_type_outside_the_allowed_list_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), [
                'name' => 'Karim', 'phone' => '01712345678',
                'documents' => [UploadedFile::fake()->create('script.php', 1, 'text/x-php')],
            ])
            ->assertSessionHasErrors('documents.0');
    }

    public function test_staff_with_view_permission_downloads_a_document(): void
    {
        Storage::fake('local');
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create();
        $document = $this->attachDocument($boarder);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.boarders.documents.show', [$boarder, $document]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_user_without_view_permission_cannot_download(): void
    {
        Storage::fake('local');
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create();
        $document = $this->attachDocument($boarder);

        $this->actingAs($this->userOf($client, 'user'))
            ->get(route('admin.hotel.boarders.documents.show', [$boarder, $document]))
            ->assertForbidden();
    }

    public function test_document_of_another_clients_boarder_is_not_found(): void
    {
        Storage::fake('local');
        $client = Client::factory()->withDefaultRoles()->create();
        $otherBoarder = Boarder::factory()->create();
        $document = $this->attachDocument($otherBoarder);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.boarders.documents.show', [$otherBoarder, $document]))
            ->assertNotFound();
    }

    public function test_document_cannot_be_reached_through_a_different_boarder(): void
    {
        Storage::fake('local');
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create();
        $otherBoarder = Boarder::factory()->create();
        $foreignDocument = $this->attachDocument($otherBoarder);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.boarders.documents.show', [$boarder, $foreignDocument]))
            ->assertNotFound();
    }

    public function test_ticked_document_is_removed(): void
    {
        Storage::fake('local');
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create();
        $document = $this->attachDocument($boarder);

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.boarders.update', $boarder), [
                'name' => $boarder->name, 'phone' => $boarder->phone, 'remove_documents' => [$document->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing($document->path);
    }
}
