<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyAnswer extends Model
{
    protected $fillable = ['company_question_id', 'answerer_id', 'body'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(CompanyQuestion::class, 'company_question_id');
    }

    public function answerer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answerer_id');
    }
}
