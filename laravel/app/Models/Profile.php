<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = [
        'full_name', 'headline', 'phone', 'location', 'summary', 'skills',
        'education', 'experience', 'projects', 'company_name', 'website', 'resume_path',
        'company_logo_path', 'ceo_name', 'ceo_approval_rating', 'founded_year',
        'company_size', 'annual_revenue', 'industry',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
