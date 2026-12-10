<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyQuestion extends Model
{
    protected $fillable = ['company_id', 'asker_id', 'title', 'body'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asker_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CompanyAnswer::class);
    }
}
