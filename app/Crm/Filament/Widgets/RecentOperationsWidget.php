<?php

namespace App\Crm\Filament\Widgets;

use App\Crm\Contacts\Models\CrmTask;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentOperationsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Upcoming CRM Tasks & Compliance Follow-ups';

    public static function canView(): bool
    {
        return auth()->user()?->hasModulePermission('crm.tasks') ?? false;
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $query = CrmTask::query()
            ->with(['assignee'])
            ->whereIn('status', ['open', 'in_progress']);

        if ($user && ! $user->isPropertyManagerOrAdmin()) {
            $query->where('assigned_to', $user->id);
        }

        return $table
            ->query(
                $query
                    ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
                    ->orderBy('due_at')
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Task')
                    ->weight('bold')
                    ->limit(50),
                TextColumn::make('priority')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'high' => 'warning',
                        'normal' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmTask::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        'in_progress' => 'info',
                        'open' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->placeholder('Unassigned'),
                TextColumn::make('due_at')
                    ->label('Due')
                    ->dateTime('M d, Y')
                    ->placeholder('No due date'),
            ])
            ->paginated(false);
    }
}
