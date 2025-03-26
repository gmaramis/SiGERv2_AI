<?php

namespace App\Livewire;

use App\Models\Attendance;
use App\Models\AttendanceSummary;
use App\Models\AttendanceType;
use App\Models\Time;
use DateTime;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\SelectConstraint;
use Filament\Tables\Table;
use Livewire\Component;
use Illuminate\Database\Eloquent\Builder;

class LaporanKehadiranIbadah extends Component implements HasForms, HasTable
{
    use InteractsWithTable;
    use InteractsWithForms;

    public $startDate;
    public $endDate;
    public $id_attendance_type;

    // livewire mount
    public function mount()
    {
        $this->startDate = now()->startOfWeek();
        $this->endDate = now()->endOfWeek();
        $this->id_attendance_type = 47;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AttendanceSummary::query())
            ->columns([
                TextColumn::make('attendance_date')
                    ->label('Tanggal')
                    ->date('d F Y'),
                TextColumn::make('attendance_type_name')
                    ->label('Jenis Absen'),
                TextColumn::make('total')
                    ->label('Jumlah Kehadiran'),
            ])
            ->filters([
                SelectFilter::make('id_attendance_type')
                    ->label('Attendance Type')
                    ->options(AttendanceType::pluck('name', 'id')),
                Filter::make('attendance_date')
                    ->form([
                        DatePicker::make('created_from'),
                        DatePicker::make('created_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('attendance_date', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('attendance_date', '<=', $date),
                            );
                    })
                
            ])
            ->defaultSort('attendance_date', 'desc')
            ->actions([
            ])
            ->bulkActions([
                // ...
            ]);
    }

    public function render()
    {
        return view('livewire.laporan-kehadiran-ibadah');
    }
}
