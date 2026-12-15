<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A photo besides the cover: back cover, inside pages. */
class BookImage extends Model
{
    protected $fillable = ['book_id', 'path', 'sort_order'];
}
