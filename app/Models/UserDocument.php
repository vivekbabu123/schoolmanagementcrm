<?php
namespace App\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDocument extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','user_id','title','document_type','description',
        'file_path','file_name','file_size','is_verified','verified_by','verified_at',
    ];
    protected $casts = ['is_verified'=>'boolean','verified_at'=>'datetime'];

    public function owner(): BelongsTo    { return $this->belongsTo(User::class,'user_id')->withTrashed(); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class,'verified_by')->withTrashed(); }

    public function typeLabel(): string {
        return match($this->document_type) {
            'degree'            => 'Degree',
            'certificate'       => 'Certificate',
            'experience_letter' => 'Experience Letter',
            'marksheet'         => 'Marksheet',
            'id_proof'          => 'ID Proof',
            'tc'                => 'Transfer Certificate',
            default             => 'Other',
        };
    }
    public function typeIcon(): string {
        return match($this->document_type) {
            'degree','marksheet' => 'bi-mortarboard-fill',
            'experience_letter'  => 'bi-briefcase-fill',
            'certificate'        => 'bi-patch-check-fill',
            'id_proof'           => 'bi-person-badge-fill',
            'tc'                 => 'bi-file-earmark-arrow-right-fill',
            default              => 'bi-file-earmark-fill',
        };
    }
    public function typeColor(): string {
        return match($this->document_type) {
            'degree','marksheet' => 'doc-type-degree',
            'experience_letter'  => 'doc-type-exp',
            'certificate'        => 'doc-type-cert',
            'id_proof'           => 'doc-type-id',
            default              => 'doc-type-other',
        };
    }
    public function fileSizeLabel(): string {
        $kb = $this->file_size / 1024;
        return $kb > 1024 ? round($kb/1024,1).' MB' : round($kb,0).' KB';
    }
}