<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DestroyUserService
{
    public function run(User $user): ?bool
    {
        request()->merge([
            'unexpected_error_message' => 'Oops ! Houve um problema ao tentar deletar usuário',
        ]);

        if ($user->photo && Storage::exists($user->photo)) {
            Storage::delete($user->photo);
        }

        return $user->delete();
    }
}
