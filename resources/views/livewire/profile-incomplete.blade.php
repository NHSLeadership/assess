<div class="nhsuk-grid-row">
    <div class="nhsuk-grid-column-two-thirds">
        <div class="nhsuk-warning-callout">
            <h1 class="nhsuk-warning-callout__label">
                <span role="text">
                    <span class="nhsuk-u-visually-hidden">Important: </span>
                    {{ __('pages.profile-incomplete.title') }}
                </span>
            </h1>
            <p>{{ __('pages.profile-incomplete.intro') }}</p>
            <ul>
                @foreach ($missingFields as $field)
                    <li>{{ $field }}</li>
                @endforeach
            </ul>
            <p>{{ __('pages.profile-incomplete.instructions') }}</p>
        </div>

        <a class="nhsuk-button" href="{{ config('app.profile_url') }}">
            {{ __('pages.profile-incomplete.button') }}
        </a>
    </div>
</div>
