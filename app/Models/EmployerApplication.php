<?php

namespace App\Models;

use App\Enums\EmployerApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $company_name
 * @property string|null $company_website
 * @property string|null $description
 * @property EmployerApplicationStatus $status
 * @property string|null $rejection_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable([
    'user_id',
    'company_name',
    'company_website',
    'description',
    'status',
    'rejection_reason',
    'reviewed_at',
])]
class EmployerApplication extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EmployerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Get the user who submitted the application.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
