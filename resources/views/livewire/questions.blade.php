<div class="nhsuk-grid-row">
    <div class="nhsuk-grid-column-full">
        @include('livewire.alerts')
        @if (!empty($questions))
            <form wire:submit.prevent="storeNext()">
                @foreach ($questions as $question)
                    <div wire:key="question-{{ $question->id }}">
                        {{-- Render each component based on type and its properties --}}
                        @component('components.form.' . $question['component'], [
                            'name' => $question['name'] ? 'data.' . $question['name'] : null,
                            'class' => $question['class'] ?? null,
                            'options_list' => $this->buildScaleOptions($question),
                            'type' => $question['type'] ?? null,
                            'descriptions' => [
                                '<p class="nhsuk-u-margin-top-4">' . \App\Support\SafeHtml::clean($question['text'] ?? '') . '</p>',
                                '<div class="nhsuk-inset-text"><span class="nhsuk-u-visually-hidden">Information: </span><p class="nhsuk-u-font-size-26">' . \App\Support\SafeHtml::clean(
                                    isset($question->resolved_text) && trim((string) $question->resolved_text) !== ''
                                        ? $question->resolved_text
                                        : $question['hint']
                                ) . '</p></div>'
                            ]
                        ])
                            @slot('label')
                                <span class="nhsuk-u-visually-hidden">Competency {{ $question->id }}</span>
                                @php
                                    $title = trim($question['title'] ?? '');
                                    $nodeTitle = trim($question->node->name ?? '');
                                    $showTitle = strcasecmp($title, $nodeTitle) !== 0 && $title !== '';
                                @endphp
                                {!!
                                    $this->getQuestionProgressLabel($question['id'] ?? null)
                                    . ($showTitle ? ': ' . \App\Support\SafeHtml::clean($title) : '')
                                !!}
                                @if(! $question['required'] )
                                    <span class="nhsuk-tag">Optional</span>
                                @endif
                            @endslot
                        @endcomponent
                        <hr class="nhsuk-u-margin-top-0">
                        @if($question['allow_reflection'] && $question['component'] === \App\Enums\ResponseType::TYPE_SCALE->component())
                            @component('components.form.textarea', [
                                'name' => $question['reflection'] ? 'data.' . $question['reflection'] : null,
                                'class' => 'nhsuk-u-margin-bottom-0',
                            ])
                                @slot('label')
                                    <span class="nhsuk-u-visually-hidden">Reflection {{ $question['id'] }}</span>
                                    {!! __('pages.questions.reflection-label') !!}
                                    <span class="nhsuk-tag">Optional</span>
                                @endslot
                                @slot('hint')
                                @endslot
                            @endcomponent
                            <hr class="nhsuk-u-margin-top-0">
                        @endif
                    </div>
                @endforeach
                @if ($this->responses?->count())
                    {{-- Submit button continues to next page instead of pagination links --}}
                    <div>
                        {{-- For raters we dont have variant selections now --}}
                        @if( (empty($this->raterId) && ($this->nodes()->key() + 1 > 0) || (!empty($this->raterId) && $this->nodes()->key() > 0)) )
                            <button wire:click.prevent="goPrevious" class="nhsuk-button nhsuk-button--secondary nhsuk-u-margin-right-3">Previous page</button>
                        @endif
                        @if($this->nodes()->count() > $this->nodes()->key() + 1 )
                            @if ($this->requiredResponses?->count() === $this->visibleRequiredCount)
                                <button wire:submit.prevent="storeNext" class="nhsuk-button nhsuk-button--secondary nhsuk-u-margin-right-3" type="submit">Save and continue</button>
                            @else
                                <button wire:submit.prevent="storeNext" class="nhsuk-button nhsuk-u-margin-right-3" type="submit">Save and continue</button>
                            @endif
                        @endif

                        @if ($this->requiredResponses?->count() === $this->visibleRequiredCount || $this->nodes()->count() === $this->nodes()->key() + 1)
                            <button wire:click.prevent="finishAssessment" class="nhsuk-button nhsuk-u-margin-right-3" >Save and review</button>
                            @if ($this->requiredResponses?->count() === $this->visibleRequiredCount)
                                <div class="nhsuk-inset-text">
                                    <span class="nhsuk-u-visually-hidden">Information: </span>
                                    <p>You completed all required fields, you can still navigate and change your answers or finish the assessment to receive a report.</p>
                                </div>
                           @endif
                        @endif
                    </div>
                @else
                    {{-- No responses yet, from the variant select page --}}
                    @if (empty($this->raterId))
                        @if ($this->user()?->can('assess:360'))
                            <button wire:click.prevent="goToRaters()" class="nhsuk-button nhsuk-button--secondary nhsuk-u-margin-right-3">Previous page</button>
                        @else
                            <button wire:click.prevent="goToVariantSelection()" class="nhsuk-button nhsuk-button--secondary nhsuk-u-margin-right-3">Previous page</button>
                        @endif
                    @endif
                    <button class="nhsuk-button" type="submit">Save and continue</button>
                @endif
            </form>

        @else
            <p>Questions not found.</p>

            <a class="nhsuk-back-link" wire:click.prevent="backPage()" href="{{ route('frameworks', $this->assessment()->framework->id) }}">Step back</a>
        @endif

    </div>
</div>