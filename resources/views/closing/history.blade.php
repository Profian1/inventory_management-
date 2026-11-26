@extends('layouts.app')

@section('title', 'Closing History')

@section('content')
<div class="d-flex align-items-center mb-3">
    <a href="{{ route('closing.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="bi bi-arrow-left"></i></a>
    <h1 class="h4 mb-0">Closing History</h1>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th class="text-end">Total sales</th>
                    <th class="text-end">Expected cash</th>
                    <th class="text-end">Counted cash</th>
                    <th class="text-end">Variance</th>
                    <th>By</th>
                    <th class="text-end">Print</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($closings as $closing)
                <tr>
                    <td>{{ $closing->closing_date->format('d M Y') }}</td>
                    <td class="text-end">{{ money($closing->total_sales) }}</td>
                    <td class="text-end">{{ money($closing->expected_cash) }}</td>
                    <td class="text-end">{{ money($closing->counted_cash) }}</td>
                    <td class="text-end {{ $closing->variance < 0 ? 'text-danger' : 'text-success' }}">{{ money($closing->variance) }}</td>
                    <td>{{ $closing->user?->name ?? '—' }}</td>
                    <td class="text-end"><a href="{{ route('closing.print', $closing) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No closings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
