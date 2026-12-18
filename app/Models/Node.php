<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Openplain\FilamentTreeView\Concerns\HasTreeStructure;
use OwenIt\Auditing\Contracts\Auditable;

class Node extends Model implements Auditable
{
    use HasFactory;
    use HasTreeStructure;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'framework_id',
        'parent_id',
        'node_type_id',
        'name',
        'description',
        'colour',
        'order',
        'show_after_children',
    ];

    protected $casts = [
        'show_after_children' => 'boolean',
    ];

    public function framework(): BelongsTo
    {
        return $this->belongsTo(Framework::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(NodeType::class, 'node_type_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Node::class, 'parent_id')->orderBy('order');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function signposts(): HasMany
    {
        return $this->hasMany(Signpost::class);
    }
}
