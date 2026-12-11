<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DomainContactController extends Controller
{
    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'telephone' => [
                'required',
                'string',
                'regex:/^\+[1-9][0-9]{6,14}$/',
            ],
            'address_line_one' => ['required', 'string', 'max:200'],
            'address_line_two' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:30'],
            'country_code' => ['required', 'in:GB'],
            'user_id' => ['prohibited'],
        ]);
    }

    private function present(DomainContact $contact): array
    {
        return [
            'id' => $contact->id,
            'first_name' => $contact->first_name,
            'last_name' => $contact->last_name,
            'organisation' => $contact->organisation,
            'email' => $contact->email,
            'telephone' => $contact->telephone,
            'address_line_one' => $contact->address_line_one,
            'address_line_two' => $contact->address_line_two,
            'city' => $contact->city,
            'region' => $contact->region,
            'postal_code' => $contact->postal_code,
            'country_code' => $contact->country_code,
        ];
    }

    public function index(Request $request)
    {
        $contacts = DomainContact::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($contact) => $this->present($contact));

        return response()->json([
            'data' => $contacts,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $contact = DB::transaction(function () use (
            $request,
            $data
        ) {
            \App\Models\User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            abort_if(
                DomainContact::where(
                    'user_id',
                    $request->user()->id
                )->count() >= 20,
                422,
                'Maximum saved contact limit reached.'
            );

            $contact = new DomainContact();

            $contact->forceFill(array_merge($data, [
                'user_id' => $request->user()->id,
            ]))->save();

            return $contact;
        }, 3);

        return response()->json([
            'message' => 'Registrant contact created.',
            'data' => $this->present($contact),
        ], 201)->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $contact)
    {
        $data = $this->validated($request);

        $record = DB::transaction(function () use (
            $request,
            $contact,
            $data
        ) {
            $record = DomainContact::query()
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($contact);

            $used = DB::table('domains')
                ->where('domain_contact_id', $record->id)
                ->exists()
                || DB::table('domain_orders')
                    ->where('domain_contact_id', $record->id)
                    ->exists();

            abort_if(
                $used,
                409,
                'This contact is linked to an existing domain or order. Create a new contact instead.'
            );

            $record->forceFill($data)->save();

            return $record->fresh();
        }, 3);

        return response()->json([
            'message' => 'Registrant contact updated.',
            'data' => $this->present($record),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request, int $contact)
    {
        DB::transaction(function () use ($request, $contact) {
            $record = DomainContact::query()
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($contact);

            abort_if(
                DB::table('domains')
                    ->where('domain_contact_id', $record->id)
                    ->exists()
                || DB::table('domain_orders')
                    ->where('domain_contact_id', $record->id)
                    ->exists(),
                409,
                'This contact is associated with an existing domain or order.'
            );

            $record->delete();
        }, 3);

        return response()->json([
            'message' => 'Registrant contact deleted.',
        ])->header('Cache-Control', 'private, no-store');
    }
}
