<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class ListUserService
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $relations
     * @return LengthAwarePaginator<int, User>|Collection<int, User>
     */
    public function run(array $filters = [], array $relations = [], bool $pagination = false, int $itemsPerPage = 20): LengthAwarePaginator|Collection
    {
        request()->merge([
            'unexpected_error_message' => 'Oops ! Houve um problema ao tentar listar usuários',
        ]);

        $query = User::filterByName(Arr::get($filters, 'name'))->with($relations);

        return $pagination
            ? $query->paginate($itemsPerPage)->withQueryString()
            : $query->get();
    }
}
