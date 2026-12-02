@extends('layouts.vertical', ['subtitle' => 'Players'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Players', 'subtitle' => 'All Players'])
    @include('partials.js-helpers')

    @php $isAdmin = in_array(auth()->user()->type, ['Super Admin', 'Admin']); @endphp

    <style>
        /* row buttons: all labelled on computers; on phones only "Pay" keeps its word, the rest are icons */
        @media (min-width: 768px) {
            .pl-table td:first-child {
                min-width: 220px;
            }
        }

        /* the Parent column only on wide screens, so all the buttons fit next to the name */
        .pl-col-parent {
            display: none;
        }

        @media (min-width: 1600px) {
            .pl-col-parent {
                display: table-cell;
            }
        }

        /* small laptops / tablets: Edit, ID Card and Delete as icons (tooltips), View and Pay keep their words */
        @media (max-width: 1399.98px) {
            .pl-actions .pl-lbl {
                display: none;
            }
        }

        @media (min-width: 768px) and (max-width: 1199.98px) {
            .pl-table td:first-child {
                min-width: 150px;
            }
        }

        @media (max-width: 991.98px) {
            .pl-actions .pl-lbl-md {
                display: none;
            }
        }

        /* phones / small tablets: a neat block - "Pay" across the top, the other actions as equal
           square icons in one row underneath (3 for Front Desk, 4 with Delete for Admins) */
        @media (max-width: 767.98px) {
            .pl-actions {
                display: grid;
                grid-template-columns: repeat(4, 32px);
                gap: 5px;
                justify-content: end;
                margin-left: auto;
            }

            .pl-actions:not(:has(.btn-delete-player)) {
                grid-template-columns: repeat(3, 32px);
            }

            .pl-actions .btn {
                width: 32px;
                height: 32px;
                padding: 0;
                border-radius: 8px;
            }

            .pl-actions .btn iconify-icon {
                font-size: 17px;
            }

            .pl-actions .btn-soft-success {
                order: -1;
                grid-column: 1 / -1;
                width: 100%;
            }
        }

        /* very small phones (320 px): smaller squares so nothing scrolls sideways */
        @media (max-width: 359.98px) {
            .pl-actions {
                grid-template-columns: repeat(4, 24px);
                gap: 3px;
            }

            .pl-actions:not(:has(.btn-delete-player)) {
                grid-template-columns: repeat(3, 24px);
            }

            .pl-actions .btn {
                width: 24px;
                height: 26px;
            }

            .pl-actions .btn-soft-success {
                width: 100%;
            }

            .pl-actions .btn iconify-icon {
                font-size: 15px;
            }

            .pl-actions .pl-lbl,
            .pl-actions .pl-lbl-md {
                display: none;
            }
        }

        /* Filter bar: right aligned, one clean row on desktop, stacked on mobile */
        .pl-filters {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            align-items: center;
            gap: .5rem;
        }

        .pl-filters .form-control,
        .pl-filters .form-select {
            height: 38px;
            font-size: 14px;
        }

        .pl-filters .pl-search {
            position: relative;
            flex: 0 1 280px;
            min-width: 200px;
        }

        .pl-filters .pl-search iconify-icon {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: #8a94a6;
            pointer-events: none;
        }

        .pl-filters .pl-search .form-control {
            padding-left: 34px;
        }

        .pl-filters .pl-select {
            flex: 0 0 160px;
        }

        .pl-clear {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 500;
            color: #dc3545;
            text-decoration: none;
            white-space: nowrap;
        }

        .pl-clear:hover {
            text-decoration: underline;
            color: #b02a37;
        }

        @media (max-width: 767.98px) {
            .pl-filters {
                justify-content: stretch;
            }

            .pl-filters .pl-search {
                flex: 1 1 100%;
            }

            .pl-filters .pl-select {
                flex: 1 1 calc(50% - .25rem);
            }
        }

    </style>

    <div class="card">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 class="card-title mb-0">Player List</h5>
                    <p class="card-subtitle mb-0">{{ $players->total() }} player(s) found.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.groups.index') }}" class="btn btn-outline-secondary ac-btn">
                        <iconify-icon icon="solar:layers-outline"></iconify-icon> Age Groups
                    </a>
                    <a href="{{ route('admin.players.print', array_filter(['group' => $group])) }}"
                        class="btn btn-outline-secondary">
                        <iconify-icon icon="solar:printer-outline" class="me-1"></iconify-icon> Print ID Cards
                    </a>
                    <a href="{{ route('admin.players.create') }}" class="btn btn-primary">
                        <iconify-icon icon="solar:user-plus-outline" class="me-1"></iconify-icon> Add Player
                    </a>
                </div>
            </div>

            {{-- Auto filter: no Search button. Typing waits 0.5s, dropdowns apply instantly. --}}
            <form method="GET" id="playerFilter" class="pl-filters">
                <div class="pl-search">
                    <iconify-icon icon="solar:magnifer-outline"></iconify-icon>
                    <input type="search" name="q" id="plSearch" value="{{ request('q') }}" class="form-control"
                        placeholder="Search name, ID or phone" autocomplete="off">
                </div>

                <select name="group" class="form-select pl-select" onchange="this.form.submit()">
                    <option value="">All age groups</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g }}" {{ $group === $g ? 'selected' : '' }}>{{ $g }}</option>
                    @endforeach
                </select>

                <select name="days" class="form-select pl-select" onchange="this.form.submit()">
                    <option value="">All training days</option>
                    @foreach ($slots as $key => $s)
                        <option value="{{ $key }}" {{ $days === $key ? 'selected' : '' }}>Trains on {{ $s['label'] }}</option>
                        <option value="{{ $key }}-only" {{ $days === $key . '-only' ? 'selected' : '' }}>{{ $s['label'] }} only</option>
                    @endforeach
                    <option value="both" {{ $days === 'both' ? 'selected' : '' }}>Both days</option>
                </select>

                <select name="status" class="form-select pl-select" onchange="this.form.submit()">
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                </select>

                <select name="added" class="form-select pl-select" onchange="this.form.submit()" aria-label="Added">
                    <option value="">Added: any time</option>
                    <option value="today" {{ $added === 'today' ? 'selected' : '' }}>Added today</option>
                    <option value="week" {{ $added === 'week' ? 'selected' : '' }}>Added last 7 days</option>
                    <option value="month" {{ $added === 'month' ? 'selected' : '' }}>Added last 30 days</option>
                </select>

                <select name="sort" class="form-select pl-select" onchange="this.form.submit()" aria-label="Order">
                    <option value="">First added first</option>
                    <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest added first</option>
                    <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>Name A-Z</option>
                </select>

                @if (request('q') || $group || $days || $added || $sort !== 'oldest' || (request('status') && request('status') !== 'active'))
                    <a href="{{ route('admin.players.index') }}" class="pl-clear">
                        <iconify-icon icon="solar:close-circle-outline"></iconify-icon> Clear
                    </a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-centered mb-0 pl-table">
                    <thead class="table-light">
                        <tr>
                            <th>Player</th>
                            <th class="d-none d-md-table-cell">Group</th>
                            <th class="d-none d-lg-table-cell">Days</th>
                            <th class="pl-col-parent">Parent</th>
                            <th class="d-none d-sm-table-cell">Sessions</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($players as $p)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.players.show', $p) }}" class="ac-person ac-photo-sm-only">
                                        <img src="{{ $p->photo_url }}" alt="" loading="lazy">
                                        <span class="min-w-0">
                                            <span class="nm d-block">{{ $p->name }}
                                                @unless ($p->is_active)
                                                    <span class="badge ms-1" style="background:#6b72801a;color:#4b5563">Inactive</span>
                                                @endunless
                                            </span>
                                            <span class="sub d-block">{{ $p->player_no }} &middot; {{ $p->age }} yrs</span>
                                            @if ($p->created_at)
                                                <span class="sub d-block" style="font-size:11px">Added {{ $p->created_at->format('d M Y, g:i A') }}</span>
                                            @endif
                                            {{-- phones: group and sessions under the name --}}
                                            <span class="d-flex d-sm-none gap-1 mt-1" data-balance="{{ $p->id }}">{{ $p->balanceBadge() }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="d-none d-md-table-cell">{{ $p->ageGroupBadge() }}</td>
                                <td class="d-none d-lg-table-cell">{{ $p->daysBadge() }}</td>
                                <td class="pl-col-parent">
                                    {{ $p->guardian_name }}<br>
                                    <small class="text-muted">{{ $p->guardian_phone }}</small>
                                </td>
                                <td class="d-none d-sm-table-cell" data-balance="{{ $p->id }}">{{ $p->balanceBadge() }}</td>
                                <td>
                                    {{-- every action as its own labelled button (client, 2 Dec 2026: the "..." menu was not noticed) --}}
                                    <div class="ac-actions pl-actions">
                                        <a href="{{ route('admin.players.show', $p) }}" class="btn btn-sm btn-soft-info" title="View profile">
                                            <iconify-icon icon="solar:user-id-outline"></iconify-icon><span class="ac-hide-xs pl-lbl-md">View</span>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-soft-success" title="Receive payment"
                                            onclick="openPayment({{ $p->id }}, @js($p->name), @js($p->plan()))">
                                            <iconify-icon icon="solar:wallet-money-outline"></iconify-icon><span>Pay</span>
                                        </button>
                                        <a href="{{ route('admin.players.edit', $p) }}" class="btn btn-sm btn-soft-primary" title="Edit details">
                                            <iconify-icon icon="solar:pen-outline"></iconify-icon><span class="ac-hide-xs pl-lbl">Edit</span>
                                        </a>
                                        <a href="{{ route('admin.players.cards', ['ids' => $p->id]) }}" target="_blank"
                                            class="btn btn-sm btn-soft-secondary" title="Print ID card">
                                            <iconify-icon icon="solar:printer-outline"></iconify-icon><span class="ac-hide-xs pl-lbl">ID Card</span>
                                        </a>
                                        @if ($isAdmin)
                                            <button type="button" class="btn btn-sm btn-soft-danger btn-delete-player" title="Delete player"
                                                data-id="{{ $p->id }}" data-name="{{ $p->name }}">
                                                <iconify-icon icon="solar:trash-bin-trash-outline"></iconify-icon><span class="ac-hide-xs pl-lbl">Delete</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No players found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-3">
                {{ $players->withQueryString()->links() }}
            </div>
        </div>
    </div>

    @include('players._payment-modal')

    <script>
        (function() {
            var form = document.getElementById('playerFilter');
            var input = document.getElementById('plSearch');
            var timer;

            // Admin: delete a player for good (asks first, suggests deactivating instead)
            document.querySelectorAll('.btn-delete-player').forEach(function(b) {
                b.addEventListener('click', function() {
                    deletePlayer(b.dataset.id, b.dataset.name, function() {
                        location.reload();
                    });
                });
            });

            // Auto search 0.5s after the user stops typing
            input.addEventListener('input', function() {
                clearTimeout(timer);
                timer = setTimeout(function() {
                    form.submit();
                }, 500);
            });

            // Enter key submits immediately
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    clearTimeout(timer);
                }
            });

            // After the page reloads, keep the cursor in the search box
            if (input.value) {
                input.focus();
                var len = input.value.length;
                input.setSelectionRange(len, len);
            }
        })();
    </script>
@endsection