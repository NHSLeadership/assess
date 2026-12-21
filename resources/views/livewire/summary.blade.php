<div class="nhsuk-grid-row nhsuk-u-margin-bottom-5">
    <div class="nhsuk-grid-column-full">

        @include('livewire.alerts')

        @if (!empty($this->framework))
            <h1 class="nhsuk-heading-l">
                {{ $this->framework->name ?? null }} {{ strtolower(($this->loggedInRater($this->assessment)?->pivot?->assessment_type) ?? 'self assessment') }}
            </h1>
            <h2 class="nhsuk-heading-l">Assessment summary</h2>
            @if(empty($this->assessment?->submitted_at))
                <p>
                   {!! __('pages.summary.response-edit-prompt') !!}
                </p>
            @endif
        @endif

        @php
            $isSubmitted = $this->assessmentSubmitted();
        @endphp

        @php
            $deferredQuestionNodes = $this->deferredQuestionNodes;
            $deferredNodeIds = collect($deferredQuestionNodes)->collapse()->pluck('id')->all();
            $partialData = [
                'resolvedTexts' => $this->resolvedQuestionTexts,
                'responses' => $this->responses,
                'isSubmitted' => $isSubmitted,
            ];
        @endphp

        @foreach ($this->nodes as $node)

            {{-- Top-level node --}}
            @if (empty($node->parent))
                <div>
                    <h3 class="nhsuk-heading-m nhsuk-u-padding-2 nhsuk-u-display-inline-block nhsuk-u-margin-top-0 nhsuk-u-margin-bottom-0" style="background-color: {{ \App\Enums\NodeColour::from($node->colour)?->hex() ?? 'red' }};">
                        {{ config('app.show_node_type_prefix') && $node?->type?->name ? $node->type->name . ': ' : '' }}
                        {{ $node->name }}
                    </h3>
                </div>

                {{-- Node with children --}}
            @elseif ($node->children->count())
                <h4 class="nhsuk-heading-s">
                    {{ config('app.show_node_type_prefix') && $node?->type?->name ? $node->type->name . ': ' : '' }}
                    {{ $node->name }}
                </h4>
            @endif

            @if (! in_array($node->id, $deferredNodeIds, true))
                @include('livewire.partials.summary-node-questions', ['node' => $node] + $partialData)
            @endif

            {{-- Questions of ancestors set to show after their child nodes --}}
            @foreach ($deferredQuestionNodes[$node->id] ?? [] as $deferredNode)
                @include('livewire.partials.summary-node-questions', ['node' => $deferredNode] + $partialData)
            @endforeach
        @endforeach

        @php
        $currentRaterId = $this->currentRaterId($this->assessment());
        $requiredResponsesCount = $this->responsesCount($this->assessmentId, $currentRaterId, true);
        $requiredQuestionsCount = $this->requiredQuestionsCount($this->assessment(), $currentRaterId);
        $hasAllRequired = $requiredResponsesCount === $requiredQuestionsCount && $requiredQuestionsCount > 0;
        @endphp

        @if (!$isSubmitted && !$hasAllRequired)
            <button class="nhsuk-button" wire:click.prevent="continueAssessment()">
                Continue assessment
            </button>
        @elseif (!$isSubmitted)
            <h2 class="nhsuk-heading-m">Complete your assessment</h2>
            <p>You will not be able to change your responses after completing your assessment</p>
            <button class="nhsuk-button"
                    wire:click.prevent="confirmSubmit()">
                Complete assessment
            </button>
        @else
            @if(!empty($this->raterId))
                Your assessment was successfully completed on {{ $this->assessmentCompletedDate()?->format('d M Y \a\t H:i') }}.
            @else
                <button class="nhsuk-button"
                        wire:click.prevent="viewReport()">
                    View report
                </button>
            @endif
        @endif

        <div class="nhsuk-u-display-block">
            <a class="nhsuk-back-link" href="{{ route('frameworks') }}">
                {{ __('Home') }}
            </a>
        </div>

    </div>
</div>
