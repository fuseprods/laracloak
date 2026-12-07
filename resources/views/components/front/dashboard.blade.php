@props(['config', 'slug', 'refreshRate' => 60, 'canEdit' => false, 'pageId' => null])

<div class="dashboard-container" data-slug="{{ $slug }}" data-endpoint="{{ route('front.proxy', $slug) }}"
    data-chart-data-label="{{ __('Chart data') }}" data-chart-error="{{ __('Chart unavailable') }}" data-empty-label="{{ __('No data available') }}">
    <div class="dashboard-heading">
        <div class="flex items-center gap-3">
            <h1 class="screen-title">{{ $config['title'] ?? __('Dashboard') }}</h1>

            @if($canEdit)
                <a href="{{ route('panel.dashboards.edit', $pageId) }}"
                    class="btn btn-ghost btn-sm text-muted-foreground hover:text-primary transition-colors p-1 rounded-full"
                    aria-label="{{ __('Edit Dashboard') }}" title="{{ __('Edit Dashboard') }}">
                    <svg style="width:18px;height:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z">
                        </path>
                    </svg>
                </a>
            @endif
        </div>

        <div class="dashboard-actions">
            <div class="dashboard-controls">
                <button type="button" id="pause-btn" class="btn btn-sm btn-icon status-playing"
                    aria-label="{{ __('Pause/Resume Auto-refresh') }}" title="{{ __('Pause/Resume Auto-refresh') }}">
                    <svg id="pause-icon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <svg id="play-icon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z">
                        </path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </button>

                <select id="interval-select" aria-label="{{ __('Auto Refresh') }}">
                    <option value="5">5s</option>
                    <option value="10">10s</option>
                    <option value="30">30s</option>
                    <option value="60">1m</option>
                    <option value="300">5m</option>
                    <option value="900">15m</option>
                    <option value="1800">30m</option>
                    <option value="3600">1h</option>
                    <option value="0">{{ __('Off') }}</option>
                </select>
                <span id="refresh-timer" class="dashboard-age">--</span>
            </div>

            <button type="button" id="refresh-now-btn" class="btn btn-primary btn-sm btn-icon" aria-label="{{ __('Refresh Now') }}" title="{{ __('Refresh Now') }}">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                    </path>
                </svg>
            </button>
        </div>
    </div>

    @php
        $widgets = $config['widgets'] ?? [];
        $rows = [];
        $currentRow = [];
        $currentLayout = null;

        foreach ($widgets as $widget) {
            $type = $widget['type'] ?? 'unknown';

            if ($type === 'break') {
                if (!empty($currentRow) || $currentLayout !== null) {
                    $rows[] = ['widgets' => $currentRow, 'layout' => $currentLayout];
                }
                $currentRow = [];
                $candidate = $widget['layout'] ?? null;
                $currentLayout = is_string($candidate) && preg_match('/\A(?:\d+(?:\.\d+)?|\.\d+)fr(?:\s+(?:\d+(?:\.\d+)?|\.\d+)fr){0,5}\z/', trim($candidate))
                    ? implode(' ', array_map(fn ($track) => "minmax(0, $track)", preg_split('/\s+/', trim($candidate))))
                    : null;
                continue;
            }

            $currentRow[] = $widget;
        }
        if (!empty($currentRow)) {
            $rows[] = ['widgets' => $currentRow, 'layout' => $currentLayout];
        }
    @endphp

    @foreach($rows as $row)
        @php 
            $count = count($row['widgets']);
            $layout = $row['layout'] ?? null;
        @endphp
        
        <div class="dashboard-row" style="{{ $layout ? "--layout: $layout;" : "--cols: $count;" }}">
            @foreach($row['widgets'] as $widget)
                @php 
                    $type = $widget['type'] ?? 'unknown'; 
                @endphp
                
                @if($type === 'none')
                    <div class="widget-placeholder"></div>
                @elseif(in_array($type, ['table', 'leaderboard', 'timeline', 'log-stream', 'chart', 'gauge', 'progress-card', 'sparkline', 'line', 'bar', 'area', 'pie', 'donut']))
                    <div class="glass-card widget-container" 
                          data-widget-type="{{ $type }}"
                          data-widget-key="{{ $widget['key'] ?? '' }}" 
                          data-config='@json($widget)'>
        
                        <h3 class="mb-4">{{ $widget['label'] ?? '' }}</h3>
                        <div class="widget-body">
                            <div class="text-center text-muted p-4">{{ __('Waiting for data...') }}</div>
                        </div>
                    </div>
                @else
                    {{-- Visual Style for static/alert/kpi widgets --}}
                    @php
                        $statusMap = ['success' => 'var(--success)', 'warning' => 'var(--warning)', 'danger' => 'var(--danger)', 'info' => 'var(--info)'];
                        $borderStyle = '';
                        if(in_array($type, ['alert-card', 'info', 'kpi']) && isset($widget['status'])) {
                            $color = $statusMap[$widget['status']] ?? 'var(--info)';
                            $borderStyle = "border-left: 4px solid $color;";
                        }
                    @endphp

                    <div class="stat-card widget-container" 
                        data-widget-type="{{ $type }}" 
                        data-widget-key="{{ $widget['key'] ?? '' }}"
                        data-config='@json($widget)'
                        style="{{ $borderStyle }}">
                        
                        <div class="stat-label">{{ $widget['label'] ?? '' }}</div>
                        <div class="widget-body">
                            @if($type === 'info')
                                @if(!empty($widget['title']) || !empty($widget['value']))
                                    <div class="stat-value" style="font-size:1.2rem;">{{ $widget['value'] ?? $widget['title'] ?? '' }}</div>
                                @endif
                                @if(!empty($widget['desc']))
                                    <div class="stat-desc mt-2">{{ $widget['desc'] }}</div>
                                @endif
                            @else
                                <div class="spinner" style="display:block; border-color: rgba(255,255,255,0.1); border-top-color: var(--text-muted);"></div>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endforeach
</div>

<script>
    // Minimal config injection just for data fetching, NOT for structure
    window.DASHBOARD_REFRESH_RATE = {{ $refreshRate ?? 60 }};
</script>
