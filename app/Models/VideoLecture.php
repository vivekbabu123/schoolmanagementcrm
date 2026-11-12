<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoLecture extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','edu_class_id','section_id','uploaded_by',
        'title','description','video_type','video_url','file_path',
        'duration_minutes','subject','is_published','published_at',
    ];

    protected $casts = ['is_published' => 'boolean', 'published_at' => 'datetime'];

    public function institute(): BelongsTo   { return $this->belongsTo(Institute::class); }
    public function eduClass(): BelongsTo    { return $this->belongsTo(EduClass::class, 'edu_class_id'); }
    public function section(): BelongsTo     { return $this->belongsTo(Section::class); }
    public function uploadedBy(): BelongsTo  { return $this->belongsTo(User::class, 'uploaded_by')->withTrashed(); }

    public function youtubeId(): ?string {
        if (!$this->video_url) return null;
        preg_match('/(?:v=|youtu\.be\/)([A-Za-z0-9_-]{11})/', $this->video_url, $m);
        return $m[1] ?? null;
    }

    public function thumbnailUrl(): string {
        $id = $this->youtubeId();
        return $id ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg" : '';
    }

    public function embedUrl(): ?string {
        $id = $this->youtubeId();
        return $id ? "https://www.youtube.com/embed/{$id}" : null;
    }
}
