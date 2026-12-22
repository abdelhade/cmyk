<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderClientFile extends Model
{
    protected $fillable = [
        'order_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** حجم مقروء للإنسان (KB / MB) */
    public function humanSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1_048_576) {
            return round($bytes / 1_048_576, 1).' MB';
        }
        if ($bytes >= 1_024) {
            return round($bytes / 1_024, 0).' KB';
        }
        return $bytes.' B';
    }

    /** أيقونة بسيطة حسب نوع الملف */
    public function iconClass(): string
    {
        $ext = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        return match ($ext) {
            'pdf'                        => 'fa-file-pdf',
            'jpg', 'jpeg', 'png', 'webp' => 'fa-file-image',
            'ai', 'eps', 'svg', 'psd'    => 'fa-file-code',
            'zip', 'rar'                 => 'fa-file-zipper',
            default                      => 'fa-file',
        };
    }
}
