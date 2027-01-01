<?php

namespace App\Services\Users;

use App\Models\User;

class StoreUserService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function run(array $data): User
    {
        request()->merge([
            'unexpected_error_message' => 'Oops ! Houve um problema ao tentar criar usuário',
        ]);

        $data['password'] = bcrypt($data['password']);

        // The uploaded file is saved right below; the photo column only receives the final path
        unset($data['photo']);

        $user = User::create($data);

        if (request()->hasFile('photo') && request()->file('photo')->isValid()) {
            $photo = request()->photo->store("files/user/{$user->id}");
            $user->update(['photo' => $photo]);
        }

        return $user->refresh();
    }
}
