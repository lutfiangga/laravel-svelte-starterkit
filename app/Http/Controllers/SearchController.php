<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SearchService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, #[CurrentUser] User $user, SearchService $search): JsonResponse
    {
        $input = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']]);

        return response()->json(['groups' => $search->find($user, $input['search'])]);
    }
}
