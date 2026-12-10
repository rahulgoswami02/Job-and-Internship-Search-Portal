<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationNotification extends Model
{
    protected $fillable = ['recipient_id', 'application_id', 'text', 'is_read'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
