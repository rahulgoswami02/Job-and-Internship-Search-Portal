<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyReview extends Model
{
    protected $fillable = [
        'company_id', 'reviewer_id', 'rating', 'title', 'body',
        'work_life_balance', 'pay_benefits', 'job_security_advancement', 'management', 'culture',
    ];

    public function votes()
    {
        return $this->hasMany(CompanyReviewVote::class);
    }

    public function company()
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
