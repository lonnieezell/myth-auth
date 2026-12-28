<?php

namespace Tests\Support\Models;

use Myth\Auth\Models\UserModel;
use Tests\Support\Entities\AppUser;

/**
 * An application's own user model. It leaves a mark on every user it
 * saves, so tests can tell whether the library has used it.
 */
class AppUserModel extends UserModel
{
    public const MARK = 'Saved by AppUserModel';

    protected $returnType   = AppUser::class;
    protected $beforeInsert = ['addMark'];
    protected $beforeUpdate = ['addMark'];

    protected function addMark(array $data): array
    {
        $data['data']['status_message'] = self::MARK;

        return $data;
    }
}
