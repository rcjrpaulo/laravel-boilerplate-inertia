<?php

namespace App\Services\Roles;

use App\Models\Role;

class StoreRolesService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function run(array $data): Role
    {
        request()->merge([
            'unexpected_error_message' => 'Oops ! Houve um problema ao tentar criar papel',
        ]);

        return Role::create($data);
    }
}
