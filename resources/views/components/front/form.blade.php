@props(['config', 'slug'])

<div class="glass-card container-sm mx-auto">
    <h1 class="screen-title text-center mb-2">{{ $config['title'] ?? __('Untitled Form') }}</h1>
    @if(isset($config['description']))
        <p class="subtitle text-center">{{ $config['description'] }}</p>
    @endif

    @php
        $fields = $config['fields'] ?? [];
        $rows = [];
        $currentRow = [];
        $currentLayout = null;

        foreach ($fields as $field) {
            $type = $field['type'] ?? 'text';

            if ($type === 'break') {
                if (!empty($currentRow) || $currentLayout !== null) {
                    $rows[] = ['fields' => $currentRow, 'layout' => $currentLayout];
                }
                $currentRow = [];
                $currentLayout = $field['layout'] ?? null;
                continue;
            }

            // if ($type === 'none') continue; // This line is removed

            // Auto-break if limit reached (Max 6 columns) // This block is removed
            // if (count($currentRow) >= 6) {
            //     $rows[] = ['fields' => $currentRow, 'layout' => $currentLayout];
            //     $currentRow = [];
            //     $currentLayout = null;
            // }

            $currentRow[] = $field;
        }
        if (!empty($currentRow)) {
            $rows[] = ['fields' => $currentRow, 'layout' => $currentLayout];
        }
    @endphp

    <form id="dynamic-form" data-slug="{{ $slug }}" data-endpoint="{{ route('front.proxy', $slug) }}"
        data-download-label="{{ __('Download File') }}" data-response-label="{{ __('Upstream response') }}"
        data-redirect-label="{{ __('Redirecting...') }}" data-error-label="{{ __('An error occurred while communicating with the service.') }}">
        <div id="form-error" class="alert alert-error" role="alert" style="display: none;"></div>
        <div id="form-success" class="alert alert-success" style="display: none;"></div>

        @foreach($rows as $row)
            @php 
                $count = count($row['fields']);
                $layout = $row['layout'] ?? null;
            @endphp
            <div class="dashboard-row" style="{{ $layout ? "--layout: $layout;" : "--cols: $count;" }}">
                @foreach($row['fields'] as $field)
                    @php $type = $field['type'] ?? 'text'; @endphp

                    @if($type === 'none')
                        <div class="form-group-placeholder"></div>
                    @elseif($type === 'rating')
                        @php $required = !empty($field['required']); @endphp
                        <fieldset class="form-group rating-field">
                            <legend class="form-label">
                                {{ ($field['label'] ?? '') ?: $field['name'] }}
                                @if($required) <span class="text-danger" aria-hidden="true">*</span> @endif
                            </legend>
                            @if($required)
                                <small class="rating-hint text-danger" id="rating-hint-{{ $field['name'] }}">
                                    {{ __('Choose a rating from 1 to 5 stars.') }}
                                </small>
                            @endif
                            <div class="star-rating">
                                @for($i = 1; $i <= 5; $i++)
                                    @php $stars = trans_choice(':count stars', $i); @endphp
                                    <label title="{{ $stars }}">
                                        <input type="radio" name="{{ $field['name'] }}" value="{{ $i }}" aria-label="{{ $stars }}"
                                            @if($required) required aria-describedby="rating-hint-{{ $field['name'] }}" @endif>
                                        <span aria-hidden="true"></span>
                                    </label>
                                @endfor
                            </div>
                        </fieldset>
                    @else
                        <div class="form-group">
                            <label class="form-label">
                                {{ $field['label'] ?? $field['name'] ?? '' }}
                                @if(!empty($field['required'])) <span class="text-danger">*</span> @endif
                            </label>

                            @if($type === 'textarea')
                                <textarea name="{{ $field['name'] }}" class="form-control" placeholder="{{ $field['placeholder'] ?? '' }}"
                                    @if(!empty($field['required'])) required @endif></textarea>

                            @elseif($type === 'select')
                                <select name="{{ $field['name'] }}" class="form-control" @if(!empty($field['required'])) required @endif>
                                    @foreach($field['options'] ?? [] as $option)
                                        @if(is_array($option))
                                            <option value="{{ $option['value'] ?? '' }}">{{ $option['label'] ?? ($option['value'] ?? '') }}</option>
                                        @else
                                            <option value="{{ $option }}">{{ $option }}</option>
                                        @endif
                                    @endforeach
                                </select>

                            @elseif($type === 'file')
                                <div class="file-input-wrapper">
                                    <input type="file" name="{{ $field['name'] }}" class="form-control"
                                        @if(!empty($field['required'])) required @endif>
                                    <small class="text-muted">{{ __('Up to 5 MiB per file. Dangerous extensions are blocked.') }}</small>
                                </div>

                            @else
                                <input type="{{ $type }}" name="{{ $field['name'] ?? '' }}" class="form-control"
                                    placeholder="{{ $field['placeholder'] ?? '' }}" @if(!empty($field['required'])) required @endif>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach

        <style>
            .rating-field {
                border: 0;
                min-width: 0;
            }

            .star-rating {
                display: flex;
            }

            .rating-field .star-rating label {
                position: relative;
                width: 1.6em;
                margin: 0;
                font-size: 1.6rem;
                line-height: 1.6;
                font-weight: normal;
                text-align: center;
                color: var(--text-muted);
            }

            .rating-field .star-rating input {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                opacity: 0;
                cursor: pointer;
            }

            .star-rating label:focus-within {
                outline: 2px solid var(--accent);
                border-radius: .2em;
            }

            .star-rating span::before {
                content: '☆';
            }

            .star-rating label:has(input:checked, ~ label input:checked) span::before {
                content: '★';
                color: var(--warning);
            }

            @media (hover: hover) {
                .star-rating label:is(:hover, :has(~ label:hover)) {
                    color: var(--warning);
                }
            }

            .rating-field:not(:has(input:user-invalid)) .rating-hint {
                display: none;
            }

            .file-input-wrapper {
                background: rgba(0, 0, 0, 0.1);
                padding: 1rem;
                border-radius: 8px;
                border: 1px dashed var(--border);
            }
        </style>

        <div class="mt-8">
            <button type="submit" class="btn btn-primary btn-block" id="submit-btn">
                <div class="spinner"></div>
                <span>{{ $config['submit_label'] ?? __('Submit') }}</span>
            </button>
        </div>
    </form>
</div>
