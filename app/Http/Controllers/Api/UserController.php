<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $users = User::query()
            ->withCount('collectionItems')
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        $user->load(['collectionItems.media'])->loadCount('collectionItems');

        return new UserResource($user);
    }
}
