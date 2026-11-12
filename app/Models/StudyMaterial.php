<?php
namespace App\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyMaterial extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','edu_class_id','section_id','uploaded_by',
        'title','description','subject','file_path','file_name',
        'file_size','file_type','is_published','allow_download','published_at',
    ];
    protected $casts = ['is_published'=>'boolean','allow_download'=>'boolean','published_at'=>'datetime'];

    public function uploader(): BelongsTo  { return $this->belongsTo(User::class,'uploaded_by')->withTrashed(); }
    public function eduClass(): BelongsTo  { return $this->belongsTo(EduClass::class,'edu_class_id'); }
    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }

    public function fileIcon(): string {
        return match($this->file_type) {
            'pdf'   => 'bi-file-earmark-pdf-fill',
            'doc'   => 'bi-file-earmark-word-fill',
            'ppt'   => 'bi-file-earmark-ppt-fill',
            'image' => 'bi-file-earmark-image-fill',
            default => 'bi-file-earmark-fill',
        };
    }
    public function fileIconColor(): string {
        return match($this->file_type) {
            'pdf'   => 'text-danger',
            'doc'   => 'text-primary',
            'ppt'   => 'text-warning',
            'image' => 'text-success',
            default => 'text-muted',
        };
    }
    public function fileSizeLabel(): string {
        $kb = $this->file_size / 1024;
        return $kb > 1024 ? round($kb/1024,1).' MB' : round($kb,0).' KB';
    }
}