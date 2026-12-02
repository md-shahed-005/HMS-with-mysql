<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UsersExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    public function __construct(private array $filters = []) {}

    // public function query()
    public function query(): Builder
    {
        return User::query()->with('roles')
            ->search($this->filters['q'] ?? null)
            ->when(! empty($this->filters['role']), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $this->filters['role'])))
            ->when(! empty($this->filters['status']), fn ($q) => $q->where('is_active', $this->filters['status'] === 'active'))
            ->orderBy('id');
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Email', 'Phone', 'Role', 'Active', 'Created'];
    }

    public function map($user): array
    {
        return [
            $user->id, $user->name, $user->email, $user->phone,
            $user->roles->pluck('name')->join(', '),
            $user->is_active ? 'Yes' : 'No',
            $user->created_at->format('Y-m-d H:i'),
        ];
    }
}
