<?php

namespace App\Models;

use App\Enums\ResponseType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class Question extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'node_id',
        'title',
        'text',
        'hint',
        'placeholder',
        'response_type',
        'scale_id',
        'required',
        'allow_reflection',
        'order',
        'active',
    ];

    protected $casts = [
        'required' => 'boolean',
        'allow_reflection' => 'boolean',
        'active' => 'boolean',
    ];

    public function getComponentAttribute(): string
    {
        $type = ResponseType::tryFrom($this->attributes['response_type']);

        return $type->component() ?? 'text';
    }

    public function getNameAttribute(): string
    {
        return 'question_'.$this->attributes['id'];
    }

    public function getReflectionAttribute(): string
    {
        return 'question_'.$this->attributes['id'].'_reflection';
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function scale(): BelongsTo
    {
        return $this->belongsTo(Scale::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(QuestionVariant::class);
    }

    public function responses()
    {
        return $this->hasMany(Response::class, 'question_id');
    }
}
