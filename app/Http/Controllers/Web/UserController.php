<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\WebResponseNotifyClientException;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Users\DestroyUserService;
use App\Services\Users\ListUserService;
use App\Services\Users\StoreUserService;
use App\Services\Users\UpdateUserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $this->authorize('read_users');

        $users = (new ListUserService)->run(
            request()->query(),
            ['role'],
            request()->get('pagination', true),
            request()->get('items_per_page', 20)
        );

        return Inertia::render('User/Index', compact('users'));
    }

    public function create(): Response
    {
        $this->authorize('create_users');

        $roles = Role::get(['id', 'label']);

        return Inertia::render('User/Create', compact('roles'));
    }

    public function store(StoreUserRequest $storeUserRequest): RedirectResponse
    {
        $this->authorize('create_users');

        $user = (new StoreUserService)->run($storeUserRequest->validated());

        session()->flash('success', 'Usuário criado com sucesso !');

        return redirect(route('users.show', $user));
    }

    public function show(User $user): Response
    {
        $this->authorize('read_users');

        $user = $user->load('role');

        return Inertia::render('User/Show', compact('user'));
    }

    public function edit(User $user): Response
    {
        $this->authorize('update_users');

        $roles = Role::get(['id', 'label']);
        $user = $user->load('role');

        return Inertia::render('User/Edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $updateUserRequest, User $user): RedirectResponse
    {
        $this->authorize('update_users');

        $user = (new UpdateUserService)->run($user, $updateUserRequest->validated());

        session()->flash('success', 'Usuário atualizado com sucesso !');

        return redirect(route('users.edit', $user));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete_users');

        if ($user->is(request()->user())) {
            throw new WebResponseNotifyClientException('Você não pode deletar o próprio usuário.');
        }

        (new DestroyUserService)->run($user);

        session()->flash('success', 'Usuário deletado com sucesso !');

        return redirect(route('users.index'));
    }
}
