<?php

namespace App\Models;

use App\CallType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'uid',
        'password',
        'area_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
    public function defaultCallType(): ?CallType
    {
        // Match the role priority used by the incident form layout.
        if ($this->hasRole('cov_112')) return null;
        foreach (['op_01' => CallType::FIREFIGHTERS, 'edds' => CallType::EDDS, 'gas' => CallType::GAS] as $role => $type) {
            if ($this->hasRole($role)) return $type;
        }
        return null;
    }

    public function trainingScenarioRole(): ?string
    {
        if ($this->hasRole('cov_112')) return 'cov_112';
        return match ($this->defaultCallType()) {
            CallType::FIREFIGHTERS => 'op_01',
            CallType::EDDS => 'edds',
            CallType::GAS => 'gas',
            default => null,
        };
    }

    public function getRouteKeyName()
    {
        return 'uid';
    }
}
