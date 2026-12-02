<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageSubmission extends Model
{
    protected $fillable = ['landing_page_id', 'form_type', 'name', 'email', 'phone', 'message', 'data', 'ip_address'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function landingPage()
    {
        return $this->belongsTo(LandingPage::class);
    }
}
