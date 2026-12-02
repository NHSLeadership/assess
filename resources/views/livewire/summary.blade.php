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

            {{-- Compute responses ONCE --}}
            @php
                $resolvedTexts = $this->resolvedQuestionTexts;
                $nodeQuestions = $node->questions
                    ->filter(fn ($q) => array_key_exists($q->id, $resolvedTexts));
            @endphp



            {{-- Leaf node responses --}}
            @if ($nodeQuestions->count())
                <ul class="nhsuk-task-list nhsuk-list--border">
                    @foreach ($nodeQuestions as $question)
                        @php
                            $response = $this->responses
                                ->firstWhere('question_id', $question->id);
                        @endphp

                        <li class="nhsuk-task-list__item nhsuk-task-list__item--with-link nhsuk-u-padding-left-2">
                            <div class="nhsuk-task-list__name-and-hint nhsuk-u-width-three-quarters">

                                {{-- Title --}}
                                @if($isSubmitted)
                                    <strong>{!! \App\Support\SafeHtml::clean($question->title) !!}</strong>
                                @else
                                    <a href="#" wire:click.prevent="editAnswer({{ $question->node_id }})"
                                       class="nhsuk-link nhsuk-task-list__link">
                                        <strong>{!! \App\Support\SafeHtml::clean($question->title) !!}</strong>
                                        <span class="nhsuk-u-visually-hidden">Edit this answer</span>
                                    </a>
                                @endif

                                <br>

                                {{-- Question text --}}
                                {!! \App\Support\SafeHtml::clean($resolvedTexts[$question->id] ?? $question->text) !!}

                                {{-- Response (if exists) --}}
                                @if ($response)
                                    @php $type = $question->response_type; @endphp

                                    @if ($type === \App\Enums\ResponseType::TYPE_TEXTAREA->value)
                                        <div class="nhsuk-task-list__hint">
                                            {{ $response->textarea }}
                                        </div>

                                    @elseif ($type === \App\Enums\ResponseType::TYPE_SCALE->value)
                                        <div class="nhsuk-task-list__hint">
                                            <strong class="nhsuk-tag nhsuk-tag--blue">
                                                {{ $response->scaleOption->label }}
                                                {{ $response->scaleOption->description ? ' - ' . $response->scaleOption->description : '' }}
                                            </strong>
                                        </div>
                                    @endif

                                @else
                                    {{-- No response yet --}}
                                    <div class="nhsuk-task-list__hint nhsuk-u-secondary-text-color">
                                        <em>No answer provided</em>
                                    </div>
                                @endif

                            </div>
                        </li>
                    @endforeach
                </ul>

            @endif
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
