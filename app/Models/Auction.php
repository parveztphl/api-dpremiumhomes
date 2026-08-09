<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;

class Auction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'user_email',
        'user_name',
        'property_name',
        'property_slug',
        'property_image',
        'location',
        'beds',
        'size',
        'type',
        'flat_no',
        'paid_amount',
        'starting_bid',
        'reserve_price',
        'duration_days',
        'start_date',
        'end_date',
        'status',
        'winner_user_id',
        'winner_user_name',
        'winner_user_email',
        'winning_bid',
        'platform_fee_percent',
        'referral_status',
        'referral_code_used',
        'referral_amount',
        'referral_message',
    ];

    protected $casts = [
        'paid_amount'    => 'decimal:2',
        'starting_bid'   => 'decimal:2',
        'reserve_price'  => 'decimal:2',
        'winning_bid'    => 'decimal:2',
        'start_date'     => 'date',
        'end_date'       => 'date',
    ];

    // ─── Relationships ───────────────────────────────────────────────

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class)->orderByDesc('amount');
    }

    public function highestBid(): HasOne
    {
        return $this->hasOne(Bid::class)->orderByDesc('amount');
    }

    // ─── Scopes ──────────────────────────────────────────────────────

    public function scopeLive(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('status', 'active')
                     ->where('start_date', '<=', $today)
                     ->where('end_date', '>=', $today);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('start_date', '>', $today)
                     ->whereIn('status', ['pending', 'active']);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeHot(Builder $query): Builder
    {
        return $query->withCount('bids')->orderByDesc('bids_count');
    }
}
