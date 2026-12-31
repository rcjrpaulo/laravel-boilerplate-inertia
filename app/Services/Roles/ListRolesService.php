<?php

namespace App\Services\Roles;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class ListRolesService
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $relations
     * @return LengthAwarePaginator<int, Role>|Collection<int, Role>
     */
    public function run(array $filters = [], array $relations = [], bool $pagination = false, int $itemsPerPage = 20): LengthAwarePaginator|Collection
    {
        request()->merge([
            'unexpected_error_message' => 'Oops ! Houve um problema ao tentar listar papéis',
        ]);

        $query = Role::filterByLabel(Arr::get($filters, 'label'))->with($relations);

        return $pagination
            ? $query->paginate($itemsPerPage)->withQueryString()
            : $query->get();
    }
}
