<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QaqcTaskCatalog extends Model
{
    protected $table = 'qaqc_task_catalog';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'description', 'created_by'];
}
