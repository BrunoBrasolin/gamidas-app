<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\BankCatalogType;
use App\Enums\BankChannel;
use App\Enums\BankDirection;
use App\Enums\BankReviewStatus;
use App\Services\Bank\TransactionClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A movement imported from the bank (a PIX, a card purchase, a transfer...)
 * waiting in its owner's inbox to be catalogued: as a household or personal
 * expense, linked to an expense that already exists, as income or an
 * investment, or ignored. Amounts are absolute cents with a direction.
 *
 * @property int $id
 * @property int $bank_account_id
 * @property int $user_id
 * @property string $pluggy_id
 * @property CarbonImmutable $date
 * @property string $description
 * @property int $amount_cents
 * @property BankDirection $direction
 * @property BankChannel $channel
 * @property string $bank_status POSTED or PENDING (an open card bill).
 * @property string|null $operation_type
 * @property string|null $counterparty_name
 * @property string|null $counterparty_document Masked.
 * @property string $match_key
 * @property int|null $installment_number
 * @property int|null $installment_count
 * @property string|null $pluggy_bill_id
 * @property CarbonImmutable|null $purchase_date
 * @property BankReviewStatus $review_status
 * @property BankCatalogType|null $catalog_type
 * @property string|null $ignore_reason
 * @property int|null $expense_occurrence_id
 * @property int|null $personal_transaction_id
 * @property int|null $offset_transaction_id The transaction this one cancels out: both sides of a pair point at each other; in a larger group they point at its hub (see offsetOthers()).
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $removed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read BankAccount $account
 * @property-read User $user
 * @property-read ExpenseOccurrence|null $expenseOccurrence
 * @property-read PersonalTransaction|null $personalTransaction
 * @property-read BankBill|null $bill
 * @property-read BankTransaction|null $offsetTransaction
 * @property-read Collection<int, BankTransaction> $offsetBy
 * @property-read Collection<int, BankSettlementItem> $settlementItems
 * @property-read Collection<int, BankSplitItem> $splitItems
 */
#[Fillable([
    'bank_account_id', 'user_id', 'pluggy_id', 'date', 'description', 'amount_cents', 'direction', 'channel',
    'bank_status', 'operation_type', 'counterparty_name', 'counterparty_document', 'match_key',
    'installment_number', 'installment_count', 'pluggy_bill_id', 'purchase_date', 'review_status',
    'catalog_type', 'ignore_reason', 'expense_occurrence_id', 'personal_transaction_id', 'offset_transaction_id',
    'reviewed_at', 'removed_at',
])]
class BankTransaction extends Model
{
    /**
     * Ignored automatically: paying the card bill is not a new expense, its
     * purchases already come in through the card.
     */
    public const IGNORED_BILL_PAYMENT = 'bill_payment';

    /**
     * Ignored by the owner.
     */
    public const IGNORED_BY_USER = 'user';

    /**
     * Cancelled out by another transaction (a refund and its charge).
     */
    public const IGNORED_OFFSET = 'offset';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'review_status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'amount_cents' => 'integer',
            'direction' => BankDirection::class,
            'channel' => BankChannel::class,
            'installment_number' => 'integer',
            'installment_count' => 'integer',
            'purchase_date' => DateOnly::class,
            'review_status' => BankReviewStatus::class,
            'catalog_type' => BankCatalogType::class,
            'reviewed_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->review_status === BankReviewStatus::Pending;
    }

    public function isCatalogued(): bool
    {
        return $this->review_status === BankReviewStatus::Catalogued;
    }

    public function isOffset(): bool
    {
        return $this->ignore_reason === self::IGNORED_OFFSET && $this->offset_transaction_id !== null;
    }

    public function isOutgoing(): bool
    {
        return $this->direction === BankDirection::Out;
    }

    /**
     * What rules are compared with: the main key (the counterparty, when
     * known) and the description without numbers, so a rule written from
     * either one matches.
     *
     * @return list<string>
     */
    public function ruleKeys(): array
    {
        return array_values(array_unique(array_filter([
            $this->match_key,
            TransactionClassifier::matchKey(null, $this->description),
        ], fn (string $key) => $key !== '')));
    }

    /**
     * The name to show: the counterparty when the bank sent one, otherwise
     * the description.
     */
    public function displayName(): string
    {
        return $this->counterparty_name ?? $this->description;
    }

    /**
     * @return BelongsTo<BankAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ExpenseOccurrence, $this>
     */
    public function expenseOccurrence(): BelongsTo
    {
        return $this->belongsTo(ExpenseOccurrence::class);
    }

    /**
     * @return BelongsTo<PersonalTransaction, $this>
     */
    public function personalTransaction(): BelongsTo
    {
        return $this->belongsTo(PersonalTransaction::class);
    }

    /**
     * The transaction this one cancels out.
     *
     * @return BelongsTo<BankTransaction, $this>
     */
    public function offsetTransaction(): BelongsTo
    {
        return $this->belongsTo(BankTransaction::class, 'offset_transaction_id');
    }

    /**
     * The transactions that point at this one as cancelled out.
     *
     * @return HasMany<BankTransaction, $this>
     */
    public function offsetBy(): HasMany
    {
        return $this->hasMany(BankTransaction::class, 'offset_transaction_id');
    }

    /**
     * Every other transaction this one cancels out with: the other side of a
     * pair, or the rest of the group, found through the hub they point at.
     *
     * @return list<BankTransaction>
     */
    public function offsetOthers(): array
    {
        $target = $this->offsetTransaction;

        if ($target === null) {
            return [];
        }

        return array_values(collect([$target])
            ->concat($this->offsetBy)
            ->concat($target->offsetBy)
            ->unique('id')
            ->reject(fn (BankTransaction $other) => $other->id === $this->id)
            ->sortBy('id')
            ->all());
    }

    /**
     * The household expenses a house settlement ("Acerto da casa") paid.
     *
     * @return HasMany<BankSettlementItem, $this>
     */
    public function settlementItems(): HasMany
    {
        return $this->hasMany(BankSettlementItem::class);
    }

    /**
     * The parts of a transaction whose value was split.
     *
     * @return HasMany<BankSplitItem, $this>
     */
    public function splitItems(): HasMany
    {
        return $this->hasMany(BankSplitItem::class)->orderBy('id');
    }

    /**
     * The credit card bill the transaction is in, once the bill is closed.
     *
     * @return BelongsTo<BankBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(BankBill::class, 'pluggy_bill_id', 'pluggy_id');
    }
}
