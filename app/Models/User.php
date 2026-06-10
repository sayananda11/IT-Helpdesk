<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Profile attributes live in the role-specific table, but keeping these
     * virtual attributes makes the rest of the application pleasant to use.
     *
     * @var array<string, mixed>
     */
    private array $pendingProfileAttributes = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'hotel_unit',
        'profile_photo_path',
        'department',
        'password',
    ];

    public function roleLabel(): string
    {
        return match ($this->role) {
            'manager' => 'Cluster IT Manager',
            'support' => 'Tim IT Support',
            default => 'Karyawan Unit Hotel',
        };
    }

    protected static function booted(): void
    {
        static::created(fn (User $user) => $user->syncRoleProfile());
        static::updated(function (User $user) {
            if ($user->wasChanged('role')) {
                $user->syncRoleProfile();
            }
        });
    }

    public function itManager(): HasOne
    {
        return $this->hasOne(ItManager::class);
    }

    public function itSupport(): HasOne
    {
        return $this->hasOne(ItSupport::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function syncRoleProfile(array $attributes = []): void
    {
        if (! $this->exists) {
            $this->pendingProfileAttributes = array_merge($this->pendingProfileAttributes, $attributes);

            return;
        }

        $relation = $this->profileRelationName();
        $profileAttributes = array_merge(
            $this->existingProfileAttributes(),
            $this->pendingProfileAttributes,
            collect($attributes)->only($this->profileAttributeNames())->all(),
        );
        $profileAttributes['name'] ??= $this->email;

        $this->{$relation}()->updateOrCreate(
            ['user_id' => $this->id],
            $profileAttributes,
        );

        collect($this->profileRelations())
            ->reject(fn (string $profileRelation) => $profileRelation === $relation)
            ->each(fn (string $profileRelation) => $this->{$profileRelation}()->delete());

        $this->pendingProfileAttributes = [];
        collect($this->profileRelations())->each(fn (string $profileRelation) => $this->unsetRelation($profileRelation));
    }

    public function scopeWhereProfileNameLike(Builder $query, string $value): Builder
    {
        return $query->where(function (Builder $profileQuery) use ($value) {
            foreach ($this->profileRelations() as $relation) {
                $profileQuery->orWhereHas($relation, fn (Builder $query) => $query->where('name', 'like', "%{$value}%"));
            }
        });
    }

    public function getNameAttribute(): string
    {
        return (string) ($this->profileValue('name') ?? '');
    }

    public function setNameAttribute(?string $value): void
    {
        $this->setProfileAttribute('name', $value);
    }

    public function getDepartmentAttribute(): ?string
    {
        return $this->profileValue('department');
    }

    public function setDepartmentAttribute(?string $value): void
    {
        $this->setProfileAttribute('department', $value);
    }

    public function getHotelUnitAttribute(): ?string
    {
        return $this->profileValue('hotel_unit') ?? match ($this->role) {
            'manager' => 'Jakarta Area',
            'support' => 'Waringin Hospitality',
            default => null,
        };
    }

    public function setHotelUnitAttribute(?string $value): void
    {
        $this->setProfileAttribute('hotel_unit', $value);
    }

    public function getProfilePhotoPathAttribute(): ?string
    {
        return $this->profileValue('profile_photo_path');
    }

    public function setProfilePhotoPathAttribute(?string $value): void
    {
        $this->setProfileAttribute('profile_photo_path', $value);
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->filter()
            ->map(fn (string $part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->profile_photo_path
            ? asset('storage/'.$this->profile_photo_path)
            : null;
    }

    /**
     * @return list<string>
     */
    private function profileRelations(): array
    {
        return ['itManager', 'itSupport', 'employee'];
    }

    /**
     * @return list<string>
     */
    private function profileAttributeNames(): array
    {
        return ['name', 'department', 'hotel_unit', 'profile_photo_path'];
    }

    private function profileRelationName(): string
    {
        return match ($this->role) {
            'manager' => 'itManager',
            'support' => 'itSupport',
            default => 'employee',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function existingProfileAttributes(): array
    {
        foreach ($this->profileRelations() as $relation) {
            if ($profile = $this->{$relation}()->first()) {
                return $profile->only($this->profileAttributeNames());
            }
        }

        return [];
    }

    private function profileValue(string $attribute): ?string
    {
        if (array_key_exists($attribute, $this->pendingProfileAttributes)) {
            return $this->pendingProfileAttributes[$attribute];
        }

        $profile = $this->{$this->profileRelationName()};

        return $profile?->{$attribute};
    }

    private function setProfileAttribute(string $attribute, ?string $value): void
    {
        $this->pendingProfileAttributes[$attribute] = $value;

        if ($this->exists) {
            $this->syncRoleProfile();
        }
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function helpdeskNotifications(): HasMany
    {
        return $this->hasMany(HelpdeskNotification::class);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
