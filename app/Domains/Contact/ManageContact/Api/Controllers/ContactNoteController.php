<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Domains\Contact\ManageContact\Services\UpdateContactNote;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;

/**
 * @group Contact management
 *
 * @subgroup Notes
 */
class ContactNoteController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:write');
        parent::__construct();
    }

    /**
     * Update contact note.
     *
     * Updates the personal note for a contact.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function update(Request $request, string $vaultId, string $contactId)
    {
        $contact = (new UpdateContactNote)->execute([
            'author_id' => Auth::user()->id,
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vaultId,
            'contact_id' => $contactId,
            'personal_note' => $request->input('personal_note'),
        ]);

        return new ContactResource($contact);
    }
}
