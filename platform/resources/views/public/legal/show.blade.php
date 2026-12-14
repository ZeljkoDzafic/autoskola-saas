@php
    $doc = trans('legal.pages.'.$page);
    $t = fn (string $text) => str_replace(
        array_map(fn ($k) => ':'.$k, array_keys($params)),
        array_values($params),
        $text,
    );
@endphp
<x-legal.document :page="$page" :title="$doc['title']" :description="$t($doc['lead'])">
    <h1>{{ $doc['title'] }}</h1>
    <p class="lead">{{ $t($doc['lead']) }}</p>

    @foreach($doc['sections'] as $section)
        <section>
            <h2>{{ $t($section['h']) }}</h2>
            @foreach(($section['p'] ?? []) as $paragraph)<p>{{ $t($paragraph) }}</p>@endforeach
            @if(! empty($section['ul']))
                <ul>@foreach($section['ul'] as $item)<li>{{ $t($item) }}</li>@endforeach</ul>
            @endif

            @switch($section['block'] ?? null)
                @case('inventory')
                    <div class="legal-table"><table data-legal-block="inventory">
                        <thead><tr>@foreach(trans('legal.inventory.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                        <tbody>@foreach(trans('legal.inventory.rows') as $row)<tr>@foreach($row as $cell)<td>{{ $t($cell) }}</td>@endforeach</tr>@endforeach</tbody>
                    </table></div>
                    @break
                @case('processors')
                    <div class="legal-table"><table data-legal-block="processors">
                        <thead><tr>@foreach(trans('legal.processors.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                        <tbody>
                            @forelse($processors as $row)
                                <tr data-processor="{{ $row['key'] }}">
                                    <td>{{ $t(trans('legal.sub.'.$row['key'].'.name')) }}</td>
                                    <td>{{ $t(trans('legal.sub.'.$row['key'].'.purpose')) }}</td>
                                    <td>{{ $t(trans('legal.sub.'.$row['key'].'.data')) }}</td>
                                    <td>{{ $t(trans('legal.sub.'.$row['key'].'.location')) }}</td>
                                    <td>{{ trans('legal.processors.type_'.$row['type']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5">{{ __('legal.processors.none') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                    <p class="fine">{{ $t(__('legal.processors.note')) }}</p>
                    @break
                @case('cookies')
                    <div class="legal-table"><table data-legal-block="cookies">
                        <thead><tr>@foreach(trans('legal.cookies.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                        <tbody>@foreach($cookies as $c)<tr data-cookie="{{ $c['key'] }}"><td>{{ $c['name'] }}</td><td>{{ __('legal.cookies.'.$c['key'].'.purpose') }}</td><td>{{ $c['lifetime'] }}</td><td>{{ __('legal.cookies.'.$c['key'].'.type') }}</td></tr>@endforeach</tbody>
                    </table></div>
                    @break
                @case('company')
                    <dl class="legal-company" data-legal-block="company">
                        @foreach(['name', 'address', 'id_number', 'vat_number', 'registration', 'representative', 'email', 'phone'] as $field)
                            <dt>{{ __('legal.company.'.$field) }}</dt>
                            <dd>{{ $company[$field] ?? null ?: '[POPUNITI]' }}</dd>
                        @endforeach
                        <dt>{{ __('legal.company.privacy_email') }}</dt>
                        <dd>{{ config('legal.privacy_email') ?: '[POPUNITI]' }}</dd>
                    </dl>
                    @break
                @case('request_form')
                    @if(session('legal_sent'))<p class="ok" role="status">{{ __('legal.request.sent') }}</p>@endif
                    @if($canSend)
                        <form method="POST" action="{{ route('legal.request.submit') }}" data-legal-block="request-form">
                            @csrf
                            <label for="kind">{{ __('legal.request.kind') }}</label>
                            <select id="kind" name="kind" required>
                                @foreach(['access', 'rectification', 'erasure', 'objection', 'other'] as $k)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ __('legal.request.kinds.'.$k) }}</option>@endforeach
                            </select>
                            <label for="name">{{ __('legal.request.name') }}</label>
                            <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name') }}" autocomplete="name">
                            <label for="contact">{{ __('legal.request.contact') }}</label>
                            <input id="contact" name="contact" type="email" required maxlength="190" value="{{ old('contact') }}" autocomplete="email">
                            <label for="details">{{ __('legal.request.details') }}</label>
                            <textarea id="details" name="details" rows="5" required maxlength="2000">{{ old('details') }}</textarea>
                            @foreach(['kind', 'name', 'contact', 'details'] as $f)@error($f)<p class="error">{{ $message }}</p>@enderror @endforeach
                            <button class="button button-accent" type="submit">{{ __('legal.request.submit') }}</button>
                        </form>
                    @else
                        <p>{{ $t(__('legal.request.no_email')) }}</p>
                    @endif
                    @break
            @endswitch
        </section>
    @endforeach
</x-legal.document>
