<?php

namespace App\View\Pages\Admin\Vouchers;

use App\Models\JournalEntry;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class Index extends Page
{
    /**
     * @param  LengthAwarePaginator<int, JournalEntry>  $entries
     * @param  array{q: string, type: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $entries,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.vouchers.index');
    }

    /**
     * @return 'receipt'|'payment'|'other'
     */
    public function voucherKind(JournalEntry $entry): string
    {
        $ref = (string) $entry->reference;
        $desc = (string) $entry->description;

        if (str_starts_with($ref, 'REVENUE-') || str_contains($desc, 'قبض')) {
            return 'receipt';
        }

        if (str_starts_with($ref, 'EXPENSE-') || str_contains($desc, 'دفع') || str_contains($desc, 'صرف')) {
            return 'payment';
        }

        return 'other';
    }

    public function voucherKindLabel(JournalEntry $entry): string
    {
        return match ($this->voucherKind($entry)) {
            'receipt' => 'قبض',
            'payment' => 'دفع',
            default => 'سند',
        };
    }

    public function voucherKindBadge(JournalEntry $entry): string
    {
        return match ($this->voucherKind($entry)) {
            'receipt' => 'b-g',
            'payment' => 'b-m',
            default => 'b-k',
        };
    }

    public function voucherAmount(JournalEntry $entry): float
    {
        return round((float) $entry->lines->sum('debit'), 2);
    }

    public function cashSideLabel(JournalEntry $entry): string
    {
        $line = $entry->lines->first(function ($line) {
            $cat = $line->account?->category;

            return in_array($cat, ['cashbox', 'bank'], true);
        });

        if (! $line?->account) {
            return '—';
        }

        return $line->account->code.' — '.$line->account->name;
    }

    public function counterSideLabel(JournalEntry $entry): string
    {
        $line = $entry->lines->first(function ($line) {
            $cat = $line->account?->category;

            return ! in_array($cat, ['cashbox', 'bank'], true);
        });

        if (! $line?->account) {
            return '—';
        }

        return $line->account->code.' — '.$line->account->name;
    }
}
