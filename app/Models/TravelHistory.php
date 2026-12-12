<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;

class TravelHistory extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shipment_id',
        'status',
        'feedback',
        'location',
        'map_link',
        'timestamp',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'timestamp' => 'datetime',
    ];

    /**
     * Define the relationship with the Shipment model.
     */
    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * Get the translated status label for the current email language.
     */
    public function statusLabel(): string
    {
        $key = 'mail.shipment_status.statuses.' . $this->status;

        return Lang::has($key) ? __($key) : $this->status;
    }
}
