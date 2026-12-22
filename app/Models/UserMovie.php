<?php

namespace App\Models;

use App\Enums\Tier;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A movie the user marked as watched and, once ranked, its place in their
 * tier list.
 *
 * @property int $id
 * @property int $user_id
 * @property int $tmdb_id
 * @property string $title
 * @property string|null $original_title
 * @property int|null $year
 * @property string|null $poster_path TMDB image path ("/abc.jpg").
 * @property Tier|null $tier Null while the movie waits to be ranked.
 * @property int $position Order within the tier, from 0.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'tmdb_id', 'title', 'original_title', 'year', 'poster_path', 'tier', 'position'])]
class UserMovie extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tmdb_id' => 'integer', 'year' => 'integer', 'tier' => Tier::class, 'position' => 'integer'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
