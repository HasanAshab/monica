<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Domains\Contact\ManageContact\Services\ToggleFavoriteContactV2;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Support\Facades\Auth;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;

/**
 * @group Contact management
 *
 * @subgroup Favorites
 */
class ContactFavoriteController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:write');
        parent::__construct();
    }

    /**
     * Mark contact as favorite.
     *
     * Marks a contact as favorite.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function store(string $vaultId, string $contactId)
    {
        $contact = (new ToggleFavoriteContactV2)->execute([
            'author_id' => Auth::user()->id,
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'contact_id' => $contactId,
            'is_favorite' => true,
        ]);

        return new ContactResource($contact);
    }

    /**
     * Toggle favorite status.
     *
     * Toggles the favorite status of a contact.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function update(string $vaultId, string $contactId)
    {
        $contact = (new ToggleFavoriteContactV2)->execute([
            'author_id' => Auth::user()->id,
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'contact_id' => $contactId,
        ]);

        return new ContactResource($contact);
    }

    /**
     * Remove favorite from contact.
     *
     * Removes the favorite status from a contact.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function destroy(string $vaultId, string $contactId)
    {
        $contact = (new ToggleFavoriteContactV2)->execute([
            'author_id' => Auth::user()->id,
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'contact_id' => $contactId,
            'is_favorite' => false,
        ]);

        return new ContactResource($contact);
    }
}
