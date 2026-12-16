<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class NonteachingPostMaster extends Entity
{
    protected array $_accessible = [
        'post_type' => true,
        'post_id'   => true,
        'post_desc' => true,
        'status'    => true,
        'created_at' => true,
        'updated_at' => true,
    ];
}
