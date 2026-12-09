<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\SearchRecipientUseCase;
use App\Features\Customers\Presentation\Http\Requests\SearchRecipientRequest;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RecipientController extends Controller
{
    public function __construct(
        private readonly SearchRecipientUseCase $searchRecipient,
    ) {}

    public function search(SearchRecipientRequest $request): JsonResponse
    {
        $recipient = $this->searchRecipient->execute(
            PhoneNumber::fromString($request->validated('phone')),
        );

        if ($recipient === null) {
            abort(404, 'No registered customer was found for this phone number.');
        }

        return response()->json(['recipient' => $recipient]);
    }
}
