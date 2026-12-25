<?php

namespace App\Models;

use App\Models\Concerns\HasActivity;
use App\Models\Concerns\HasFiles;
use App\Models\Concerns\HasListing;
use App\Models\Concerns\HasLogs;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ids are ULIDs: they sort by creation time like a counter, so the index stays compact, but cannot be guessed or counted.
 *
 * @property string $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class BaseModel extends Model
{
    use HasActivity, HasFiles, HasListing, HasLogs, HasUlids;
}
