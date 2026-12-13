<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow\Admin\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Admin\Resources\EsewaProofsResource\Pages;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Models\EsewaPaymentProof;

class EsewaProofsResource extends Resource
{
    protected static ?string $model = EsewaPaymentProof::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Esewa Payment Proof';

    protected static string|\UnitEnum|null $navigationGroup = 'Manual Esewa Flow';

    protected static ?string $modelLabel = 'Esewa Payment Proof';

    protected static ?string $pluralModelLabel = 'Esewa Payment Proofs';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'esewa-proofs';

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasPermission('*');
    }

    public static function canAccess(): bool
    {
        if (!auth()->check() || !auth()->user()->hasPermission('*')) {
            abort(403);
        }

        return true;
    }

    public static function shouldRegisterNavigation(): bool
    {
        try {
            return Schema::hasTable('esewa_payment_proofs')
                && auth()->check()
                && auth()->user()->hasPermission('*');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending'  => 'warning',
                        'rejected' => 'danger',
                        default    => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),

                TextColumn::make('invoice_id')
                    ->label('Invoice')
                    ->formatStateUsing(fn ($state): HtmlString => new HtmlString(
                        '<a href="' . url('/admin/invoices/' . $state . '/edit') . '"
                            class="text-primary-600 hover:underline font-mono font-semibold"
                            target="_blank">INV-' . e($state) . '</a>'
                    ))
                    ->sortable()
                    ->searchable(),

                TextColumn::make('user.name')
                    ->label('Client Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('transaction_id')
                    ->label('eSewa Txn ID')
                    ->copyable()
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('invoice.total')
                    ->label('Amount (NPR)')
                    ->formatStateUsing(fn ($state): string => 'NPR ' . number_format((float) $state, 2))
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Submitted At')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->label('View Screenshot')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->modalHeading(fn (EsewaPaymentProof $record): string =>
                        'eSewa Proof — Invoice INV-' . $record->invoice_id
                    )
                    ->modalContent(function (EsewaPaymentProof $record): HtmlString {
                        $imgUrl      = $record->imageUrl();
                        $invoice     = $record->invoice;
                        $user        = $record->user;
                        $badgeColor  = match ($record->status) {
                            'approved' => '#16a34a',
                            'rejected' => '#dc2626',
                            default    => '#d97706',
                        };
                        $invoiceLink = url('/admin/invoices/' . $record->invoice_id . '/edit');

                        $rows = [
                            ['eSewa Transaction ID', '<code style="font-family:monospace;font-weight:700;font-size:15px">' . e($record->transaction_id) . '</code>'],
                            ['Status', '<span style="background:' . $badgeColor . ';color:#fff;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600">' . ucfirst($record->status) . '</span>'],
                            ['Client Name', e($user?->name ?? 'N/A')],
                            ['Email', e($user?->email ?? 'N/A')],
                            ['Invoice', '<a href="' . $invoiceLink . '" style="color:#6366f1;font-weight:600" target="_blank">INV-' . e($record->invoice_id) . '</a>'],
                            ['Amount', 'NPR ' . number_format((float) ($invoice?->total ?? 0), 2)],
                            ['Invoice Status', e(ucfirst($invoice?->status ?? 'N/A'))],
                            ['Submitted At', e($record->created_at?->format('d M Y, H:i:s'))],
                        ];

                        if ($record->admin_notes) {
                            $rows[] = ['Admin Note', '<span style="color:#ef4444">' . e($record->admin_notes) . '</span>'];
                        }

                        $tableHtml = '';
                        foreach ($rows as [$label, $value]) {
                            $tableHtml .= "<tr>
                                <td style='padding:6px 16px 6px 0;color:#6b7280;font-size:12px;font-weight:500;white-space:nowrap;vertical-align:top'>{$label}</td>
                                <td style='padding:6px 0;font-size:13px;vertical-align:top'>{$value}</td>
                            </tr>";
                        }

                        return new HtmlString("
                            <div style='font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",sans-serif'>
                                <table style='width:100%;border-collapse:collapse;margin-bottom:20px'>
                                    <tbody>{$tableHtml}</tbody>
                                </table>
                                <p style='font-size:11px;color:#9ca3af;margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em'>Payment Screenshot</p>
                                <div style='border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;background:#f9fafb;text-align:center;padding:8px'>
                                    <img src='{$imgUrl}'
                                         alt='Payment Screenshot'
                                         style='max-width:100%;max-height:520px;object-fit:contain;border-radius:6px;display:block;margin:0 auto'
                                         onerror=\"this.style.display='none';this.nextElementSibling.style.display='block'\" />
                                    <p style='display:none;color:#9ca3af;font-size:13px;padding:20px'>
                                        Could not load screenshot. File may have been deleted.
                                    </p>
                                </div>
                            </div>
                        ");
                    })
                    ->modalFooterActions(fn (EsewaPaymentProof $record): array => [
                        Action::make('open_image')
                            ->label('Open in New Tab')
                            ->url(fn (): string => $record->imageUrl())
                            ->openUrlInNewTab()
                            ->color('gray'),
                    ])
                    ->modalCancelActionLabel('Close')
                    ->modalSubmitAction(false),

                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Payment Proof?')
                    ->modalDescription('This marks the proof as approved. Add a Transaction on the Invoice to mark it paid.')
                    ->action(function (EsewaPaymentProof $record): void {
                        $record->update([
                            'status'      => 'approved',
                            'admin_notes' => 'Approved by ' . auth()->user()->name . ' on ' . now()->format('d M Y, H:i'),
                        ]);

                        try {
                            $record->invoice->adjustmentNotes()->create([
                                'type'        => \App\Enums\AdjustmentNoteType::Credit,
                                'amount'      => 0,
                                'status'      => \App\Enums\AdjustmentNoteStatus::Pending,
                                'description' => 'eSewa Proof Approved — Txn ID: ' . $record->transaction_id . ' | Approved by: ' . auth()->user()->name,
                            ]);
                        } catch (\Throwable) {}
                    })
                    ->visible(fn (EsewaPaymentProof $record): bool => $record->status === 'pending'),

                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->modalHeading('Reject Payment Proof')
                    ->form([
                        Textarea::make('admin_notes')
                            ->label('Reason for Rejection')
                            ->placeholder('e.g. Amount mismatch, wrong transaction ID, blurry screenshot...')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (EsewaPaymentProof $record, array $data): void {
                        $record->update([
                            'status'      => 'rejected',
                            'admin_notes' => $data['admin_notes'],
                        ]);
                    })
                    ->visible(fn (EsewaPaymentProof $record): bool => $record->status === 'pending'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('No eSewa proofs yet')
            ->emptyStateDescription('Payment proofs submitted by customers will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEsewaProofs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
