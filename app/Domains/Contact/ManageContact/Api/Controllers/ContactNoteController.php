<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Domains\Contact\ManageContact\Services\UpdateContactNote;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;

/**
 * @group Contact management
 *
 * @subgroup Note
 */
class ContactNoteController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:write');
        parent::__construct();
    }

    /**
     * Update personal note.
     *
     * Updates the personal note for a contact.
     */
    #[BodyParam('personal_note', 'string', description: 'The personal note content.', required: false)]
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
