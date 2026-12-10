<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyReviewVote extends Model
{
    protected $fillable = ['company_review_id', 'user_id', 'vote'];

    public function review(): BelongsTo
    {
        return $this->belongsTo(CompanyReview::class, 'company_review_id');
    }
}
