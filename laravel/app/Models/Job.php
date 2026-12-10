<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    protected $table = 'portal_jobs';

    protected $fillable = [
        'title', 'job_type', 'description', 'requirements', 'skills_required',
        'location', 'salary', 'last_date', 'is_active', 'is_demo',
        'business_unit', 'job_role', 'external_apply_url',
    ];

    protected function casts(): array
    {
        return ['last_date' => 'date', 'is_active' => 'boolean', 'is_demo' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_jobs')->withTimestamps();
    }

    public function hiddenBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'hidden_jobs')->withTimestamps();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('last_date')->orWhereDate('last_date', '>=', today()));
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $user
            ? $query->whereDoesntHave('hiddenBy', fn (Builder $hidden) => $hidden->where('users.id', $user->id))
            : $query;
    }

    public function getDaysUntilCloseAttribute(): ?int
    {
        return $this->last_date ? max((int) today()->diffInDays($this->last_date, false), 0) : null;
    }
}
